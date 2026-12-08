<?php
namespace X3CMS;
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
 * Router class
 * THIS FILE IS DERIVED FROM KOHANA
 *
 * @package X4WEBAPP
 */
final class X4Route_core
{
	// this variables hold route data
	public static $protocol  = 'http';
	public static $lang  = '';
	public static $area = 'public';
	public static $folder = 'public';
	public static $control = 'home';
	public static $method = '_default';
	public static $args = [];
	// GET
	public static $query_string = '';
	// POST
	public static $post = false;
    // php://input
    public static $input = false;

	// URI
	public static $uri = '';

	/*
	 * Default configuration
	 */
	private static $default = [];

	/*
	 * Areas for IDs
	 */
	public static $areas = array(
	    'x3cli' => 0,    // for PHP CLI
        'admin' => 1,
        'public' => 2,
        'private' => 3,
        'apwa' => 4
    );

	/*
	 * Localization options
	 * Add what you need if is missing
	 */
	public static $locales = array(
	    'sf' => 'af_ZA',
	    'ar' => 'ar_SA',
	    'bg' => 'bg_BG',
	    'cs' => 'cs_CZ',
        'da' => 'da_DK',
        'de' => 'de_DE',
        'el' => 'el_GR',
        'en' => 'en_US',
        'fi' => 'fi_FI',
        'fr' => 'fr_FR',
        'hi' => 'hi_IN',
        'hr' => 'hr_HR',
        'id' => 'id_ID',
        'it' => 'it_IT',
        'jp' => 'ja_JP',
        'lo' => 'lo_LA',
        'nl' => 'nl_NL',
        'no' => 'no_NO',
        'ph' => 'ph_PH',
        'pt' => 'pt_PT',
        'ro' => 'ro_RO',
        'ru' => 'ru_RU',
        'sp' => 'es_ES',
        'sv' => 'sv_SE',
        'th' => 'th_TH',
        'tr' => 'tr_TR',
        'uk' => 'uk_UA',
        'vi' => 'vi_VN',
        'zh' => 'zh_CN'
    );

	/**
	 * Set the route
	 */
	public static function set_route(string $request_uri, array $default_config = []) : void
	{
		// set the URI
		self::$uri = $request_uri;

		// set default
		if (empty(self::$default))
		{
			self::$default = $default_config;
		}

		// set proptocol
		if (isset($_SERVER['HTTPS']))
		{
			self::$protocol = 'https';
		}

		// clean uri string
		$uri_str = (ROOT != '/')
			? trim(str_replace(ROOT, '', $request_uri), '/')
			: trim($request_uri, '/');

		// set default route
		if (empty($uri_str))
		{
			$uri_str = $default_config['x3default_route'];
		}

		// handle querystring
		$us = explode('?', $uri_str);
		// sanitize
		if (isset($us[1]))
		{
			self::$query_string = $us[1];
		}

		// check post
		self::$post = (isset($_POST) && !empty($_POST));

        // check php://input
        $inputJSON = file_get_contents('php://input');
        if (!empty($inputJSON))
        {
            $tmp = json_decode($inputJSON, TRUE);
            if (is_array($tmp))
            {
                self::$input = $tmp;
            }
        }
        elseif (is_array($_POST))
        {
            self::$input = $_POST;
        }

		// uri segments array
		self::$args = explode('/', $us[0]);

		// check alternative languages
		if (strlen(self::$args[0]) == 2)
		{
			self::$lang = array_shift(self::$args);
			self::set_locale(self::$lang);
		}

		// area
		if (!empty(self::$args))
		{
			if (is_dir(APATH.'controllers/'.self::$args[0]))
			{
				// the area has a dedicated folder
				if (self::$args[0] == 'x3cli')
				{
					// check for valid cli call
					if (defined('X3CLI') && php_sapi_name() === 'cli')
					{
						self::$area = self::$folder = array_shift(self::$args);
					}
				}
				else
				{
				    self::$area = self::$folder = array_shift(self::$args);
				}
			}
			elseif (isset($default_config[self::$args[0]]))
			{
				// the area has not a dedicated folder

				// set additional area
				self::$area = array_shift(self::$args);

				// set the folder
				self::$folder = $default_config[self::$area];

				// add additional area to the areas array
				self::$areas[self::$area] = $default_config[self::$area.'_id'];
			}
		}

		// controller
		if (!empty(self::$args))
		{
			self::$control = array_shift(self::$args);
		}

		// method
		if (!empty(self::$args))
		{
			self::$method = array_shift(self::$args);
		}

		// home
		if (empty(self::$control))
		{
			self::$method = self::$control = 'home';
		}
	}

