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
 * Helper for plugin handling
 *
 * @package X4WEBAPP
 */
class X4Plugin_core
{
	// dictionary obj
	protected ?X4Dict_model $dict = null;

	// site obj
	protected X4Site_model $site;

	// DI container — available to plugins that need to resolve shared services
	protected X4Container_core $container;

	/**
	 * Set site obj and wire container
	 */
	public function __construct(X4Site_model $site)
	{
		$this->site = $site;
		$this->container = X4Core_core::$container;
	}

	/**
	 * Return the dict singleton for the current area+lang, creating it if needed.
	 * Plugins that call $this->getDict() avoid spawning a duplicate X4Dict_model.
	 */
	protected function getDict() : X4Dict_model
	{
		if ($this->dict === null)
		{
			$key = 'dict.'.X4Route_core::$area.'.'.X4Route_core::$lang;
			if ($this->container->has($key))
			{
				$this->dict = $this->container->make($key);
			}
			else
			{
				$this->dict = new X4Dict_model(X4Route_core::$area, X4Route_core::$lang);
			}
		}
		return $this->dict;
	}

	/**
	 * Set empty arguments for plugin
	 */
	public function check_args(array &$args, array $values) : void
	{
		$n = sizeof($values);
		for ($i = 0; $i < $n; $i++)
		{
			if (!isset($args[$i]) || empty($args[$i]))
            {
				$args[$i] = $values[$i];
            }
		}
	}
}

// X3plugin interface is defined in X3plugin.php (own file for PSR-4 autoloading)
