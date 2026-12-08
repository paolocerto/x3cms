<?php
/**
 * Security regression tests for the CSRF token check in X4Validation_helper::form().
 *
 * Verifies:
 *   - A valid x4token passes the check
 *   - A missing x4token fails and marks the form invalid
 *   - A tampered x4token fails
 *   - On failure the session token is rotated (bin2hex(random_bytes(32)) → 64 hex chars)
 *   - The failure injects a field carrying the '_session_expired' error key
 *   - A valid token leaves the session token unchanged
 *
 * @group unit
 */

use PHPUnit\Framework\TestCase;
use X3CMS\X4Validation_helper;

class CsrfValidationTest extends TestCase
{
    // Original session snapshot — restored after every test
    private array $sessionSnapshot = [];

    protected function setUp(): void
    {
        // Minimal session state expected by form()
        $_SESSION['token'] = 'test_base_token';
        $this->sessionSnapshot = $_SESSION;
    }

    protected function tearDown(): void
    {
        $_SESSION = $this->sessionSnapshot;
    }

    // -------------------------------------------------------------------------
    // Helper: build a minimal field array with a correct x4token
    // -------------------------------------------------------------------------

    private function fieldsWithValidToken(string $formName = 'test_form'): array
    {
        return [
            [
                'label' => 'Name',
                'name'  => 'username',
                'type'  => 'text',
                'value' => '',
                'rule'  => 'required',
            ],
        ];
    }

    private function validToken(string $formName = 'test_form'): string
    {
        return md5($_SESSION['token'] . $formName);
    }

    // -------------------------------------------------------------------------
    // Valid token — form proceeds to field validation
    // -------------------------------------------------------------------------

    public function testValidTokenPassesCsrfCheck(): void
    {
        $formName = 'login';
        $data = [
            'x4token'  => $this->validToken($formName),
            'username' => 'paolo',
        ];

        $fields = $this->fieldsWithValidToken($formName);
        $tokenBefore = $_SESSION['token'];

        X4Validation_helper::form($fields, $formName, 'post', $data);

        // Token must NOT be rotated on a valid submission
        $this->assertSame($tokenBefore, $_SESSION['token'], 'Session token must not rotate on a valid CSRF check');
    }

    public function testValidTokenDoesNotInjectSessionExpiredError(): void
    {
        $formName = 'login';
        $data = [
            'x4token'  => $this->validToken($formName),
            'username' => 'paolo',
        ];

        $fields = $this->fieldsWithValidToken($formName);
        X4Validation_helper::form($fields, $formName, 'post', $data);

        // No field should carry a _session_expired error
        $hasExpiredError = false;
        foreach ($fields as $f) {
            if (!isset($f['error'])) continue;
            foreach ($f['error'] as $e) {
                if (($e['msg'] ?? '') === '_session_expired') {
                    $hasExpiredError = true;
                }
            }
        }

        $this->assertFalse($hasExpiredError, 'A valid CSRF token must not produce a _session_expired error');
    }

    // -------------------------------------------------------------------------
    // Missing token
    // -------------------------------------------------------------------------

    public function testMissingTokenFailsCsrfCheck(): void
    {
        $formName = 'contact';
        $data = ['username' => 'paolo'];  // no x4token key

        $fields = $this->fieldsWithValidToken($formName);
        $valid = X4Validation_helper::form($fields, $formName, 'post', $data);

        $this->assertFalse($valid, 'A missing x4token must fail validation');
    }

    public function testMissingTokenInjectsSessionExpiredError(): void
    {
        $formName = 'contact';
        $data = ['username' => 'paolo'];

        $fields = $this->fieldsWithValidToken($formName);
        X4Validation_helper::form($fields, $formName, 'post', $data);

        $hasExpiredError = false;
        foreach ($fields as $f) {
            if (!isset($f['error'])) continue;
            foreach ($f['error'] as $e) {
                if (($e['msg'] ?? '') === '_session_expired') {
                    $hasExpiredError = true;
                }
            }
        }

        $this->assertTrue($hasExpiredError, 'A missing x4token must inject a _session_expired error field');
    }

    public function testMissingTokenRotatesSessionToken(): void
    {
        $formName = 'contact';
        $tokenBefore = $_SESSION['token'];
        $data = ['username' => 'paolo'];

        $fields = $this->fieldsWithValidToken($formName);
        X4Validation_helper::form($fields, $formName, 'post', $data);

        $this->assertNotSame($tokenBefore, $_SESSION['token'], 'Session token must rotate after a failed CSRF check');
    }

    // -------------------------------------------------------------------------
    // Tampered token
    // -------------------------------------------------------------------------

    public function testTamperedTokenFailsCsrfCheck(): void
    {
        $formName = 'profile';
        $data = [
            'x4token'  => md5('wrong_seed' . $formName),
            'username' => 'hacker',
        ];

        $fields = $this->fieldsWithValidToken($formName);
        $valid = X4Validation_helper::form($fields, $formName, 'post', $data);

        $this->assertFalse($valid, 'A tampered x4token must fail validation');
    }

    public function testTamperedTokenRotatesSessionToken(): void
    {
        $formName = 'profile';
        $tokenBefore = $_SESSION['token'];
        $data = [
            'x4token'  => md5('wrong_seed' . $formName),
            'username' => 'hacker',
        ];

        $fields = $this->fieldsWithValidToken($formName);
        X4Validation_helper::form($fields, $formName, 'post', $data);

        $this->assertNotSame($tokenBefore, $_SESSION['token'], 'Session token must rotate after a tampered CSRF token');
    }

    // -------------------------------------------------------------------------
    // Token rotation quality
    // -------------------------------------------------------------------------

    public function testRotatedTokenIs64HexChars(): void
    {
        // Trigger a rotation by sending a missing token
        $data   = ['username' => 'x'];
        $fields = $this->fieldsWithValidToken('any');
        X4Validation_helper::form($fields, 'any', 'post', $data);

        $newToken = $_SESSION['token'];

        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{64}$/',
            $newToken,
            'Rotated token must be 64 lowercase hex characters (bin2hex of 32 random bytes)'
        );
    }

    public function testRotatedTokenDiffersAcrossFailures(): void
    {
        $data   = ['username' => 'x'];
        $fields = $this->fieldsWithValidToken('any');

        X4Validation_helper::form($fields, 'any', 'post', $data);
        $first = $_SESSION['token'];

        $fields = $this->fieldsWithValidToken('any');
        X4Validation_helper::form($fields, 'any', 'post', $data);
        $second = $_SESSION['token'];

        $this->assertNotSame($first, $second, 'Each token rotation must produce a unique value');
    }

    // -------------------------------------------------------------------------
    // Token is form-name scoped
    // -------------------------------------------------------------------------

    public function testTokenForOneFormDoesNotValidateAnother(): void
    {
        // Token computed for 'form_a' must not pass validation for 'form_b'
        $tokenForA = md5($_SESSION['token'] . 'form_a');
        $data = ['x4token' => $tokenForA];

        $fields = $this->fieldsWithValidToken('form_b');
        $valid = X4Validation_helper::form($fields, 'form_b', 'post', $data);

        $this->assertFalse($valid, 'A token scoped to form_a must not validate form_b');
    }
}
