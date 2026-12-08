<?php
namespace X3CMS;
defined('ROOT') or die('No direct script access.');
/**
 * X3 CMS - A smart Content Management System
 *
 * @author		Paolo Certo
 * @copyright	(c) CBlu.net di Paolo Certo
 * @license		https://www.gnu.org/licenses/agpl.htm
 * @package		X3CMS
 */

// full modal view

$close = (isset($close))
    ? $close
    : '<a @click="close()"><i class="fa-solid fa-circle-xmark fa-2x"></i></a>';

?>
<div class="overflow-hidden">
    <div
        id="xmodal"
        class="xmodal w-full no-spread h-screen bg-white overflow-y-scroll p-6 pb-8 text-gray-700"
    >
        <div class="modal_head flex flex-row items-center justify-between mb-10">
            <h2><?php echo $title ?></h2>
            <?php echo $close ?>
        </div>
        <?php echo $content ?>
    </div>
</div>
