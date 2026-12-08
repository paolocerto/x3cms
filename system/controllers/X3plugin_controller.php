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
 * Interface for plugin controllers
 *
 * @package X4WEBAPP
 */
interface X3plugin_controller
{
	/**
	 * Default method
	 */
	public function mod(int $id_area, string $lang = '', int $pp = 0): void;
}
