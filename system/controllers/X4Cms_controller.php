<?php
namespace X3CMS;
use stdClass;
defined('ROOT') or die('No direct script access.');
/**
 * X3 CMS - A smart Content Management System
 *
 * @author		Paolo Certo
 * @copyright	(c) CBlu.net di Paolo Certo
 * @license		https://www.gnu.org/licenses/gpl-3.0.html
 * @package		X4WEBAPP
 */

/**
 * X4Cms specialized controller
 *
 * @package		X3CMS
 */
class X4Cms_controller extends X4Controller_core
{
	/**
	 * Dictionary model
	 */
	protected $dict;

	/**
	 * Site model
	 */
	protected $site;

	/**
	 * Constructor
	 * Set site and dict, define BASE_URL, THEME_URL and X4WebApp version
	 */
	public function __construct(X4Container_core $container)
	{
		parent::__construct($container);

		// Register X4Site_model as a singleton if not yet bound
		if (!$this->container->has('site'))
		{
			$this->container->singleton('site', fn($c) => new X4Site_model());
		}
		$this->site = $this->container->make('site');

		// Inject the admin uid so get_menus() / get_subpages() never read $_SESSION directly
		if (isset($_SESSION['xuid']))
		{
			$this->site->set_user((int) $_SESSION['xuid']);
		}

		// Register X4Dict_model keyed by area+lang (different areas get their own dict)
		$dictKey = 'dict.'.X4Route_core::$area.'.'.$this->site->lang;
		if (!$this->container->has($dictKey))
		{
			$area = X4Route_core::$area;
			$lang = $this->site->lang;
			$this->container->singleton($dictKey, fn($c) => new X4Dict_model($area, $lang));
		}
		$this->dict = $this->container->make($dictKey);

        if (!$this->site->area->xon)
        {
            // redirect to public
            header('Location: /'.$this->site->area->lang.'/public/home');
        }

		// set the lang if required
		$lang = (MULTILANGUAGE)
		    ? $this->site->lang.'/'
		    : '';

		// to avoid double define
		if (!defined('BASE_URL'))
		{
			// define BASE_URL
			if (X4Route_core::$area != 'public')
			{
				define('BASE_URL', ROOT.$lang.X4Route_core::$area.'/');
			}
			else
			{
				define('BASE_URL', ROOT.$lang);
			}

			define('RTL', $this->site->data->rtl);
			define('THEME', $this->site->area->theme.'/');
            define('THEME_URL', '/themes/'.$this->site->area->theme.'/');
			define('X4VERSION', 0.5);
			define('X3VERSION', $this->site->data->version);
		}
	}

	/**
	 * Get the page information by url
	 */
	public function get_page(string $url): stdClass
	{
		$page = $this->site->get_page(str_replace('_', '-', $url));
		if ($page)
		{
			// return page object
			return $page;
		}
		// page not found — never returns
		$this->__call('');
	}

	/**
	 * Action for undefined method
	 * redirect to msg
	 */
	public function __call(string $method, array $args = []): void
	{
		header('Location: '.BASE_URL.'msg/message/_page_not_found');
		die;
	}
}

// X3plugin_controller interface is defined in X3plugin_controller.php (own file for PSR-4 autoloading)
