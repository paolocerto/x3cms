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

$msg = (empty($msg)) ? 'Item not found.' : $msg;
?>
<h2><?php echo $title ?></h2>
<p><?php echo $msg ?></p>
