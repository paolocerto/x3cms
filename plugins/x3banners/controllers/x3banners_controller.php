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
 * x3banners controller
 * This controller only works on the admin side
 *
 * @package		X3CMS
 */
class X3banners_controller extends X3ui_controller implements X3plugin_controller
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
	 * Default method
	 * This method is required
	 */
	public function mod(int $id_area = 2, string $lang = '', int $pp = 0) : void
	{
		$this->dict->get_wordarray(array('x3banners'));

		$lang = (empty($lang))
			? X4Route_core::$lang
			: $lang;

        $qs = X4Route_core::get_query_string();
        $qs['xstr'] = $qs['xstr'] ?? '';
        $qs['xid_page'] = $qs['xid_page'] ?? 0;

		$page = $this->get_page('x3banners/mod');

        $view = new X4View_core('page');
        $view->breadcrumb = array($this->site->get_bredcrumb($page), array('modules' => 'index/'.$id_area));
		$view->actions = AdminUtils_helper::link(
            'memo',
            'x3banners:mod:'.$page->lang,
            $this->memo('x3banners:mod:'.$page->lang, $_SESSION['xuid']),
            _MEMO
        ).$this->actions($id_area, $lang);

        // switchers
        $view->id_area = $id_area;
        $view->lang = $lang;
        $mod = $this->container->make(Area_model::class);
		$view->areas = $mod->set_user($_SESSION['xuid'])->get_areas();
        $view->url = 'x3banners/mod/XAREAX/XLANGX';

		$view->content = new X4View_core('admin/x3banners_list', 'x3banners');
        $view->content->page = $page;
		$view->content->pp = $pp;
        $view->content->qs = $qs;

		$mod = $this->container->makeWithDb(X3banners_model::class, $this->site->data->db);

		$view->content->items = X4Pagination_helper::paginate($mod->get_items($id_area, $lang, $qs), $pp);
        $view->content->pages = $mod->get_pages($id_area, $lang);

		$view->content->lang = $lang;
		$view->content->id_area = $id_area;

		$view->render(true);
	}

	/**
	 * x3banners actions
	 */
	public function actions(int $id_area, string $lang) : string
	{
		return '<a class="link" @click="popup(\''.BASE_URL.'x3banners/edit/'.$id_area.'/'.$lang.'\')" title="'._X3BANNERS_ADD.'">
                <i class="fa-solid fa-lg fa-circle-plus"></i>
            </a>';
	}

	/**
	 * Change status
	 */
	public function set(string $what, int $id_area, int $id, int $value = 0) : void
	{
        $msg = AdminUtils_helper::chk_priv_level($id_area, 'x3_banners', $id, $what);
		if (is_null($msg))
		{
			$mod = $this->container->makeWithDb(X3banners_model::class, $this->site->data->db);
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
	 * Edit item
	 */
	public function edit(int $id_area, string $lang, int $id = 0) : void
	{
		$this->dict->get_wordarray(array('form', 'x3banners'));

		$mod = $this->container->makeWithDb(X3banners_model::class, $this->site->data->db);
		$item = ($id)
			? $mod->get_by_id($id)
			: new Obj_x3banners($id_area, $lang);

        $form_fields = new X4Form_core('x3banners_edit', 'x3banners');
        $form_fields->id = $id;
        $form_fields->item = $item;
        $form_fields->pages = $mod->get_pages($id_area, $lang);
        $fields = $form_fields->render();

		if (X4Route_core::$post)
		{
			$e = X4Validation_helper::form($fields, 'editor');
			if ($e)
			{
				$this->editing($_POST);
			}
			else
			{
				$this->notice($fields);
			}
			die;
		}
        $view = new X4View_core('modal');
        $view->wide = 'md:w-2/3 lg:w-2/3';
        $view->title = ($id)
			? _X3BANNERS_EDIT
			: _X3BANNERS_ADD;

        $view->content = new X4View_core('editor');
        $submit = AdminUtils_helper::submit_btn($item->id_area, 'x3_banners', $id, $item->xlock);
		$view->content->form = X4Form_helper::doform('editor', $_SERVER["REQUEST_URI"], $fields, array(_RESET, $submit, 'buttons'), 'post', '',
            '@click="submitForm(\'editor\')"');

		$view->render(true);
	}

	/**
	 * Register Edit / New item
	 */
	private function editing(array $_post) : void
	{
		$msg = ($_post['id'])
			? AdminUtils_helper::chk_priv_level($_post['id_area'], 'x3_banners', $_post['id'], 'edit')
			: AdminUtils_helper::chk_priv_level($_post['id_area'], '_x3banners_creation', 0, 'create');
		if (is_null($msg))
		{
			// handle _post
			$post = array(
				'id_area' => $_post['id_area'],
				'lang' => $_post['lang'],
				'title' => $_post['title'],
                'name' => X4Utils_helper::slugify($_post['title']),
				'description' => $_post['description'],
                'id_page' => $_post['id_page'],
                'start_date' => $_post['start_date'].':00',
                'end_date' => $_post['end_date'].':00',
                'bg_color1' => $_post['bg_color1'],
                'gradient' => intval(isset($_post['gradient'])),
                'fg_color' => $_post['fg_color'],
                'link_color' => $_post['link_color'],
                'auto_hide' => $_post['auto_hide'],
			);

            $post['bg_color2'] = ($post['gradient'])
                ? $_post['bg_color2']
                : $_post['bg_color1'];

            $mod = $this->container->makeWithDb(X3banners_model::class, $this->site->data->db);
            if ($_post['id'])
            {
                $result = $mod->update($_post['id'], $post);
            }
            else
            {
                $post['xlock'] = 0;
                $post['xon'] = 0;
                $result = $mod->insert($post);
            }

            $msg = AdminUtils_helper::set_msg($result);

            if ($result[1])
            {
                if (!$_post['id'])
                {
                    AdminUtils_helper::set_priv($_SESSION['xuid'], $result[0], 'x3_banners', $post['id_area']);
                }

                $msg->update = array(
                    'element' => 'page',
                    'url' => $_SERVER['HTTP_REFERER']
                );
            }
		}
		$this->response($msg);
	}

	/**
	 * Delete item
	 */
	public function delete(int $id) : void
	{
		$this->dict->get_wordarray(array('form', 'x3banners'));

		$mod = $this->container->makeWithDb(X3banners_model::class, $this->site->data->db);
		$item = $mod->get_by_id($id, 'x3_banners', 'id, id_area, title');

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
        $view->title = _X3BANNERS_DELETE;

		$view->content = new X4View_core('delete');
		$view->content->item = $item->title;
		$view->content->form = X4Form_helper::doform('delete', $_SERVER["REQUEST_URI"], $fields, array(null, _YES, 'buttons'), 'post', '',
            '@click="submitForm(\'delete\')"');
		$view->render(true);
	}

	/**
	 * Deleting item
	 */
	private function deleting(stdClass $item) : void
	{
		$msg = AdminUtils_helper::chk_priv_level($item->id_area, 'x3_banners', $item->id, 'delete');
		if (is_null($msg))
		{
			$mod = $this->container->makeWithDb(X3banners_model::class, $this->site->data->db);
			$result = $mod->delete($item->id, 'x3_banners');

			$msg = AdminUtils_helper::set_msg($result);

			if ($result[1])
			{
				AdminUtils_helper::delete_priv('x3_banners', $item->id);

				$msg->update = array(
					'element' => 'page',
					'url' => $_SERVER['HTTP_REFERER']
				);
			}
		}
		$this->response($msg);
	}
}
