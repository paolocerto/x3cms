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
 * @package		X3CMS
 */

/**
 * Controller for Template items
 *
 * @package X3CMS
 */
class Templates_controller extends X3ui_controller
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
	 * Show template list by theme
	 */
	public function index(int $id_theme, string $theme_name) : void
	{
		// load dictionary
		$this->dict->get_wordarray(array('templates'));

		// get page
		$page = $this->get_page('templates/index');

        $view = new X4View_core('page');
        $view->breadcrumb = array($this->site->get_bredcrumb($page));
		$view->actions = AdminUtils_helper::link(
            'memo',
            'templates:index:'.$page->lang,
            $this->memo('templates:index:'.$page->lang, $_SESSION['xuid']),
            _MEMO
        );

		// content
		$view->content = new X4View_core('themes/template_list');
        $view->content->page = $page;
		$view->content->id_theme = $id_theme;
		$view->content->theme = $theme_name;

		$mod = $this->container->make(Template_model::class);
		$mod->set_user($_SESSION['xuid']);
		// installed templates
		$view->content->tpl_in = $mod->get_tpl_installed($id_theme);
		// installable templates
		$view->content->tpl_out = $mod->get_tpl_installable($id_theme, $theme_name);
		$view->render(true);
	}

	/**
	 * Change status
	 */
	public function set(string $what, int $id, int $value = 0) : void
	{
		$msg = AdminUtils_helper::chk_priv_level(1, 'templates', $id, $what);
		if (is_null($msg))
		{
			$mod = $this->container->make(Template_model::class);
			$result = $mod->update($id, array($what => $value));

			$this->dict->get_words();
			$msg = AdminUtils_helper::set_msg($result);

			if ($result[1])
            {
				$msg->update = array(
					'element' => 'page',
					'url' => $_SERVER['HTTP_REFERER']
				);
            }
		}
		$this->response($msg);
	}

	/**
	 * Install a new template
	 */
	public function install(int $id_theme, string $template_name) : void
	{
		$this->dict->get_wordarray(array('form', 'templates', 'sections'));

        $view = new X4View_core('modal');
        $view->title = _INSTALL_TEMPLATE;

		$view->content = new X4View_core('editor');

		// check the template name
		if (strstr(urldecode($template_name), ' ') != '')
        {
			$view->content->form = '<div class="bg-white text-gray-700 md:px-8 md:pb-8 px-8 pb-4" style="border:1px solid white">
                <h2>'._WARNING.'</h2><p>'._INVALID_TEMPLATE.BR.'<strong>&nbsp;'.urldecode($template_name).'&nbsp;</strong><br />&nbsp;</p>
                </div>';
        }
		else
		{
			$mod = $this->container->make(Theme_model::class);
            $theme = $mod->get_var($id_theme, 'themes', 'name');

			$form_fields = new X4Form_core('template/template_install');
            $form_fields->id_theme = $id_theme;
            $form_fields->template_name = $template_name;
            $form_fields->theme = $mod->get_by_id($id_theme);
            $form_fields->css = $this->get_css($theme);
            $fields = $form_fields->render();

			if (X4Route_core::$post)
			{
				$e = X4Validation_helper::form($fields, 'editor');
				if ($e)
				{
					$this->installing($_POST);
				}
				else
                {
					$this->notice($fields);
                }
				die;
			}

			$view->content->form = X4Form_helper::doform('editor', $_SERVER["REQUEST_URI"], $fields, array(_RESET, _SUBMIT, 'buttons'), 'post', '',
                '@click="submitForm(\'editor\')"');
		}
		$view->render(true);
	}

	/**
	 * Perform template install
	 */
	private function installing(array $_post) : void
	{
		$msg = AdminUtils_helper::chk_priv_level(1, '_template_install', 0, 'create');
		if (is_null($msg))
		{
			$post = array(
				'name' => $_post['name'],
				'css' => $_post['css'],
				'id_theme' => $_post['id_theme'],
				'description' => $_post['description'],
				'sections' => $_post['sections']
			);

			$mod = $this->container->make(Template_model::class);
			$result = $mod->insert($post);

			$msg = AdminUtils_helper::set_msg($result);

			if ($result[1])
			{
				$theme = $mod->get_var($post['id_theme'], 'themes', 'name');
				$msg->update = array(
					'element' => 'page',
					'url' => BASE_URL.'templates/index/'.$post['id_theme'].'/'.$theme
				);
			}
		}
		$this->response($msg);
	}

	/**
	 * Return an array of CSS files by theme
	 */
	private function get_css(string $theme) : array
	{
		$css = [];
		$files = glob($_SERVER['DOCUMENT_ROOT'].'/themes/'.$theme.'/css/*');
    	foreach ($files as $i)
		{
			$name = str_replace(array('screen.css', '.css'), '', basename($i));
			$css[] = array('v' => $name, 'o' => $name);
		}

		return X4Array_helper::array2obj($css, 'v', 'o');
	}

	/**
	 * Uninstall template form
	 */
	public function uninstall(int $id) : void
	{
		$this->dict->get_wordarray(array('form', 'templates'));

		$mod = $this->container->make(Template_model::class);
		$item = $mod->get_by_id($id, 'templates', 'id, name, id_theme');

		$fields = [];
		$fields[] = array(
			'label' => null,
			'type' => 'hidden',
			'value' => $id,
			'name' => 'id'
		);

		if (X4Route_core::$post)
		{
			$this->uninstalling($item);
			die;
		}

        $view = new X4View_core('modal');
        $view->title = _UNINSTALL_TEMPLATE;

		$view->content = new X4View_core('uninstall');
		$view->content->item = $item->name;

		$view->content->form = X4Form_helper::doform('uninstall', $_SERVER["REQUEST_URI"], $fields, array(null, _YES, 'buttons'), 'post', '',
            '@click="submitForm(\'uninstall\')"');
		$view->render(true);
	}

	/**
	 * Uninstalling template
	 */
	private function uninstalling(stdClass $item) : void
	{
		$msg = AdminUtils_helper::chk_priv_level(1, 'templates', $item->id, 'delete');

		if (is_null($msg))
		{
			$mod = $this->container->make(Template_model::class);
			$result = $mod->uninstall($item->id);

			if (is_array($result))
            {
				$msg = AdminUtils_helper::set_msg(false, '', $this->dict->get_word('_template_not_uninstalled'));
			}
			else
            {
				$msg = AdminUtils_helper::set_msg($result);

				if ($result)
				{
					AdminUtils_helper::delete_priv('templates', $item->id);

					$theme = $mod->get_var($item->id_theme, 'themes', 'name');
					$msg->update = array(
						'element' => 'page',
						'url' => BASE_URL.'templates/index/'.$_post['id_theme'].'/'.$theme
					);
				}
			}
		}
		$this->response($msg);
	}

	/**
	 * Edit template/css form
	 */
	public function edit(string $what, string $theme, int $id) : void
	{
		$this->dict->get_wordarray(array('form', 'template'));

		$mod = $this->container->make(Template_model::class);
		$item = $mod->get_by_id($id, 'templates', 'id_theme, name, css, xlock');

		// path to file
		$file = ($what == 'template')
            ? PATH.'themes/'.$theme.'/templates/'.$item->name.'.php'
            : $_SERVER['DOCUMENT_ROOT'].'/themes/'.$theme.'/css/'.$item->css.'.css';

		// build the form
		$form_fields = new X4Form_core('template/template_edit');
		$form_fields->id = $id;
		$form_fields->item = $item;
        $form_fields->code = htmlentities($this->replace(1, file_get_contents($file)));

		$fields = $form_fields->render();

		if (X4Route_core::$post)
		{
			$e = X4Validation_helper::form($fields, 'editor');
			if ($e)
			{
				$this->editing($_POST, $file);
			}
			else
			{
				$this->notice($fields);
			}
			die;
		}

        $view = new X4View_core('modal');
        $view->title = _EDIT.' '.$item->name;
        $view->wide = ' xl:w-2/3';

		$view->content = new X4View_core('editor');
        $submit = AdminUtils_helper::submit_btn(1, 'templates', $id, $item->xlock);
		$view->content->form = X4Form_helper::doform('editor', $_SERVER["REQUEST_URI"], $fields, array(_RESET, $submit, 'buttons'), 'post', '',
        '@click="submitForm(\'editor\')"');

		$view->render(true);
	}

	/**
	 * Clean/restore template file
	 */
	private function replace(int $in_out, string $str) : string
	{
		// final version of strings (as they appear into template)
		$final = array (
			'{x4wa_version}',
			'{execution_time}',
			'{memory_usage}',
			'{included_files}',
			'{queries}',
			'<script ',
			'</script>'
		);

		// temporary version of strings
		$tmp = array (
			'{x_x4wa_version}',
			'{x_execution_time}',
			'{x_memory_usage}',
			'{x_included_files}',
			'{x_queries}',
			'<!--script ',
			'</script-->'
		);

		return ($in_out)
			? str_replace($final, $tmp, $str)
			: str_replace($tmp, $final, $str);
	}

	/**
	 * Register edited file
	 */
	private function editing(array $_post, string $file) : void
	{
		$msg = AdminUtils_helper::chk_priv_level(1, 'templates', $_post['id'], 'edit');
		if (is_null($msg))
		{
			$fileperm = substr(sprintf('%o', fileperms($file)), -3);
			if ($fileperm != 777)
			{
				chmod($file, 0777);
			}

			$check = file_put_contents($file, $this->replace(0, stripslashes($_post['code'])));
			chmod($file, 0755);

			$msg = AdminUtils_helper::set_msg($result);

			if ($check)
			{
                $mod = $this->container->make(Theme_model::class);
				$theme = $mod->get_var($_post['id_theme'], 'themes', 'name');
				$msg->update = array(
					'element' => 'page',
					'url' => BASE_URL.'templates/index/'.$_post['id_theme'].'/'.$theme
				);
			}
		}
		$this->response($msg);
	}
}
