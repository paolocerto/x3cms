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
 * Controller for User profile
 *
 * @package X3CMS
 */
class Profile_controller extends X3ui_controller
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

	/**
	 * Edit User profile
	 */
	public function _default() : void
	{
		$this->dict->get_wordarray(array('form', 'login', 'users', 'profile', 'password'));

		$mod = $this->container->make(Language_model::class);

        $form_fields = new X4Form_core('user/profile');
        $form_fields->user = $mod->get_by_id($_SESSION['xuid'], 'users', 'id, lang, username, mail, phone, description');
        $form_fields->languages = $mod->get_alanguages(1);
        $fields = $form_fields->render();

		if (X4Route_core::$post)
		{
			$e = X4Validation_helper::form($fields, 'profile');
			if ($e)
			{
				$this->profiling($_POST);
			}
			else
			{
				$this->notice($fields);
			}
			die;
		}

		$page = $this->get_page('profile');

		$view = new X4View_core('page');
        $view->breadcrumb = array($this->site->get_bredcrumb($page));
		$view->actions = AdminUtils_helper::link(
            'memo',
            'profile:'.$page->lang,
            $this->memo('profile:'.$page->lang, $_SESSION['xuid']),
            _MEMO
        );
		$view->content = new X4View_core('editor');

		// form builder
		$view->content->super_title = $page->icon.' '._EDIT_PROFILE;
		$view->content->form = X4Form_helper::doform('profile', $_SERVER["REQUEST_URI"], $fields, array(_RESET, _SUBMIT, 'buttons'), 'post', '',
            '@click="submitForm(\'profile\')"');

		$view->render(true);
	}

	/**
	 * Register User profile
	 */
	private function profiling(array $_post) : void
	{
		$msg = null;
		// ther'is no permission check because each user can only change his profile

        // not for demouser
        if ($_SESSION['username'] == 'demouser')
        {
            $msg = AdminUtils_helper::set_msg(false, '', $this->dict->get_word('_USER_CANNOT_BE_MODIFIED', 'msg'));
            $this->response($msg);
            die;
        }

		$post = array(
			'lang' => $_post['lang'],
			'username' => $_post['username'],
			'description' => strip_tags($_post['description']),
			'mail' => $_post['mail'],
			'phone' => $_post['phone']
		);

		// check for password update
		if (!empty($_post['password']))
        {
			$post['password'] = X4Utils_helper::hashing($_post['password']);
        }
		$user = $this->container->make(User_model::class);

		// check if username or email address are already used by another user
		$check = (boolean) $user->exists($post['username'], $post['mail'], $_SESSION['xuid']);
		if ($check)
        {
			$msg = AdminUtils_helper::set_msg($false, '', $this->dict->get_word('_USER_ALREADY_EXISTS', 'msg'));
        }
		else
		{
			// update profile
			$result = $user->update($_SESSION['xuid'], $post);

			// if user changes his password then send a reminder
			if ($result[1] && !empty($_post['password']))
			{
				// build subject and message
				$s = array('DOMAIN', 'USERNAME', 'PASSWORD');
				$r = array($this->site->data->domain, $_post['username'], $_post['password']);
				$subject = str_replace($s, $r, _SUBJECT_PROFILE);
				$msg = str_replace($s, $r, _MSG_PROFILE);

                $recipients = ['to' => []];
		        $recipients['to'][] = ['mail' => $_post['mail'], 'name' => $_post['username']];
				// send
				X4Mailer_helper::mailto(MAIL, false, $subject, $msg, $recipients);
			}

			$this->dict->get_words();
			$msg = AdminUtils_helper::set_msg($result);

			if ($result[1])
            {
				$msg->update = array(
					'element' => 'page',
					'url' => BASE_URL.'profile'
				);
            }
		}
		$this->response($msg);
	}
}
