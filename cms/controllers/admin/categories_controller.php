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
 * Controller for Categories
 *
 * @package X3CMS
 */
class Categories_controller extends X3ui_controller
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
	 * Show categories
	 */
	public function _default() : void
	{
		$this->index(2, X4Route_core::$lang);
	}

	/**
	 * Show categories
	 */
	public function index(int $id_area, string $lang, string $tag = '') : void
	{
		// load dictionary
		$this->dict->get_wordarray(array('categories', 'articles'));

		$area = $this->container->make(Area_model::class);
		list($id_area, $areas) = $area->set_user($_SESSION['xuid'])->get_my_areas($this->site->data->id, $id_area);

		$lang = (empty($lang))
			? X4Route_core::$lang
			: $lang;

		// get page
		$page = $this->get_page('categories');

        $view = new X4View_core('page');
        $view->breadcrumb = array($this->site->get_bredcrumb($page));
		$view->actions = AdminUtils_helper::link(
                'memo',
                'categories:'.$lang,
                $this->memo('categories:'.$page->lang, $_SESSION['xuid']),
                _MEMO
            ).$this->actions($id_area, $lang, $tag);

		$mod = $this->container->make(Category_model::class);
		$mod->set_user($_SESSION['xuid']);
		$tags = $mod->get_tags($id_area, $lang);

        // switchers
        $view->id_area = $id_area;
        $view->lang = $lang;
        $view->areas = $areas;
        $view->url = 'categories/index/XAREAX/XLANGX';

        // contents
		$view->content = new X4View_core('categories/category_list');
        $view->content->page = $page;
		$view->content->items = $mod->get_categories($id_area, $lang, $tag);

		// tag switcher
		$view->content->tag = $tag;
		$view->content->tags = $tags;

		$view->content->id_area = $id_area;
		$view->content->lang = $lang;
		$view->render(true);
	}

	/**
	 * Categories actions
	 */
	private function actions(int $id_area, string $lang, string $tag = '') : string
	{
		return '<a class="link" @click="popup(\''.BASE_URL.'categories/edit/'.$id_area.'/'.$lang.'/'.$tag.'\')" title="'._NEW_CATEGORY.'">
            <i class="fa-solid fa-lg fa-circle-plus"></i>
        </a>';
	}

	/**
	 * Change status
	 */
	public function set(string $what, int $id_area, int $id, int $value = 0) : void
	{
		$msg = AdminUtils_helper::chk_priv_level($id_area, 'categories', $id, $what);
		if (is_null($msg))
		{
			$mod = $this->container->make(Category_model::class);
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
	 * New / Edit category form
	 */
	public function edit(int $id_area, string $lang, string $tag = '', int $id = 0) : void
	{
		$this->dict->get_wordarray(array('form', 'categories'));

		$mod = $this->container->make(Category_model::class);
		$item = ($id)
			? $mod->get_by_id($id)
			: new Category_obj($id_area, $lang, $tag);


        $form_fields = new X4Form_core('category/category_edit');
		$form_fields->item = $item;

        $mod = $this->container->make(Area_model::class);
        $form_fields->areas = $mod->set_user($_SESSION['xuid'])->get_areas();

        $mod = $this->container->make(Language_model::class);
        $form_fields->languages = $mod->set_user($_SESSION['xuid'])->get_languages();

		$fields = $form_fields->render();

		if (X4Route_core::$post)
		{
			$e = X4Validation_helper::form($fields, 'editor');
			if ($e)
			{
				$this->editing($id, $_POST);
			}
			else
			{
				$this->notice($fields);
			}
			die;
		}
        $view = new X4View_core('modal');
        $view->title = ($id)
			? _EDIT_CATEGORY
			: _ADD_CATEGORY;

		$view->content = new X4View_core('editor');

        $submit = AdminUtils_helper::submit_btn($id_area, 'categories', $id, $item->xlock);
		$view->content->form = X4Form_helper::doform('editor', $_SERVER["REQUEST_URI"], $fields, array(_RESET, $submit, 'buttons'), 'post', '',
            '@click="submitForm(\'editor\')"');

		$view->render(true);
	}

	/**
	 * Register Edit / New Category form
	 */
	private function editing(int $id, array $_post) : void
	{
		$msg = ($id)
			? AdminUtils_helper::chk_priv_level($_post['id_area'], 'categories', $_post['id'], 'edit')
			: AdminUtils_helper::chk_priv_level($_post['id_area'], '_category_creation', 0, 'create');

		if (is_null($msg))
		{
			$post = array(
				'id_area' => $_post['id_area'],
				'lang' => $_post['lang'],
				'title' => $_post['title'],
				'name' => X4Utils_helper::slugify($_post['title']),
				'tag' => X4Utils_helper::slugify($_post['tag'])
			);

			$mod = $this->container->make(Category_model::class);

			$check = $mod->exists($post, $id);
			if ($check)
            {
				$msg = AdminUtils_helper::set_msg(false, '', $this->dict->get_word('_CATEGORY_ALREADY_EXISTS', 'msg'));
            }
			else
			{
				$result = ($id)
					? $mod->update($_post['id'], $post)
                    : $mod->insert($post);

				$msg = AdminUtils_helper::set_msg($result);

				if ($result[1])
				{
                    if (!$id)
                    {
                        AdminUtils_helper::set_priv($_SESSION['xuid'], $result[0], 'categories', $post['id_area']);
                    }

					$msg->update = array(
						'element' => 'page',
						'url' => BASE_URL.'categories/index/'.$post['id_area'].'/'.$post['lang'].'/'.$post['tag']
					);
				}
			}
		}
		$this->response($msg);
	}

	/**
	 * Delete category form
	 */
	public function delete(int $id) : void
	{
		$this->dict->get_wordarray(array('form', 'categories'));

		$mod = $this->container->make(Category_model::class);
		$item = $mod->get_by_id($id, 'categories', 'id, id_area, lang, tag, title');

		$fields = [];
		$fields[] = array(
			'label' => null,
			'type' => 'hidden',
			'value' => $id,
			'name' => 'id'
		);

		if (X4Route_core::$post)
		{
			$this->deleting($item);
			die;
		}
        $view = new X4View_core('modal');
        $view->title = _DELETE_CATEGORY;

		$view->content = new X4View_core('delete');
		$view->content->item = $item->title;

		$view->content->form = X4Form_helper::doform('delete', $_SERVER["REQUEST_URI"], $fields, array(null, _YES, 'buttons'), 'post', '',
            '@click="submitForm(\'delete\')"');

		$view->render(true);
	}

	/**
	 * Delete category
	 */
	private function deleting(stdClass $item) : void
	{
		$msg = AdminUtils_helper::chk_priv_level($item->id_area, 'categories', $item->id, 'delete');

		if (is_null($msg))
		{
			$mod = $this->container->make(Category_model::class);
			$result = $mod->delete($item->id);

			$msg = AdminUtils_helper::set_msg($result);

			if ($result[1])
            {
				AdminUtils_helper::delete_priv('categories', $item->id);

				$msg->update = array(
					'element' => 'page',
					'url' => BASE_URL.'categories/index/'.$item->id_area.'/'.$item->lang.'/'.$item->tag
				);
			}
		}
		$this->response($msg);
	}
}
