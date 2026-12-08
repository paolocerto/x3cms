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
 * Model for Page Items
 * The constructor set Area ID and Language code so each object lives within it
 *
 * @package X3CMS
 */
class Page_model extends X4Model_core
{
	/**
	 * Area ID
	 */
	private $id_area;

	/**
	 * Language code
	 */
	private $lang;

	/**
	 * URL of parent page
	 */
	protected $xfrom;

	/**
	 * Menu model
	 */
	protected $menu;

	/**
	 * Constructor
	 */
	public function __construct(int $id_area = 0, string $lang = '', int $id_page = 0, string $from = '')
	{
		// set default table
		parent::__construct('pages');

		if ($id_page)
		{
			// create object by Page ID
			$data = $this->db->query_row('SELECT p.id_area, p.lang, p.xfrom
				FROM pages p
				JOIN areas a ON a.id = p.id_area
				WHERE p.id = '.$id_page);

			// override parameters
			$id_area = $data->id_area;
			$lang = $data->lang;
			$from = $data->xfrom;
		}

		// initialize object
		$this->id_area = $id_area;
		$this->lang = $lang;
		$this->xfrom = $from;
		$this->menu = new Menu_model();
	}

    /**
     * get id_area
     */
    public function get_id_area() : int
    {
        return $this->id_area;
    }

    /**
     * get lang
     */
    public function get_lang() : string
    {
        return $this->lang;
    }

	/**
	 * Check if a page with the same URL already exists
	 */
	public function exists(string $url, int $id = 0) : int
	{
		// condition
		$where = ($id)
			? ' AND id <> '.$id
			: '';

		return (int) $this->db->query_var('SELECT COUNT(*)
			FROM pages
			WHERE
				id_area = '.$this->id_area.' AND
				lang = '.$this->db->escape($this->lang).' AND
				url = '.$this->db->escape($url).' '.$where);
	}

	/**
	 * Get Page by URL
	 */
	public function get_page(string $url) : mixed
	{
        return $this->db->query_row('SELECT p.*, a.name AS area
			FROM pages p
			JOIN areas a ON a.id = p.id_area
			WHERE
				p.id_area = '.$this->id_area.' AND
				p.lang = '.$this->db->escape($this->lang).' AND
				p.url = '.$this->db->escape($url));
	}

	/**
	 * Get Page by ID
	 */
	public function get_page_by_id(int $id) : stdClass|false
	{
		return $this->db->query_row('SELECT p.*, a.name AS area
			FROM pages p
			JOIN areas a ON a.id = p.id_area
			WHERE p.id = '.$id);
	}

	/**
	 * Get Parent URL by Page URL
	 */
	public function get_from(string $url): stdClass|false
	{
		return $this->db->query_row('SELECT p.xfrom, p.url, p.name, p.description, p.deep
			FROM pages p
			JOIN areas a ON a.id = p.id_area
			WHERE
				p.id_area = '.$this->id_area.' AND
				p.lang = '.$this->db->escape($this->lang).' AND
				p.url = '.$this->db->escape($url));
	}

	/**
	 * Get Pages by Parent URL and Deep
	 * The deep indicates the distance from the home page
	 * A sub page of the homepage has deep = 1
	 * A sub page of a subpage of the home has deep = 2 and so on
	 */
	public function get_pages(string $xfrom = '', int $deep = 0, string $diff = '' ) : array
	{
		// correction for special case
		// the home have url and xfrom = home
		if ($xfrom == 'home')
		{
			$from = 'AND (p.url = \'home\' OR p.xfrom = \'home\')';
		}
		elseif($deep)
		{
			$from = 'AND p.deep = '.($deep+1).' AND p.xfrom = '.$this->db->escape($xfrom);
		}
		else
		{
			$from = '';
		}

		// if isset diff exclude a page
		if (!empty($diff) && $diff != 'home')
		{
			$from .= ' AND p.url <> '.$this->db->escape($diff);
		}

		return $this->db->query('SELECT p.*, CONCAT(CASE WHEN p.id_menu > 0 THEN m.name ELSE \'|\' END, REPEAT(\'--\', p.deep), \'>&nbsp;\', p.title) AS deep_title,
                a.title AS area, CASE WHEN pr.id IS NULL THEN u.level ELSE pr.level END AS level
			FROM pages p
			JOIN areas a ON a.id = p.id_area
            LEFT JOIN menus m ON m.id = p.id_menu
			JOIN uprivs u ON u.id_area = a.id AND u.id_user = '.$this->uid.' AND u.privtype = '.$this->db->escape('pages').'
			LEFT JOIN privs pr ON pr.id_who = u.id_user AND pr.what = u.privtype AND pr.id_what = a.id
			WHERE
				p.id_area = '.$this->id_area.' AND
				p.lang = '.$this->db->escape($this->lang).'
				'.$from.'
			GROUP BY p.id, m.name, a.title, pr.id, u.level, pr.level
			ORDER BY p.ordinal ASC, p.url ASC');
	}

    /**
	 * Get subpages
	 */
	public function get_subpages(string $xfrom, int $id_menu) : array
	{
		return $this->db->query('SELECT (xpos+1) AS xpos, CONCAT(xpos, \' - \', name) AS name
			FROM pages
			WHERE
				id_area = '.$this->id_area.' AND
				lang = '.$this->db->escape($this->lang).' AND
				xfrom = '.$this->db->escape($xfrom).' AND
                url != \'home\' AND
                id_menu = '.$id_menu.'
            ORDER BY xpos ASC');
	}

	/**
	 * Update page data
	 * Updating the page must maintain the consistency of relations with the other pages
	 * After the update we have to refresh the sitemap.xml file
	 */
	public function update_page(stdClass $page, array $post) : array
	{
		// build the update query
		$update = '';
		foreach ($post as $k => $v)
		{
			$update .= ', '.addslashes($k).' = '.$this->db->escape($v);
		}
		$sql = [];
		$sql[] = 'UPDATE pages SET updated = NOW() '.$update.' WHERE id = '.$page->id;

		// if the Page URL is changed we need to update subpages data
		if (isset($post['url']) && $post['url'] != $page->url)
		{
			$sql[] = 'UPDATE pages SET xfrom = '.$this->db->escape($post['url']).'
				WHERE
					id_area = '.$page->id_area.' AND
					lang = '.$this->db->escape($page->lang).' AND
					xfrom = '.$this->db->escape($page->url);
		}

		// if the parent page is changed we need to update xpos and deep
        if (isset($post['xfrom']) && $post['xfrom'] != $page->xfrom)
		{
            // handle id_menu, xpos and deep
			if ($post['xfrom'] == 'home')
			{
				// simple case
                $deep = 1;
				$sql[] = 'UPDATE pages SET updated = NOW(), deep = 1 WHERE id = '.$page->id;
			}
			else
			{
				// get id_menu and deep of parent
				$deep = $this->get_deep($post['xfrom']) + 1;
				$sql[] = 'UPDATE pages SET updated = NOW(), deep = '.$deep.' WHERE id = '.$page->id;
			}

			// we need to update the page order in which it was the page now moved
			if ($page->xpos > 0)
			{
				// shift back xpos in old xfrom
				$sql[] = 'UPDATE pages
					SET updated = NOW(), xpos = (xpos - 1)
					WHERE
						id_area = '.$page->id_area.' AND
						lang = '.$this->db->escape($page->lang).' AND
						xfrom = '.$this->db->escape($page->xfrom).' AND
						id_menu = '.$page->id_menu.' AND
						deep = '.$page->deep.' AND
						xpos > '.$page->xpos;
			}

            // there are subpages?
            $deep_gap = $deep - $page->deep;
            if ($deep_gap != 0)
            {
                $deep_change = $deep_gap > 0
                    ? ', deep = (deep +'.$deep_gap.')'
                    : ', deep = (deep '.$deep_gap.')';

                $sql[] = 'UPDATE pages
					SET updated = NOW() '.$deep_change.'
					WHERE
						id_area = '.$page->id_area.' AND
						lang = '.$this->db->escape($page->lang).' AND
						xfrom = '.$this->db->escape($page->url);
            }

            // we need to update xpos of the pages where me moved
            // shift xpos in new xfrom
            $sql[] = 'UPDATE pages
            SET updated = NOW(), xpos = (xpos + 1)
            WHERE
                id_area = '.$page->id_area.' AND
                lang = '.$this->db->escape($page->lang).' AND
                xfrom = '.$this->db->escape($post['xfrom']).' AND
                id_menu = '.$post['id_menu'].' AND
                deep = '.$deep.' AND
                url != '.$this->db->escape($page->url).' AND
                xpos >= '.$post['xpos'];
		}
        elseif ($page->xpos != $post['xpos'])
        {
            // move between siblings
            // shift xpos for sibling after
            $set = ($post['xpos'] < $page->xpos)
                ? 'CASE WHEN (xpos >= '.$post['xpos'].' AND xpos < '.$page->xpos.') THEN xpos + 1 ELSE xpos END'
                : 'CASE WHEN (xpos > '.$page->xpos.' AND xpos < '.$post['xpos'].') THEN xpos - 1 ELSE xpos END';

            $sql[] = 'UPDATE pages
            SET updated = NOW(), xpos = '.$set.'
            WHERE
                id_area = '.$page->id_area.' AND
                lang = '.$this->db->escape($page->lang).' AND
                xfrom = '.$this->db->escape($post['xfrom']).' AND
                id_menu = '.$post['id_menu'].' AND
                deep = '.$page->deep.' AND
                url != '.$this->db->escape($page->url);
        }

		// perform the update
		$result = $this->db->multi_exec($sql);

		// refresh deep, xpos and ordinal
		$this->menu->ordinal($page->id_area, $page->lang, 'home', 'A');

		// update sitemap.xml
		$this->update_sitemap($page->id_area, $page->lang);

		return $result;
	}

	/**
	 * Insert a new page
	 * After the insertion we have to update the sitemap.xml file
	 */
	public function insert_page(array $post) : array
	{
		// get deep
		$array['deep'] = $this->get_deep($post['xfrom']) + 1;

		// insert new page
		$res = $this->insert($post);

		// create a default article
		if ($res[1])
		{
			$data = array(
				'id_area' => $this->id_area,
				'lang' => $this->lang,
				'bid' => md5(time().'-'.$this->uid),
				'id_page' => $res[0],
				'name' => $post['name'],
				'code_context' => 1,
				'content' => '<h1>'.$post['name'].'</h1>',
				'date_in' => time(),
				'id_editor' => $this->uid,
				'xon' => 1
			);

			// insert empty article
			$res_article = $this->insert($data, 'articles');

            if ($res_article[1])
            {
                AdminUtils_helper::set_priv($this->uid, $res_article[0], 'articles', $this->id_area);
            }
            // create sections
            $mod = new Section_model();
            $mod->initialize($this->id_area, $res[0]);
		}

		// refresh ordinal
		$this->menu->ordinal($this->id_area, $this->lang, 'home', 'A');

		// update sitemap.xml
		$this->update_sitemap($this->id_area, $this->lang);

		return $res;
	}

	/**
	 * Get deep of a page in the site tree by Parent URL
	 */
	private function get_deep(string $xfrom) : int
	{
		return (int) $this->db->query_var('SELECT deep FROM pages WHERE id_area = '.$this->id_area.' AND lang = '.$this->db->escape($this->lang).' AND url = '.$this->db->escape($xfrom));
	}

	/**
	 * Initialize a new area
	 * Insert default pages (home, msg, x3admin, search and logout if the area is private)
	 * Insert default articles for each page
	 */
	public function initialize_area(int $id_area, string $lang, array $array) : array
	{
		$sql = [];
		foreach ($array as $i)
		{
			// insert page
			$res = $this->insert($i[1]);

			// build query for related article
			if ($res[1])
			{
				$sql[] = "INSERT INTO articles (updated, bid, id_area, lang, code_context, name, id_page, id_editor, date_in, date_out, content, module, param, xlock, xon) VALUES
					(NOW(), '".md5(time().'-'.$this->uid.$res[0])."', $id_area, '$lang', 1, '".$i[0]."', ".$res[0].", ".$this->uid.", ".time().", 0, '', '', '', 0, 1)";
			}
		}

		// performs insertion of articles
		if (!empty($sql))
        {
            $res = $this->db->multi_exec($sql);
        }
		return $res;
	}

	/**
	 * Initialize contexts
	 * When we create a new area we must also create necessary default contexts
	 */
	public function initialize_context(int $id_area, string $lang) : void
	{
		$sql = [];
		$sql[] = 'INSERT INTO contexts (updated, id_area, lang, xkey, name, code, xlock, xon)
                    VALUES (NOW(), '.$id_area.', '.$this->db->escape($lang).', \'drafts\', \'drafts\', 0, 0, 1)';
		$sql[] = 'INSERT INTO contexts (updated, id_area, lang, xkey, name, code, xlock, xon)
                    VALUES (NOW(), '.$id_area.', '.$this->db->escape($lang).', \'pages\', \'pages\', 1, 0, 1)';
		$sql[] = 'INSERT INTO contexts (updated, id_area, lang, xkey, name, code, xlock, xon)
                    VALUES (NOW(), '.$id_area.', '.$this->db->escape($lang).', \'multi\', \'multipages\', 2, 0, 1)';
		$this->db->multi_exec($sql);
	}

	/**
	 * Delete a page
	 * After the deletion we have to update the sitemap.xml file
	 */
	public function delete_page(int $id) : array
	{
		// get page data
		$page = $this->get_page_by_id($id);

		$sql = [];
		// delete related articles
		$sql[] = 'DELETE FROM articles WHERE id_page = '.$id;

		// delete sections
		$sql[] = 'DELETE FROM sections WHERE id_page = '.$id;

        // delete the page
		$sql[] = 'DELETE FROM pages WHERE id = '.$id;

		// move up subpages
		$sql[] = 'UPDATE pages SET xfrom = '.$this->db->escape($page->xfrom).', deep = '.$page->deep.', xpos = 0
                     WHERE id_area = '.$page->id_area.' AND id_area = '.$this->db->escape($page->lang);

		$result = $this->db->multi_exec($sql);

		if ($result[1])
		{
			// refresh ordinals
			$this->menu->ordinal($page->id_area, $page->lang, 'home', 'A');

			// update sitemap.xml
			$this->update_sitemap($page->id_area, $page->lang);
		}
		return $result;
	}

	/**
	 * Get articles by Page ID
	 */
	public function get_content_by_id(int $id, int $rows = 0) : mixed
	{
		if ($rows)
		{
			// get many rows (advanced editing)
			return $this->db->query('SELECT a.*, CASE WHEN p.id IS NULL THEN u.level ELSE p.level END AS level
				FROM articles a
				JOIN uprivs u ON u.id_area = a.id_area
				LEFT JOIN privs p ON p.id_who = u.id_user AND p.what = u.privtype AND p.id_what = a.id
				WHERE
                    a.id_page = '.$id.' AND
                    u.id_user = '.$this->uid.' AND
                    u.privtype = '.$this->db->escape('articles').'
				GROUP BY a.id, p.id, u.level, p.level
				ORDER BY a.id DESC');
		}
		else
		{
			// get one row (simple editing)
			return $this->db->query_row('SELECT * FROM articles WHERE id_page = '.$id.' ORDER BY id DESC');
		}
	}

	/**
	 * Update sitemap.xml
	 */
	public function update_sitemap(int $id_area, string $lang) : int
	{
        // is a public area?
        $area = $this->get_by_id($id_area, 'areas', 'id_site, private');

        if ($area->private == 0)
        {
            $domain = $this->get_var($area->id_site, 'sites', 'domain');

            // get pages
            $pages = $this->db->query('SELECT p.url, p.lang, a.updated
                FROM pages p
                JOIN articles a ON a.id_page = p.id AND a.xon = 1
                WHERE p.id_area = '.$id_area.' AND p.lang = '.$this->db->escape($lang).' AND p.xon = 1 AND p.hidden = 0
                GROUP BY p.id
                ORDER BY p.lang ASC, p.ordinal ASC, a.updated DESC');

            // build xml
            $head = '<?xml version="1.0" encoding="utf-8"?>
<urlset xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
    xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"
    xsi:schemaLocation="http://www.sitemaps.org/schemas/sitemap/0.9 http://www.sitemaps.org/schemas/sitemap/0.9/sitemap.xsd"
    xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.NL;

            $body = '';
            if ($pages)
            {
                $domain_lang = (MULTILANGUAGE)
                    ? $domain.'/'.$lang
                    : $domain;

                foreach ($pages as $i)
                {
                    switch($i->url) {
                    case 'map':
                        $body .= '<url>
    <loc>'.$domain_lang.'/map</loc>
    <lastmod>'.str_replace(' ', 'T', date('Y-m-d H:i:s')).'+01:00</lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.8</priority>
</url>'.NL;
                        break;

                    case 'home':
                        $body .= '<url>
    <loc>'.$domain_lang.'</loc>
    <lastmod>'.str_replace(' ', 'T', $i->updated).'+01:00</lastmod>
    <changefreq>daily</changefreq>
    <priority>1.0</priority>
</url>'.NL;
                        break;

                    default:
                        $body .= '<url>
    <loc>'.$domain_lang.'/'.$i->url.'</loc><lastmod>'.str_replace(' ', 'T', $i->updated).'+01:00</lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.8</priority>
</url>'.NL;
                        break;
                    }
                }
            }
            $body .= '</urlset>';

            list($domain_prefix, $port) = explode(':', str_replace(['http://', 'https://', '.'], '', $domain));

            $domain_prefix = X4Utils_helper::slugify($domain_prefix);

            return X4Files_helper::write_file(PATH.'public/files/'.$domain_prefix.'_'.$lang.'_sitemap.xml', $head.$body);
        }
        return $area->private;
	}

	/**
	 * Get available templates
	 */
	public function get_templates() : array
	{
		return $this->db->query('SELECT t.*
			FROM templates t
			JOIN themes h ON h.id = t.id_theme
			JOIN areas a ON a.id_theme = h.id
			WHERE t.xon = 1 AND a.id = '.$this->id_area.'
			ORDER BY t.id ASC');
	}

	/**
	 * Get theme by area
	 */
	public function get_theme(int $id_area) : stdClass|false
	{
		return $this->db->query_row('SELECT t.name
			FROM themes t
			JOIN areas a ON a.id_theme = t.id
			WHERE t.xon = 1 AND a.id = '.$id_area);
	}

	/**
	 * Check for redirects
	 */
	public function check_redirect(string $url) : stdClass|false
	{
	    return $this->db->query_row('SELECT p.redirect_code, p.url
			FROM pages p
			WHERE p.xon = 1 AND p.redirect = '.$this->db->escape($url));
	}

	// FOR DUPLICATING

    /**
     * Sync contexts
     */
    private function sync_contexts(int $id_area, string $old_lang, string $new_lang) : void
    {
        $old = X4Array_helper::indicize($this->db->query('SELECT *
			FROM contexts
			WHERE id_area = '.$id_area.' AND lang = '.$this->db->escape($old_lang).'
			ORDER BY code ASC'), 'code');

		$new = X4Array_helper::indicize($this->db->query('SELECT *
			FROM contexts
			WHERE id_area = '.$id_area.' AND lang = '.$this->db->escape($new_lang).'
			ORDER BY code ASC'), 'code');

		// insert contexts
		foreach ($old as $k => $v)
		{
		    if (!in_array($k, $new))
		    {
		        // create the new context
		        $post = (array) $v;
		        unset($post['id'], $post['updated']);
		        $post['lang'] = $new_lang;
		        $this->insert($post, 'contexts');
            }
		}
    }

    /**
     * Sync sections
     */
    private function sync_sections(int $id_area, int $sections, int $id_page, string $old_lang, string $new_lang, array &$modules) : array
    {
        $res = [0, 0];
        foreach ($sections as $i)
        {
            $articles = json_decode($i->articles);
            $bids = [];

            if (!empty($articles))
            {
                foreach ($articles as $ii)
                {
                    if (!empty($ii))
                    {
                        // get the article
                        $art = $this->db->query_row('SELECT *
                            FROM articles
                            WHERE
                                id_area = '.$id_area.' AND
                                lang = '.$this->db->escape($old_lang).' AND
                                bid = '.$this->db->escape($ii).' AND
                                xon = 1
                            ORDER BY id DESC');

                        if ($art)
                        {
                            $bid = md5($art->id.time().'-'.$this->uid);

                            // insert the article
                            $post = (array) $art;

                            unset($post['id'], $post['updated']);

                            $post['bid'] = $bid;
                            $post['lang'] = $new_lang;
                            $post['id_page'] = $id_page;
                            $post['id_editor'] = $this->uid;

                            $res = $this->insert($post, 'articles');

                            if ($res[1])
                            {
                                // memo for bid
                                $bids[] = $bid;

                                // modules
                                if (!empty($i->module) && !in_array($i->module, $modules))
                                {
                                    $modules[] = $i->module;
                                }
                            }
                        }
                    }
                }
            }

            // create section
            $post = array(
                'id_area' => $id_area,
                'id_page' => $id_page,
                'progressive' => $i->progressive,
                'settings' => $i->settings,
                'articles' => json_encode($bids),
                'xon' => 1
            );

            $res = $this->insert($post, 'sections');
        }
        return $res;
    }

	/**
	 * Duplicate area for another language
     * return array(array_of_installed_modules, res)
	 */
	public function duplicate_area_lang(int $id_area, string $old_lang, string $new_lang) : array
	{
	    // sync contexts
        $this->sync_contexts($id_area, $old_lang, $new_lang);

		// sync pages

		// get pages in the old
		$old = X4Array_helper::indicize($this->db->query('SELECT *
			FROM pages
			WHERE id_area = '.$id_area.' AND lang = '.$this->db->escape($old_lang).'
			ORDER BY ordinal ASC'), 'url');

		// get pages already in new to avoid duplicates
		$new = X4Array_helper::indicize($this->db->query('SELECT *
			FROM pages
			WHERE id_area = '.$id_area.' AND lang = '.$this->db->escape($new_lang).'
			ORDER BY ordinal ASC'), 'url');

		// memo for modules
		$modules = [];
		$res = [0, 0];

		// insert pages
		foreach ($old as $k => $v)
		{
		    $old_id_page = $v->id;
		    $id_page = 0;

		    if (!in_array($k, $new))
		    {
		        // create the new page
		        $post = (array) $v;
		        unset($post['id'], $post['updated']);
		        $post['lang'] = $new_lang;
		        $res = $this->insert($post, 'pages');

                if ($res[1])
                {
                    $id_page = $res[0];
                }
            }
		    else
		    {
		        // check for contents
		        $id_page = $new[$k]->id;
		    }

		    if ($id_page)
		    {
                // get sections
                $sections = $this->db->query('SELECT *
                    FROM sections
                    WHERE id_area = '.$id_area.' AND id_page = '.intval($old_id_page).'
                    ORDER BY progressive ASC');

                if (!empty($sections))
                {
                    // sync sections
                    $res = $this->sync_sections($id_area, $sections, $id_page, $old_lang, $new_lang, $modules);
                }
            }
		}
		return array($modules, $res);
	}
}

/**
 * Empty Page object
 * Necessary for the creation form of new page
 *
 * @package X3CMS
 */
class Page_obj
{
	// object vars
	public $id_area;
	public $lang;
	public $url;
	public $name;
	public $description;
    public $icon = '';
    public $xclass = '';
	public $xfrom = '';
	public $id_menu = 0;
	public $deep = 0;
	public $area = '';
    public $xkeys = '';

	public $robot = '';
	public $redirect_code = 0;
	public $redirect = '';
    public $xlock = 0;

	/**
	 * Constructor
	 */
	public function __construct(int $id_area, string $lang)
	{
		$this->id_area = $id_area;
		$this->lang = $lang;
	}
}
