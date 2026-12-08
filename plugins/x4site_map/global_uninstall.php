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

// x4site_map global_uninstall

$mod_name = 'x4site_map';
$required = [];

$sql = [];
$sql[] = 'DELETE FROM modules WHERE id = '.intval($id);
