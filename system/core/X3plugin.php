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
 * Interface for plugin modules
 *
 * @package X4WEBAPP
 */
interface X3plugin
{
	/**
	 * Default method
	 */
	public function get_module(stdClass $page, array $args, string $param = '') : mixed;

	/**
	 * call plugin actions
	 */
	 public function plugin(string $control, mixed $a, mixed $b, mixed $c, mixed $d) : void;
}
