<?php
namespace X3CMS;
defined('ROOT') or die('No direct script access.');
/**
 * X3 CMS - A smart Content Management System
 *
 * @author		Paolo Certo
 * @copyright	(c) CBlu.net di Paolo Certo
 * @license		https://www.gnu.org/licenses/gpl-3.0.html
 * @package		X3CMS
 */

// Scripts injected at the end of every page template
?>
<script>
// ── Service Worker registration ────────────────────────────────────────────
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
        navigator.serviceWorker
            .register('<?php echo BASE_URL ?>sw.js')
            .catch(function (err) {
                if (typeof console !== 'undefined') {
                    console.warn('SW registration failed:', err);
                }
            });
    });
}
</script>
