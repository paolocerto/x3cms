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

// PWA head view
// Used by themes/default/templates/pwa.php
// Extends head_menu_view with an install-prompt banner and standalone-mode helpers.

// check for redirect
X4Theme_helper::redirect();

$title = $css = '';
$robots = 'index,follow';
$description = stripslashes($this->site->data->description);
if (isset($page))
{
    $title = stripslashes($page->title).' | ';
    $description = (empty($page->description))
        ? $description
        : stripslashes($page->description);
    if (!empty($page->robot)) { $robots = $page->robot; }
    $css = $page->css;
}

$site_title = htmlspecialchars($this->site->data->title, ENT_QUOTES, 'UTF-8');

header('X-UA-Compatible: IE=edge');
?>
<!DOCTYPE html>
<html lang="<?php echo X4Route_core::$lang ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

    <title><?php echo $title.$this->site->data->title ?></title>
    <meta name="description" content="<?php echo $description ?>">
    <meta name="robots" content="<?php echo $robots ?>">

    <!-- PWA core -->
    <link rel="manifest" href="<?php echo BASE_URL ?>manifest.webmanifest">
    <meta name="theme-color" content="#1a1a2e">
    <meta name="mobile-web-app-capable" content="yes">

    <!-- iOS PWA -->
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="<?php echo $site_title ?>">
    <link rel="apple-touch-icon" href="<?php echo THEME_URL ?>img/icon-192.png">
    <link rel="apple-touch-startup-image" href="<?php echo THEME_URL ?>img/splash.png">

    <!-- Favicon -->
    <link rel="shortcut icon" href="<?php echo THEME_URL ?>favicon.png" type="image/png">

    <!-- CSS -->
<?php
echo (file_exists($_SERVER['DOCUMENT_ROOT'].'/themes/default/css/tailwind_wt.css'))
    ? '<link rel="stylesheet" href="'.ROOT.'themes/default/css/tailwind_wt.css?v=1">'
    : '<script src="https://cdn.tailwindcss.com"></script>';
?>
    <link rel="stylesheet" href="<?php echo THEME_URL ?>css/fa.all.min.css">
<?php
echo (!DEVEL && file_exists($_SERVER['DOCUMENT_ROOT'].'/themes/'.$this->site->area->theme.'/css/'.$css.'.min.css'))
    ? '<link rel="stylesheet" href="'.THEME_URL.'css/'.$css.'.min.css?v=0">'
    : '<link rel="stylesheet" href="'.THEME_URL.'css/'.$css.'.css?v=2">';
?>

    <!-- JS -->
    <script defer src="<?php echo THEME_URL ?>js/alpine.min.js"></script>
    <script>
        const domain = "<?php echo $this->site->data->domain ?>",
              root   = domain + "<?php echo BASE_URL ?>",
              theme  = "<?php echo $this->site->area->theme ?>",
              area_id = <?php echo $page->id_area ?>,
              lang   = "<?php echo $page->lang ?>",
              area   = "<?php echo X4Route_core::$area ?>",
              completed = "<?php echo _MSG_OK ?>",
              warning   = "<?php echo _WARNING ?>",
              error     = "<?php echo _MSG_ERROR ?>";
    </script>
<?php
echo (!DEVEL && file_exists($_SERVER['DOCUMENT_ROOT'].'/themes/'.$this->site->area->theme.'/js/script.min.js'))
    ? '<script src="'.THEME_URL.'js/script.min.js?v=3"></script>'
    : '<script src="'.THEME_URL.'js/script.js?v=12"></script>';
?>

    <style>
        /* Safe-area insets for notched devices */
        body { padding-top: env(safe-area-inset-top); padding-bottom: env(safe-area-inset-bottom); }
        /* Hide browser chrome elements when running standalone */
        @media (display-mode: standalone) {
            .pwa-hide-standalone { display: none !important; }
        }
    </style>

</head>
<?php
$view = new X4View_core('default/analytics');
echo $view->render(false);
?>
<body class="w-full min-h-screen" onload="targetBlank()">

    <!-- modal -->
    <div
        id="modal"
        class="block fixed top-0 left-0 h-full w-full bg-gray-100 bg-opacity-60 z-50 overflow-y-auto overflow-x-hidden outline-none"
        style="backdrop-filter: blur(3px);"
        x-data="xmodal()"
        x-show="modal"
        x-on:close.window="modal = false"
        x-on:reload.window="reload($event.detail)"
        x-on:popup.window="popup($event.detail)"
        x-on:failed.window="failed($event.detail)"
        x-on:completed.window="completed($event.detail)"
        x-transition:enter.duration.600ms
        x-transition:leave.duration.200ms
        x-cloak
    >
        <div class="block fixed top-0 left-0 h-dvh w-full" x-html="html_modal"></div>
    </div>
    <!-- end modal -->

    <!-- PWA install banner (hidden until browser fires beforeinstallprompt) -->
    <div
        id="pwa-install-banner"
        class="hidden fixed bottom-0 left-0 right-0 z-40 bg-gray-900 text-white px-4 py-3 flex items-center justify-between shadow-lg"
        x-data="pwaInstall()"
        x-show="showBanner"
        x-cloak
    >
        <span class="text-sm"><?php echo (defined('_PWA_INSTALL_MSG') ? _PWA_INSTALL_MSG : 'Add to Home Screen for the best experience') ?></span>
        <div class="flex gap-3">
            <button @click="install()" class="text-sm font-semibold bg-white text-gray-900 rounded px-3 py-1">
                <?php echo (defined('_PWA_INSTALL_BTN') ? _PWA_INSTALL_BTN : 'Install') ?>
            </button>
            <button @click="dismiss()" class="text-sm text-gray-400">✕</button>
        </div>
    </div>

    <script>
    function pwaInstall() {
        return {
            showBanner: false,
            deferredPrompt: null,
            init() {
                if (localStorage.getItem('pwa-install-dismissed')) return;
                window.addEventListener('beforeinstallprompt', (e) => {
                    e.preventDefault();
                    this.deferredPrompt = e;
                    this.showBanner = true;
                });
            },
            async install() {
                if (!this.deferredPrompt) return;
                this.deferredPrompt.prompt();
                const { outcome } = await this.deferredPrompt.userChoice;
                this.deferredPrompt = null;
                this.showBanner = false;
                if (outcome === 'accepted') {
                    localStorage.setItem('pwa-install-dismissed', '1');
                }
            },
            dismiss() {
                this.showBanner = false;
                localStorage.setItem('pwa-install-dismissed', '1');
            }
        }
    }
    </script>
