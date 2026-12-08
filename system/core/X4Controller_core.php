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
 * Controller class
 * THIS FILE IS DERIVED FROM KOHANA
 *
 * @package X4WEBAPP
 */
abstract class X4Controller_core
{
	/**
	 * The DI container — available in every controller and subclass
	 */
	protected X4Container_core $container;

	/**
	 * Loads URI, and Input into this controller.
	 * Accepts the container injected by X4Core_core::instance().
	 */
	public function __construct(X4Container_core $container)
	{
		$this->container = $container;

		if (X4Core_core::$insta == null)
		{
			// Set the instance to the first controller loaded
			X4Core_core::$insta = $this;
		}
	}

	/**
	 * Handles methods that do not exist
	 */
	public function __call(string $method, array $args): void
	{
		// Default to showing a 404 page
		die('system.404');
	}

	/**
	 * Includes a View within the controller scope
	 */
	public function load_view(string $filename, array $input_data): string|false
	{
		if ($filename == '') return '';

		// Buffering on
		ob_start();

		// Import the view variables to local namespace
		extract($input_data, EXTR_SKIP);

		// Views are straight HTML pages with embedded PHP, so importing them
		// this way insures that $this can be accessed as if the user was in
		// the controller, which gives the easiest access to libraries in views
		// Note: plain include (not include_once) so the same view can be rendered multiple times
		include $filename;

		// Fetch the output and close the buffer
		return ob_get_clean();
	}

}
