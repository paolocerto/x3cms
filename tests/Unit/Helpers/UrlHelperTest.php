<?php
/**
 * Unit tests for X4Url_helper
 *
 * Only pure, side-effect-free methods are tested here — no network calls,
 * no cURL, no DOM parsing that requires a live URL.
 *
 * Tested methods:
 *   youtube_embed()   — converts a YouTube URL to an embed URL
 *   getTitle()        — extracts <title>…</title> from an HTML string
 *
 * Methods intentionally skipped:
 *   extract_tags_from_url() / meta() — require live HTTP (cURL)
 *   utf_fixer()                       — delegates to X4Text_helper::fix_encoding,
 *                                       covered by TextHelperTest
 *   compact_meta()                    — contains a type-hint typo ('aray'); not called
 *
 * Run with:
 *   vendor/bin/phpunit --testsuite unit
 */

use PHPUnit\Framework\TestCase;
use X3CMS\X4Text_helper;
use X3CMS\X4Url_helper;

class UrlHelperTest extends TestCase
{
    // ------------------------------------------------------------------
    // youtube_embed()
    // ------------------------------------------------------------------

    public function testYoutubeEmbedFromShortUrl(): void
    {
        // youtu.be/<code> → embed/<code>
        $result = X4Url_helper::youtube_embed('https://youtu.be/dQw4w9WgXcQ');
        $this->assertSame('https://www.youtube.com/embed/dQw4w9WgXcQ', $result);
    }

    public function testYoutubeEmbedStripsQueryString(): void
    {
        // The query string is stripped: only the path segment after the last / is used.
        $result = X4Url_helper::youtube_embed('https://www.youtube.com/embed/abc123?feature=oembed');
        $this->assertSame('https://www.youtube.com/embed/abc123', $result);
    }

    public function testYoutubeEmbedFromWatchUrlAfterConversion(): void
    {
        // The caller is expected to normalise watch?v= → youtu.be/ first
        // (that normalisation happens in extract_tags_from_url).
        // Verify the embed conversion from a youtu.be URL works correctly.
        $result = X4Url_helper::youtube_embed('https://youtu.be/xxxxxxxxxxx');
        $this->assertSame('https://www.youtube.com/embed/xxxxxxxxxxx', $result);
    }

    // ------------------------------------------------------------------
    // getTitle()
    // ------------------------------------------------------------------

    public function testGetTitleExtractsFromWellFormedHtml(): void
    {
        $html   = '<html><head><title>My Page Title</title></head><body></body></html>';
        $result = X4Url_helper::getTitle($html);

        $this->assertIsArray($result);
        $this->assertCount(1, $result);
        $this->assertStringContainsString('My Page Title', $result[0]);
    }

    public function testGetTitleReturnsEmptyArrayWhenNoTitlePresent(): void
    {
        $html   = '<html><head></head><body><p>No title here</p></body></html>';
        $result = X4Url_helper::getTitle($html);

        $this->assertSame([], $result);
    }

    public function testGetTitleHandlesMultilineTitle(): void
    {
        $html   = "<title>\n  Multiline Title\n</title>";
        $result = X4Url_helper::getTitle($html);

        $this->assertNotEmpty($result);
        $this->assertStringContainsString('Multiline Title', $result[0]);
    }
}