	/**
	 * set the lang
	 */
	public static function set_lang($code) : void
	{
		if (empty(self::$lang))
		{
		    if (isset(self::$locales[$code]))
		    {
		        self::$lang = $code;
		    }
            else
            {
                // fall back to the first defined locale rather than a hardcoded language
                reset(self::$locales);
                self::$lang = key(self::$locales);
            }
            self::set_locale(self::$lang);
		}
	}

	/**
	 * set the localization
	 */
	public static function set_locale(string $code) : void
	{
	    if (isset(self::$locales[$code]))
	    {
	        setlocale(LC_ALL, self::$locales[$code].'.UTF-8');
	    }
	}

	/**
	 * get query string
	 */
	public static function get_query_string() : array
	{
        $a = [];
        $items = $_GET;
        // get from URL
        parse_str(self::$query_string, $uqs);
        foreach ($items as $k => $v)
        {
            if (is_array($v))
            {
                // is a multiselect, get an array
                $a[$k] = $v;
            }
            else
            {
                $a[$k] = isset($uqs[$k])
                    ? trim(strip_tags(urldecode($uqs[$k])))
                    : urldecode($_GET[$k]);
            }
        }
        return $a;
	}

	/**
	 * get the route
	 */
	public static function get_route() : string
	{
	    $param = (isset(self::$args[0]) && self::$args[0] == '_default')
			? ''
			: '/'.implode('/', self::$args);

		$area = (self::$area == 'public')
			? ''
			: self::$area.'/';

		$lang = (MULTILANGUAGE)
			? '/'.self::$lang
			: '';

		return $lang.'/'.$area.self::$control.'/'.self::$method.$param;
	}

	/**
	 * redirect to new route
	 */
	public static function redirect(array $route) : void
	{
		$old_route = self::get_route();
		// replace route items
		foreach ($route as $k => $v)
		{
			switch ($k)
			{
			case 'args':
				self::$args = explode('/', $v);
				break;
			default:
				self::$$k = $v;
				break;
			}
		}
		// avoids loop
		$new_route = self::get_route();
		if ($new_route != $old_route)
		{
			// redirect
			header('Location: '.self::get_route());
		}
		else
		{
			header('Location: '.BASE_URL.'msg/message/_page_not_found');
		}
		die;
	}

	/**
	 * get the URI
	 */
	public static function get_uri(bool $query_string = true) : string
	{
	    $uri = ($query_string)
	        ? self::$uri
	        : str_replace('?'.self::$query_string, '', self::$uri);

        $port = (!in_array((int) $_SERVER['SERVER_PORT'], [80, 443]))
            ? ':'.(int) $_SERVER['SERVER_PORT']
            : '';

		return self::$protocol.'://'.$_SERVER['SERVER_NAME'].$port.$uri;
	}

	/**
	 * get controller path
	 */
	public static function controller_path() : string
	{
		$folder = str_replace('-', '_', self::$folder);
		$control = str_replace('-', '_', self::$control);

		if (file_exists(APATH.'controllers/'.$folder.'/'.$control.'_controller.php'))
		{
			// app controller
			return APATH.'controllers/'.$folder.'/'.$control.'_controller.php';
		}
		elseif (file_exists(PATH.'plugins/'.$control.'/controllers/'.$control.'_controller.php'))
		{
			// plugin controller
			return PATH.'plugins/'.$control.'/controllers/'.$control.'_controller.php';
		}
		else
		{
			// x4page generic controller
			array_unshift(self::$args, self::$method);
			self::$method = self::$control;
			return SPATH.'controllers/X4Page_controller.php';
		}
	}

	/**
	 * get id_area
	 */
	public static function get_id_area(string $area = '') : int
	{
        $area = $area ?: self::$area;

        return (isset(self::$areas[$area]))
            ? self::$areas[$area]
            : self::$default[$area.'_id'];
	}

    /**
	 * get area name by ID
	 */
	public static function get_area_by_id(int $id_area) : string
	{
        $areas = array_flip(X4Route_core::$areas);
        return $areas[$id_area];
	}

}
