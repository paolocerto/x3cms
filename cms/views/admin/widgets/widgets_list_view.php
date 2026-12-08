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
?>
<h1 class="mt-6"><?php echo $page->icon.' '._WIDGETS_MANAGER ?></h1>
<?php
if ($items)
{
	echo '<table class="mb-0">
        <thead>
	        <tr>
                <th>'._WIDGETS_ITEMS.'</th>
                <th class="w-28">'._ACTIONS.'</th>
            </tr>
        </thead>
    </table>
	<div x-data="xsortable()" x-init="setup(\'sortable\', \'widgets/ordering\')">
        <div id="sortable">';

	$order = [];
	$n = sizeof($items);
	foreach ($items as $i)
	{
		$statuses = AdminUtils_helper::statuses($i);

        $actions = AdminUtils_helper::link('xon', 'widgets/set/xon/'.$i->id.'/'.intval(!$i->xon), $statuses);
        $actions .= AdminUtils_helper::link('delete', 'widgets/delete/'.$i->id);

		echo '<div class="sort-item" id="'.$i->id.'"><table class="my-0"><tr>
                <td>'.$i->area._TRAIT_.'<b>'.$i->description.'</b></td>
                <td class="w-28 text-right">'.$actions.'</td>
            </tr>
        </table></div>';

		$order[] = $i->id;
	}

    echo '</div></div>';
}
else
{
	echo '<p class="mt-4">'._NO_ITEMS.'</p>';
}