<?php
namespace X3CMS;
use ReflectionClass;
use ReflectionException;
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
 * Core class
 * THIS FILE IS DERIVED FROM KOHANA
 *
 * @package X4WEBAPP
 */
final class X4Core_core
{
	// controller path
	private static $controller = '';
	// The singleton instance of the controller
	public static $insta;
	// The final output that will displayed
	public static $output = '';
	// Db connections data
	public static $db = [];
	// Dependency injection container
	public static X4Container_core $container;
	// Caching active
	private static $caching = false;
	// Return instance
	private static $inst = true;

	/**
	 * Set the contest
	 */
	public static function setCore(array $default, mixed $db = null, string $cli = ''): void
	{
		// set the route
		if (defined('X3CLI') && !empty($cli))
		{
		    X4Route_core::set_route($cli, $default);
		}
		else
		{
		    X4Route_core::set_route($_SERVER['REQUEST_URI'], $default);
		}

		// check if controller exists
		self::$controller = X4Route_core::controller_path();

		// set db data
		if (!is_null($db))
		{
			self::$db = $db;
		}

		// Start output buffering
		ob_start([self::class, 'output_buffer']);

		// Plugin fallback autoloader — composer classmap covers system/ and cms/;
		// this handles classes from dynamically-installed plugins (not in the classmap).
		spl_autoload_register([self::class, 'auto_load']);

		// Bootstrap the DI container (after autoloader so X4Container_core can be found)
		self::$container = new X4Container_core();

		// Run the controller
		self::instance();

		// Enable output handling
		self::shutdown();
	}

	/**
	 * Load the controller and run the method and return the controller
	 */
	final public static function & instance()
	{
		if (self::$insta === null)
		{
			// Include the Controller file

			require_once self::$controller;

			// Make sure the controller class exists
			try
			{
                // Start validation of the controller
				$class = new ReflectionClass(__NAMESPACE__.'\\'.ucfirst(str_replace('-', '_', X4Route_core::$control).'_controller'));
			}
			catch (ReflectionException $e)
			{
				// Controller does not exist
				$class = new ReflectionClass(__NAMESPACE__.'\\X4Page_controller');
			}

			// Create a new controller instance, injecting the container
			$controller = $class->newInstanceArgs([self::$container]);

			// caching
            self::caching();

			if (self::$inst)
			{
				try
				{
					// Load the controller method
					$method = $class->getMethod(str_replace('-', '_', X4Route_core::$method));
					if ($method->isProtected() or $method->isPrivate())
					{
						// Do not attempt to invoke protected methods
						throw new ReflectionException('protected controller method');
					}
					// Default arguments
					$arguments = X4Route_core::$args;
				}
				catch (ReflectionException $e)
				{
					// Use __call instead
					$method = $class->getMethod('__call');
					// Use arguments in __call format
					$arguments = array(X4Route_core::$method, X4Route_core::$args);
				}
				// Execute the controller method
				$method->invokeArgs($controller, $arguments);
			}
		}
		return self::$insta;
	}

    /**
	 * caching
	*/
	final public static function caching(): void
	{
        // only if area is public and _POST is empty
        if (CACHE && X4Route_core::$folder == 'public' && !X4Route_core::$post && empty(X4Route_core::$query_string))
        {
            X4Cache_core::setPrefix(COOKIE);
            X4Cache_core::setStore(X4Files_helper::$secret_path.'cache/');

            // if no cache to read
            if (!X4Cache_core::start($_SERVER['REQUEST_URI'], CACHE_TIME))
            {
                self::$caching = true;
            }
            else
            {
                self::$inst = false;
                if (DEBUG)
                {
                    echo X4Bench_core::info('<p class="text-center pt-4 text-xs">X4WebApp v. {x4wa_version} - execution time: {execution_time} - memory usage: {memory_usage} - queries: {queries} - included files: {included_files}</p>');
                }
            }
        }
    }

	/**
	 * output handler.
	 */
	final public static function output_buffer(string $output) : string
	{
		// Set final output
		self::$output = $output;

		// Set and return the final output
		return self::$output;
	}

	/**
	 * Triggers the shutdown by closing the output buffer
	 */
	public static function shutdown(): void
	{
		// This will flush the buffer
		if (ob_get_level())
		{
			while (@ob_end_flush());
		}

		// close caching
		if (self::$caching && !defined('NOCACHE'))
		{
			X4Cache_core::end(self::$output);
		}
	}

	/**
	 * Plugin fallback autoloader.
	 *
	 * Composer's classmap covers all classes under system/ and cms/.
	 * This loader handles classes from plugins that were installed after the
	 * last `composer dump-autoload` run (i.e. not yet in the classmap).
	 */
	public static function auto_load(string $class) : bool
	{
		if (class_exists($class, false))
		{
			return true;
		}

		// Strip namespace prefix so directory lookups work regardless of namespace
		$bare = str_contains($class, '\\') ? substr($class, strrpos($class, '\\') + 1) : $class;

		$suffix = strtolower(substr($bare, strrpos($bare, '_') + 1));

		$dirs = match ($suffix)
		{
			'model'      => [PATH.'plugins/'.strtolower(str_replace('_model', '', $bare)).'/models/'],
			'helper'     => [PATH.'plugins/'.strtolower(str_replace('_helper', '', $bare)).'/helper/'],
			'plugin'     => [
				PATH.'plugins/',
				PATH.'plugins/'.strtolower(str_replace('_plugin', '', $bare)).'/controllers/',
			],
			'controller' => [PATH.'plugins/'.strtolower(str_replace('_controller', '', $bare)).'/controllers/'],
			default      => [],
		};

		foreach ($dirs as $d)
		{
			if (file_exists($d.$bare.'.php'))
			{
				require_once $d.$class.'.php';
				return true;
			}
		}
		return false;
	}
}
