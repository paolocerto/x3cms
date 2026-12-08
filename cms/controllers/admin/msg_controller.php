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

/**
 * Controller for Msg
 *
 * @package X3CMS
 */
class Msg_controller extends X4Cms_controller
{
	/**
	 * Constructor
	 * check if user is logged
	 */
	public function __construct(X4Container_core $container)
	{
		parent::__construct($container);
		X4Utils_helper::logged();
	}

    public function _default(): void
    {
        $this->empty_msg();
    }

	/**
	 * Empty message can be called when happens an unknnown error
	 */
	public function empty_msg(string $what = 'msg', string $xkey = '') : void
	{
		// check the key
		$xkey = (empty($xkey))
			? '_UNKNOW_ERROR'
			: $xkey;

		// set the session message
		$_SESSION['msg'] = $this->dict->get_word($xkey, $what);

		$view = new X4View_core('empty');
		$view->render(true);
	}

	/**
	 * Display system messages
	 */
	public function message(string $what = '') : void
	{
		// load global dictionary
		$this->dict->get_words();

		// get page
		$page = $this->get_page('msg');
		$view = new X4View_core(X4Theme_helper::set_tpl($page->tpl));
		$view->page = $page;

		// get menus
		$view->menus = $this->site->get_menus();
		$view->navbar = array($this->site->get_bredcrumb($page));

		// content
		$view->args = X4Route_core::$args;
		$view->content = new X4View_core('msg');
		$view->content->title = _WARNING;

		// load the message
		$view->content->msg = $this->dict->get_word($what, 'msg');
		$view->render(true);
	}

	/**
	 * Override __call to avoid circular calls
	 */
	public function __call(string $method, array $arguments = []) : void
	{
		$this->empty_msg();
	}
}
