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

// site edit form

// build the form
$fields = [];

$fields[] = array(
    'label' => null,
    'type' => 'hidden',
    'value' => $id,
    'name' => 'id'
);

$fields[] = array(
    'label' => null,
    'type' => 'html',
    'value' => '<div class="bg-white text-gray-700 md:px-8 md:pb-8 px-4 pb-4" style="border:1px solid white">'
);

$fields[] = array(
    'label' => null,
    'type' => 'html',
    'value' => '<div class="grid grid-cols-1 md:grid-cols-2 gap-x-4"><div>'
);

$fields[] = array(
    'label' => _VERSION,
    'type' => 'text',
    'value' => $site->version,
    'name' => 'version',
    'extra' => 'class="w-full" disabled="disabled"'
);

$fields[] = array(
    'label' => null,
    'type' => 'html',
    'value' => '</div><div>'
);

$fields[] = array(
    'label' => _KEYCODE,
    'type' => 'text',
    'value' => $site->xcode,
    'name' => 'xcode',
    'extra' => 'class="w-full"'
);

$fields[] = array(
    'label' => null,
    'type' => 'html',
    'value' => '</div><div>'
);

$fields[] = array(
    'label' => _DOMAIN,
    'type' => 'text',
    'value' => $site->domain,
    'name' => 'domain',
    'rule' => 'required|url',
    'extra' => 'class="w-full"'
);

$fields[] = array(
    'label' => null,
    'type' => 'html',
    'value' => '</div><div>'
);

$fields[] = array(
    'label' => _DATABASE,
    'type' => 'text',
    'value' => $site->xdatabase,
    'name' => 'xdatabase',
    'rule' => 'required',
    'extra' => 'class="w-full"',
    'suggestion' => _DATABASE_MSG
);

$fields[] = array(
    'label' => null,
    'type' => 'html',
    'value' => '</div><div>'
);


$fields[] = array(
    'label' => _SITE_TITLE,
    'type' => 'text',
    'value' => $site->title,
    'name' => 'title',
    'rule' => 'required',
    'extra' => 'class="w-full"'
);

$fields[] = array(
    'label' => null,
    'type' => 'html',
    'value' => '</div><div>'
);


$fields[] = array(
    'label' => _MAIL_FROM,
    'type' => 'text',
    'value' => $site->email,
    'name' => 'email',
    'rule' => 'required|mail',
    'extra' => 'class="w-full"'
);
$fields[] = array(
    'label' => null,
    'type' => 'html',
    'value' => '</div><div>'
);

$fields[] = array(
    'label' => _MAIL_REPLY,
    'type' => 'text',
    'value' => $site->replyto,
    'name' => 'replyto',
    'rule' => 'required|mail',
    'extra' => 'class="w-full"'
);

$fields[] = array(
    'label' => null,
    'type' => 'html',
    'value' => '</div></div></div>'
);
