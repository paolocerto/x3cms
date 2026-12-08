<?php defined('ROOT') or die('No direct script access.');
/**
 * X3 CMS - A smart Content Management System
 *
 * @author		Paolo Certo
 * @copyright	(c) CBlu.net di Paolo Certo
 * @license		https://www.gnu.org/licenses/gpl-3.0.html
 * @package		X3CMS
 */

// PWA app-shell template
// Select this template in the CMS admin to give a page an app-like layout:
//   - Fixed top bar (title + back button)
//   - Scrollable main content area
//   - Optional bottom navigation bar
//   - Install-prompt banner (defined in pwa_head_view)
//   - Safe-area insets for notched devices

$view = new X4View_core('default/pwa_head');
$view->site = $this->site;
$view->page = $page;
$view->args = $args;
echo $view->render(false);
?>

    <!-- PWA top bar -->
    <header class="pwa-topbar fixed top-0 left-0 right-0 z-30 flex items-center justify-between px-4 py-3 bg-gray-900 text-white" style="padding-top: calc(0.75rem + env(safe-area-inset-top));">

        <!-- Back / home button -->
        <button
            type="button"
            class="w-8 h-8 flex items-center justify-center rounded-full hover:bg-white/10 transition"
            onclick="history.length > 1 ? history.back() : (window.location.href = '<?php echo BASE_URL ?>')"
            aria-label="Back"
        >
            <i class="fa-solid fa-chevron-left"></i>
        </button>

        <!-- Page title -->
        <h1 class="text-base font-semibold truncate mx-3">
            <?php echo isset($page) ? stripslashes($page->title) : stripslashes($this->site->data->title) ?>
        </h1>

        <!-- Optional right slot (push button, profile icon, etc.) -->
        <div class="w-8 h-8 flex items-center justify-center">
<?php
// Push notification button if x3push is installed
echo stripslashes(X4Theme_helper::module($this->site, $page, [], 'x3push', 'button'));
?>
        </div>

    </header>

    <!-- Main content area (padded to avoid top bar overlap) -->
    <main
        id="pwa-content"
        class="pwa-content pt-16 min-h-screen"
        x-data="page_box()"
        x-cloak
        style="padding-top: calc(4rem + env(safe-area-inset-top)); padding-bottom: calc(4rem + env(safe-area-inset-bottom));"
    >

<?php
// banner
echo stripslashes(X4Theme_helper::module($this->site, $page, [], 'x3banners', 'banner_top'));

// Empty pages
if (X4Theme_helper::empty_sections($sections))
{
    echo '<div class="section px-4 py-10 text-center">
            <h2>'._WARNING.'</h2>
            <p>'._GLOBAL_PAGE_NOT_FOUND.'</p>
          </div>';
}
else
{
    $index = 0;
    $css   = [];

    foreach ($sections as $k => $v)
    {
        $index++;
        echo X4Theme_helper::sectionize($css, $this->site, $page, $args, $index, $v, 'tailwind');
    }

    if (!empty($css))
    {
        echo '<style>'.implode(NL, $css).'</style>';
    }
}
?>

    </main>
    <!-- end main content -->

    <!-- PWA bottom navigation bar -->
    <nav
        class="pwa-bottombar fixed bottom-0 left-0 right-0 z-30 bg-gray-900 text-white flex items-center justify-around px-2"
        style="padding-bottom: env(safe-area-inset-bottom); height: calc(3.5rem + env(safe-area-inset-bottom));"
    >
        <a href="<?php echo BASE_URL ?>" class="pwa-nav-item flex flex-col items-center gap-0.5 py-2 px-3 text-xs hover:text-blue-400 transition <?php echo (isset($page) && $page->url === '') ? 'text-blue-400' : 'text-gray-400' ?>">
            <i class="fa-solid fa-house fa-lg"></i>
            <span><?php echo defined('_HOME_PAGE') ? _HOME_PAGE : 'Home' ?></span>
        </a>

<?php
// Menu items in bottom nav — pulls from the 'menu_top' menu set
if (!empty($menus['menu_top']))
{
    $count = 0;
    foreach ($menus['menu_top'] as $item)
    {
        if ($count >= 3) break; // max 3 extra items to keep bar uncluttered
        $active = (isset($page) && strpos($page->ordinal, $item->ordinal) === 0) ? 'text-blue-400' : 'text-gray-400';
        echo '<a href="'.BASE_URL.$item->url.'" class="pwa-nav-item flex flex-col items-center gap-0.5 py-2 px-3 text-xs hover:text-blue-400 transition '.$active.'">
            <i class="fa-solid fa-circle fa-lg"></i>
            <span>'.htmlspecialchars($item->name, ENT_QUOTES, 'UTF-8').'</span>
        </a>';
        $count++;
    }
}
?>

    </nav>
    <!-- end bottom nav -->

<?php
// cookie policy
echo stripslashes(X4Theme_helper::module($this->site, $page, [], 'x4cookie', 'alert'));

// end-of-page scripts (includes SW registration)
$view = new X4View_core('script');
echo $view->render(false);
?>
</body>
</html>
