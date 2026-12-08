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
 * @package		X4WEBAPP
 */

/**
 * Model for Site
 *
 * @package X3CMS
 */
class X4Site_model extends X4Model_core
{
	/**
	 * @var object	Site object
	 */
	public $data;

	/**
	 * @var object	Area object
	 */
	public $area;

	/**
	 * @var string	Language code
	 */
	public $lang;

	/**
	 * @var int	Time
	 */
	public $now;

	/**
	 * Initialize site model
	 */
	public function __construct()
	{
		parent::__construct('sites');

        // get area
		$this->area = $this->get_area(X4Route_core::$lang);

        $this->lang = $this->area->lang;

		// set language
		X4Route_core::set_lang($this->area->lang);

		// get site
		$this->data = X4Route_core::$area != 'x3cli'
                   ? $this->get_site_data($this->area->id)
                   : $this->get_site_data(1, false);

		if (!is_object($this->area) || !is_object($this->data))
		{
            header('Location: '.ROOT.'public/msg/message/_page_not_found');
			die;
		}

		// set now
		$this->now = time();

		// Load site parameters
		$this->to_define($this->data->id);
	}

	/**
	 * Get area related object
	 */
	private function get_area(string $lang = '') : stdClass
	{
        // check APC
		$c = (APC)
            ? apcu_fetch(SITE.'sitearea'.X4Route_core::$area.'-'.$lang)
            : false;

		if ($c === false)
		{
            // we get the area even if not enabled     // .' AND a.xon = 1'
            $sql = 'SELECT t.name AS theme, a.id, a.id_theme, a.folder, a.private, a.xon,
                l.title, CASE WHEN l2.id IS NULL THEN l.code ELSE l2.code END AS lang
                FROM themes t
                JOIN areas a ON a.id_theme = t.id
                JOIN alang l ON l.id_area = a.id AND l.xdefault = 1
                LEFT JOIN alang l2 ON l2.id_area = a.id AND l2.code = '.$this->db->escape($lang).'
                WHERE a.name = '.$this->db->escape(X4Route_core::$area);

            $c = $this->db->query_row($sql);
            if (APC)
            {
                apcu_store(SITE.'sitearea'.X4Route_core::$area.'-'.$lang, $c);
            }
        }
        return $c;
	}

	/**
	 * Get site related object
	 */
	public function get_site_data(int $id_area, bool $domain = true) : mixed
	{
		// check APC
		$c = (APC)
			? apcu_fetch(SITE.'sitedata'.$id_area)
			: false;

		if ($c === false)
		{
            // X3 cli doesn't have domain
            $where = $domain
                ? ' s.domain LIKE '.$this->db->escape('%'._DOMAIN_.'%').' AND '
                : '';

            $select = $join = '';
            // to get default area for plugins
            if ($id_area > 1)
            {
                $select = ', a.id AS default_area';
                $join = 'JOIN areas a ON a.id_site = s.id AND a.xdefault = 1';
            }

            $sql = 'SELECT s.*, s.xdatabase AS db, l.title AS lang, l.description, l.keywords, l.rtl '.$select.'
				FROM sites s
				JOIN alang l ON l.code = '.$this->db->escape($this->area->lang).'
                '.$join.'
				WHERE '.$where.' l.id_area = '.$id_area;

			$c = $this->db->query_row($sql);

			if (APC)
			{
				apcu_store(SITE.'sitedata'.$id_area, $c);
			}
		}
        if (!is_object($c))
        {
            $this->logger(1, 1, 'debug site data', $_SERVER['REQUEST_URI'].' id_area: '.$id_area.' - '.json_encode($c).' - '.X4Utils_helper::get_ip(), $sql);
        }
		return $c;
	}

	/**
	 * Define site parameters
	 */
	private function to_define(int $id_site) : void
	{
        $items = $this->get_param($id_site);
		foreach ($items as $i)
		{
			if (!defined($i->xkey))
            {
                define($i->xkey, $i->xvalue);
            }
		}
	}

	/**
	 * Get site related settings
	 */
	private function get_param(int $id_site) : array
	{
		// check APC
		$c = (APC)
			? apcu_fetch(SITE.'param'.$id_site)
			: false;

		if ($c === false)
		{
            $c = $this->db->query('SELECT UPPER(name) AS xkey, xvalue
                FROM param
                WHERE id_area = '.$id_site.' AND xrif = \'site\'');

			if (APC)
			{
				apcu_store(SITE.'param'.$id_site, $c);
			}
		}
		return $c;
	}

	// CONTENTS

	/**
	 * Get page object
	 */
	public function get_page(string $url = 'home') : mixed
	{
		// check APC — page rows change only when an editor saves, so safe to cache
		$c = (APC)
			? apcu_fetch(SITE.'page'.$this->area->id.$this->area->lang.$url)
			: false;

		if ($c === false)
		{
			$c = $this->db->query_row('SELECT p.*, a.name AS area, a.private
				FROM pages p
				JOIN areas a ON a.id = p.id_area
				WHERE a.id = '.intval($this->area->id).' AND
					p.lang = '.$this->db->escape($this->area->lang).' AND
					p.url = '.$this->db->escape($url).' AND
					p.xon = 1');

			if (APC)
			{
				apcu_store(SITE.'page'.$this->area->id.$this->area->lang.$url, $c);
			}
		}
		return $c;
	}

	/**
	 * Get sections
	 */
	public function get_sections(int $id_page) : array
	{
		// check APC
		$sections = (APC)
			? apcu_fetch(SITE.'sections'.$id_page)
			: false;

		if ($sections === false)
		{
            $sections = [];
			if (ADVANCED_EDITING)
			{
				$sections = $this->section_advanced($id_page);
			}
			else
			{
				// SIMPLE EDITING
                $sections[1] = $this->section_simple($id_page);
			}

			if (APC)
			{
				apcu_store(SITE.'sections'.$id_page, $sections);
			}
		}
		return $sections;
	}

    /**
     * Get sections advanced
     *
     * Replaces the original per-bid query_row loop (N+1) with two queries:
     *   1. Fetch all sections for the page (unchanged).
     *   2. Fetch all needed articles in one bulk IN() query.
     * Articles are then re-hydrated into their sections in memory.
     */
    private function section_advanced(int $id_page) : array
    {
        // Query 1: all active sections for this page
        $items = $this->db->query('SELECT *
            FROM sections
            WHERE id_page = '.$id_page.' AND xon = 1
            ORDER BY progressive ASC');

        if (empty($items))
        {
            return [];
        }

        // Pass 1: collect every bid that appears across all sections,
        //         preserving per-section bid order for later re-hydration.
        $all_escaped_bids = [];   // deduped, escaped, ready for IN()
        $section_bids     = [];   // bid list keyed by section progressive

        foreach ($items as $i)
        {
            $bids = (empty($i->articles))
                ? []
                : json_decode($i->articles, true);

            $bids = is_array($bids) ? $bids : [];
            $section_bids[$i->progressive] = $bids;

            foreach ($bids as $bid)
            {
                // use bid as key so the list stays deduplicated
                $all_escaped_bids[$bid] = $this->db->escape($bid);
            }
        }

        // Query 2: fetch all articles in one round-trip
        $article_map = [];
        if (!empty($all_escaped_bids))
        {
            $id_area = $items[0]->id_area;   // all sections on a page share one area
            $rows = $this->db->query(
                'SELECT * FROM articles
                 WHERE id_area = '.$id_area.'
                   AND (code_context = 1 OR code_context = 2)
                   AND bid IN ('.implode(',', $all_escaped_bids).')
                   AND xon = 1
                   AND date_in <= '.$this->now.'
                   AND (date_out = 0 OR date_out >= '.$this->now.')
                 ORDER BY id DESC'
            );

            // Index by bid — ORDER BY id DESC means the first row per bid
            // is the one with the highest id, matching the original query_row behaviour.
            foreach ($rows as $row)
            {
                if (!isset($article_map[$row->bid]))
                {
                    $article_map[$row->bid] = $row;
                }
            }
        }

        // Pass 2: rebuild the sections structure preserving original bid order
        $sections = [];
        foreach ($items as $i)
        {
            $settings = (empty($i->settings))
                ? []
                : json_decode($i->settings, true);

            $articles = [];
            foreach ($section_bids[$i->progressive] as $bid)
            {
                if (isset($article_map[$bid]))
                {
                    $articles[] = $article_map[$bid];
                }
            }
            $sections[$i->progressive] = array('a' => $articles, 's' => $settings);
        }
        return $sections;
    }

    /**
     * Get sections simple
     */
    private function section_simple(int $id_page) : array
    {
        // get first section
        $section = $this->db->query_row('SELECT *
            FROM sections
            WHERE id_page = '.$id_page.' AND xon = 1 AND progressive = 1');

        $settings = (empty($section->settings))
                ? []
                : json_decode($section->settings, true);

        $articles = $this->db->query_row('SELECT *
            FROM articles
            WHERE id_page = '.$id_page.' AND xon = 1 AND code_context = 1 AND date_in <= '.$this->now.' AND (date_out = 0 OR date_out >= '.$this->now.')
            ORDER BY id DESC');

        return ($articles)
            ? array('a' => $articles, 's' => $settings)
            : [];
    }

	/**
	 * Get an article by bid
	 */
	public function get_article_by_bid(int $id_area, string $lang, string $bid) : mixed
	{
		// check APC
		$c = (APC)
			? apcu_fetch(SITE.'abid'.$id_area.$lang.$bid)
			: false;

		if ($c === false)
		{
		    $c = $this->db->query_row('SELECT a.*
		        FROM articles a
                JOIN (
                    SELECT MAX(id) AS id, bid
                    FROM articles
                    WHERE
                        id_area = '.$id_area.' AND
                        lang = '.$this->db->escape($lang).' AND
                        bid = '.$this->db->escape($bid).' AND
                        xon = 1 AND
                        date_in <= '.$this->time().' AND
                        (date_out = 0 OR date_out >= '.$this->time().')
                    GROUP BY bid
                    ) b ON b.id = a.id AND b.bid = a.bid
				WHERE a.bid = '.$this->db->escape($bid).'
				ORDER BY a.date_in DESC, a.id DESC');

			if (APC)
			{
				apcu_store(SITE.'abid'.$id_area.$lang.$bid, $c);
			}
		}
		return $c;
	}

	/**
	 * Get articles by key
	 */
	public function get_articles_by_key(int $id_area, string $lang, string $key) : array
	{
	    // check APC — use 'akey' prefix for both fetch and store
		$c = (APC)
			? apcu_fetch(SITE.'akey'.$id_area.$lang.$key)
			: false;

		if ($c === false)
		{
		    $c = $this->db->query('SELECT a.*
                FROM articles a
                JOIN (
                    SELECT MAX(id) AS id, bid
                    FROM articles
                    WHERE
                        id_area = '.$id_area.' AND
                        lang = '.$this->db->escape($lang).' AND
                        xon = 1 AND
                        date_in <= '.$this->time().' AND
                        (date_out = 0 OR date_out >= '.$this->time().')
                    GROUP BY bid
                    ) b ON b.id = a.id AND b.bid = a.bid
                WHERE a.xkeys = '.$this->db->escape($key).'
                ORDER BY a.date_in DESC, a.id DESC');

			if (APC)
			{
				apcu_store(SITE.'akey'.$id_area.$lang.$key, $c);
			}
		}
		return $c;
	}

	/**
	 * Get articles by contexts
	 */
	public function get_articles_by_context(int $id_area, string $lang, string $context) : array
	{
		// check APC — use 'actx' prefix to avoid collision with get_articles_by_key ('akey')
		$c = (APC)
			? apcu_fetch(SITE.'actx'.$id_area.$lang.$context)
			: false;

		if ($c === false)
		{
		    $c = $this->db->query('SELECT a.*
                FROM articles a
                JOIN (
                    SELECT MAX(id) AS id, bid
                    FROM articles
                    WHERE
                        id_area = '.$id_area.' AND
                        lang = '.$this->db->escape($lang).' AND
                        xon = 1 AND
                        date_in <= '.$this->time().' AND
                        (date_out = 0 OR date_out >= '.$this->time().')
                    GROUP BY bid
                    ) b ON b.id = a.id AND b.bid = a.bid
                JOIN contexts c ON c.code = a.code_context
                WHERE c.xkey = '.$this->db->escape($context).'
                ORDER BY a.date_in DESC, a.id DESC');

			if (APC)
			{
				apcu_store(SITE.'actx'.$id_area.$lang.$context, $c);
			}
		}
		return $c;
	}

	/**
	 * Get categories by key
	 */
	public function get_categories_by_key(int $id_area, string $lang, string $key) : array
	{
		// check APC
		$c = (APC)
			? apcu_fetch(SITE.'catkey'.$id_area.$lang.$key)
			: false;

		if ($c === false)
		{
			$c = $this->db->query('SELECT a.*, c.description AS ctg
			    FROM articles a
                JOIN (
                    SELECT MAX(id) AS id, bid
                    FROM articles
                    WHERE
                        id_area = '.$id_area.' AND
                        lang = '.$this->db->escape($lang).' AND
                        xon = 1 AND
                        date_in <= '.$this->time().' AND
                        (date_out = 0 OR date_out >= '.$this->time().')
                    GROUP BY bid
                    ) b ON b.id = a.id AND b.bid = a.bid
				JOIN categories c ON c.id_area = a.id_area AND c.lang = a.lang AND c.xon = 1 AND c.name = a.category
				WHERE a.xkeys = '.$this->db->escape($key).'
				GROUP BY c.id
				ORDER BY c.name ASC');

			if (APC)
			{
				apcu_store(SITE.'catkey'.$id_area.$lang.$key, $c);
			}
		}
		return $c;
	}

	/**
	 * Get categories by context
	 */
	public function get_categories_by_context(int $id_area, string $lang, string $context) : array
	{
		// check APC — use 'catctx' prefix to avoid collision with get_categories_by_key ('catkey')
		$c = (APC)
			? apcu_fetch(SITE.'catctx'.$id_area.$lang.$context)
			: false;

		if ($c === false)
		{
			$c = $this->db->query('SELECT a.*, c.description AS ctg
			    FROM articles a
                JOIN (
                    SELECT MAX(id) AS id, bid
                    FROM articles
                    WHERE
                        id_area = '.$id_area.' AND
                        lang = '.$this->db->escape($lang).' AND
                        xon = 1 AND
                        date_in <= '.$this->time().' AND
                        (date_out = 0 OR date_out >= '.$this->time().')
                    GROUP BY bid
                    ) b ON b.id = a.id AND b.bid = a.bid
				JOIN categories c ON c.id_area = a.id_area AND c.lang = a.lang AND c.xon = 1 AND c.name = a.category
				JOIN contexts o ON o.xkey = '.$this->db->escape($context).' AND o.id_area = a.id_area AND o.lang = a.lang AND o.xon = 1 AND o.code = a.code_context
				GROUP BY c.id
				ORDER BY c.name ASC');

			if (APC)
			{
				apcu_store(SITE.'catctx'.$id_area.$lang.$context, $c);
			}
		}
		return $c;
	}

	/**
	 * Get menus by area ID
	 */
	public function get_menus(int $maxdeep = MAX_MENU_DEEP) : array
	{
		// check APC
		$c = ($this->area->id > 1 && APC)
			? apcu_fetch(SITE.'menu'.$this->area->id.$this->area->lang)
			: [];

		if ($c === false || empty($c))
		{
            // get menus
			$sql = 'SELECT *
                FROM menus
                WHERE id_theme = '.$this->area->id_theme.' AND xon = 1';

            $menus = $this->db->query($sql);

			// privs
			if ($this->area->id == 1)
			{
				$level = ', CASE WHEN p.id IS NULL THEN u.level ELSE p.level END AS level';
				$page_privs = 'JOIN uprivs u ON u.id_area = pa.id_area AND u.id_user = '.$this->uid.' AND pa.xid IN (u.privtype , \'base\', \'modules\')
					LEFT JOIN privs p ON p.id_who = u.id_user AND p.what = u.privtype AND p.id_what = pa.id_menu AND p.level > 0';
			}
			else
			{
				$level = $page_privs = '';
			}

			// get pages foreach menu
			$c = [];
			foreach ($menus as $i)
			{
                $c[$i->name] = $this->db->query('SELECT pa.url, pa.redirect, pa.name, pa.title, pa.icon, pa.xclass, pa.xfrom, pa.hidden, pa.fake, pa.action, pa.deep, pa.ordinal, '.$i->mode.' AS mode '.$level.'
					FROM pages pa
					'.$page_privs.'
					WHERE
						pa.id_area = '.$this->area->id.' AND
						pa.lang = '.$this->db->escape($this->area->lang).' AND
						(
                            (pa.id_menu = '.$i->id.' AND pa.xpos > 0 ) OR
                            pa.url = \'home\'
                        ) AND
						pa.xon = 1 AND
						pa.deep < '.$maxdeep.' AND
						pa.hidden = 0
					GROUP BY pa.id'.($this->area->id == 1 ? ', p.id, u.level, p.level' : '').'
					ORDER BY pa.ordinal ASC');
			}

			if (APC)
			{
				apcu_store(SITE.'menu'.$this->area->id.$this->area->lang, $c);
			}
		}
		return $c;
	}

    /**
	 * Get menus by area ID
	 */
	public function get_subpages(int $id_area, string $xfrom) : array
	{
		// check APC
		$pages = ($id_area > 1 && APC)
			? apcu_fetch(SITE.'subpages'.$id_area.'_'.$xfrom)
			: [];

		if ($pages === false || empty($pages))
		{
			// privs
			if ($id_area == 1)
			{
				$level = ', CASE WHEN p.id IS NULL THEN u.level ELSE p.level END AS level';
				$page_privs = 'JOIN uprivs u ON u.id_area = pa.id_area AND u.id_user = '.$this->uid.' AND u.privtype = '.$this->db->escape('pages').'
					LEFT JOIN privs p ON p.id_who = u.id_user AND p.what = u.privtype AND p.id_what = pa.id AND p.level > 0';
			}
			else
			{
				$level = $page_privs = '';
			}

            $pages = $this->db->query('SELECT pa.url, pa.redirect, pa.name, pa.title, pa.xfrom, pa.hidden, pa.fake, pa.deep, pa.ordinal '.$level.'
                FROM pages pa
                '.$page_privs.'
                WHERE
                    pa.id_area = '.$id_area.' AND
                    pa.lang = '.$this->db->escape($this->lang).' AND
                    pa.xfrom = '.$this->db->escape($xfrom).' AND
                    pa.xon = 1 AND
                    pa.hidden = 0
                GROUP BY pa.id'.($id_area == 1 ? ', p.id, u.level, p.level' : '').'
                ORDER BY pa.ordinal ASC');

			if (APC)
			{
				apcu_store(SITE.'subpages'.$id_area.'_'.$xfrom, $pages);
			}
		}
		return $pages;
	}

	/**
	 * Get breadcrumb
	 */
	public function get_bredcrumb(stdClass $page) : array
	{
		// check APC
		$c = (APC)
			? apcu_fetch(SITE.'breadcrumb'.$page->id)
			: false;

		if ($c === false)
		{
			$c = $this->db->query('SELECT xfrom, url, name, description, fake
				FROM pages
				WHERE id_area = '.intval($page->id_area).' AND
					lang = '.$this->db->escape($page->lang).' AND
					(ordinal = '.$this->db->escape($page->ordinal).' OR
					POSITION(ordinal IN '.$this->db->escape(substr($page->ordinal, 0, -4)).') > 0) AND
					(LENGTH(ordinal) < LENGTH('.$this->db->escape($page->ordinal).') OR id = '.intval($page->id).')
				ORDER BY ordinal ASC');

			if (APC)
			{
				apcu_store(SITE.'breadcrumb'.$page->id, $c);
			}
		}
		return $c;
	}

    /**
	 * Get bookmarks
	 */
	public function get_bookmarks(int $id_user, string $lang) : array
	{
		return $this->db->query('SELECT id, url, name
				FROM bookmarks
				WHERE id_user = '.$id_user.' AND
					lang = '.$this->db->escape($lang).' AND
					xon = 1
				ORDER BY name ASC');
	}

    /**
     * Get pages to link
     */
    public function get_pages(string $lang, array $urls) : array
    {
        return $this->db->query('SELECT url, name, title, icon
            FROM pages
            WHERE
                id_area = 1 AND
                lang = '.$this->db->escape($lang).' AND
                url IN ("'.implode('","', $urls).'")
            ORDER BY xpos ASC');
    }

	/**
	 * Get area map
	 */
	public function get_map(stdClass $page, bool $xon = false, bool $public = true, string $ordinal = 'A') : array
	{
		// check APC
		$c = (APC)
			? apcu_fetch(SITE.'map'.$page->lang.$ordinal)
			: false;

		if ($c === false)
		{
            $where = $pwhere = '';
			if ($xon)
			{
				$where = ' AND a.xon = 1';
				$pwhere = ' AND p.xon = 1';
			}

			if ($page->id_area == 1)
            {
				$hidden = $phidden = $disabled = '';
            }
			else
			{
				$hidden = ' AND a.hidden = 0';
				$phidden = ' AND p.hidden = 0';
			}

			$disabled = ($public)
				? ' AND (SELECT SUM(p.xon) FROM pages p WHERE p.id_area = a.id_area AND p.lang = a.lang '.$phidden.$pwhere.' AND POSITION(p.ordinal IN a.ordinal) > 0) = (a.deep + 1)'
				: '';

			$c = $this->db->query('SELECT a.xfrom, a.url, a.name, a.title, a.description, a.ordinal, a.lang, a.id_menu, a.deep, a.fake
				FROM pages a
				WHERE a.id_area = '.intval($page->id_area).' AND
					a.ordinal LIKE '.$this->db->escape($ordinal.'%').' AND
					a.lang = '.$this->db->escape($page->lang).' '.$hidden.$where.$disabled.'
				ORDER BY a.ordinal ASC');

			if (APC)
			{
				apcu_store(SITE.'map'.$page->lang.$ordinal, $c);
			}
		}
		return $c;
	}

	/**
	 * Search into pages
	 */
	public function search(int $id_area, array $array) : array
	{
		$w_p = $w_c = [];
		foreach ($array as $a)
        {
			$i = htmlentities($a);
			$w_c[] = ' LOWER(ftext) LIKE '.$this->db->escape('%'.$i.'%');
			$w_p[] = ' (
				LOWER(p.name) LIKE '.$this->db->escape('%'.$i.'%').' OR
				LOWER(p.title) LIKE '.$this->db->escape('%'.$i.'%').' OR
				LOWER(p.description) LIKE '.$this->db->escape('%'.$i.'%').'
				) ';
		}
		$where_c = implode(' AND ', $w_c);
		$where_p = implode(' AND ', $w_p);

        if (ADVANCED_EDITING)
        {
            // advance editing uses sections and you can have articles for multipages
            $sql = 'SELECT DISTINCT p.url, p.name, p.description, COUNT(b.id) AS n
                FROM pages p
                JOIN sections s ON s.id_page = p.id AND s.xon = 1
                JOIN articles a ON JSON_CONTAINS(s.articles, \'one\', a.bid)
                LEFT JOIN (
                    SELECT MAX(id) AS id, bid
                    FROM articles
                    WHERE
                        xon = 1 AND
                        date_in <= '.$this->now.' AND
                        (date_out = 0 OR date_out >= '.$this->now.') AND
                        ('.$where_c.')
                    GROUP BY bid
                ) b ON b.id = a.id AND b.bid = a.bid
				WHERE p.xon = 1 AND
					p.id_area = '.$id_area.' AND
					p.lang = '.$this->db->escape($this->area->lang).' AND
                    (
					    '.$where_p.' OR
                        b.bid IS NOT NULL
                    )
                GROUP BY p.url
                ORDER BY p.url ASC';
        }
        else
        {
		    $sql = 'SELECT DISTINCT p.url, p.name, p.description, COUNT(b.id) AS n
                FROM pages p
                JOIN articles a ON a.id_page = p.id
                LEFT JOIN (
                    SELECT MAX(id) AS id, bid
                    FROM articles
                    WHERE
                        xon = 1 AND
                        date_in <= '.$this->now.' AND
                        (date_out = 0 OR date_out >= '.$this->now.')
                        AND
						('.$where_c.')
                    GROUP BY bid
                ) b ON b.id = a.id AND b.bid = a.bid
				WHERE p.xon = 1 AND
					p.id_area = '.$id_area.' AND
					p.lang = '.$this->db->escape($this->area->lang).' AND
					(
					    '.$where_p.' OR
                        b.bid IS NOT NULL
                    )
                GROUP BY p.url
				ORDER BY p.url ASC';
        }

		return $this->db->query($sql);
	}

	/**
	 * Get page URL by plugin name and parameter
	 */
	public function get_page_to(int $id_area, string $lang, string $modname, string $param = '') : string
	{
		// check APC
		$c = (APC)
			? apcu_fetch(SITE.'pageto'.$id_area.$lang.$modname.$param)
			: false;

		if ($c === false)
		{
			$where = (strstr($param, '*') != '')
				? '	AND a.param LIKE '.$this->db->escape(str_replace('*', '%', $param))
				: ' AND a.param = '.$this->db->escape($param);

			$sql = 'SELECT p.url FROM pages p
					JOIN articles a ON a.id_area = p.id_area AND a.id_page = p.id
					WHERE p.xon = 1 AND
						p.id_area = '.$id_area.' AND
						p.lang = '.$this->db->escape($lang).' AND
						a.xon = 1 AND
						a.date_in <= '.$this->now.' AND
						(a.date_out = 0 OR a.date_out >= '.$this->now.') AND
						a.module = '.$this->db->escape($modname).$where.'
					GROUP BY a.bid, p.url
					ORDER BY MAX(a.id) DESC';

			$c = (string) $this->db->query_var($sql);

			if (APC)
			{
				apcu_store(SITE.'pageto'.$id_area.$lang.$modname.$param, $c);
			}
		}
		return $c;
	}

	/**
	 * Get plugin's parameters
	 */
	public function get_module_param(string $plugin_name, int $id_area) : array
	{
		// check APC
		$conf = (APC)
			? apcu_fetch(SITE.'mod_param'.$plugin_name.$id_area) ?? []
			: false;

		if ($conf === false)
		{
            $conf = [];
		    $res = $this->db->query('SELECT p.name, p.xvalue
				FROM param p
				JOIN modules m ON m.name = p.xrif AND m.id_area = p.id_area
				WHERE p.xrif = '.$this->db->escape($plugin_name).' AND p.id_area = '.$id_area.'
				ORDER BY p.id ASC');

			foreach ($res as $i)
			{
				$conf[$i->name] = $i->xvalue;
			}

			if (APC)
			{
				apcu_store(SITE.'mod_param'.$plugin_name.$id_area, $conf);
			}
		}
		return $conf;
	}

	/**
	 * Get plugin's single parameter
	 */
	public function get_module_param_value(string $plugin_name, int $id_area, string $param) : string
	{
		// check APC
		$value = (APC)
			? apcu_fetch(SITE.'mod_param'.$plugin_name.$id_area.$param)
			: false;

		if ($value === false)
		{
			$value = $this->db->query_var('SELECT p.xvalue
				FROM param p
				JOIN modules m ON m.name = p.xrif AND m.id_area = p.id_area
				WHERE p.xrif = '.$this->db->escape($plugin_name).' AND p.id_area = '.$id_area.' AND p.name = '.$this->db->escape($param));

			if (APC)
			{
				apcu_store(SITE.'mod_param'.$plugin_name.$id_area.$param, $value);
			}
		}
		return $value;
	}

	/**
	 * Get languages related to active area
	 */
	public function get_alang() : array
	{
		// check APC — language configuration rarely changes at runtime
		$c = (APC)
			? apcu_fetch(SITE.'alang'.$this->area->id)
			: false;

		if ($c === false)
		{
			$c = $this->db->query('SELECT *
                FROM alang
                WHERE id_area = '.$this->area->id.' AND xon = 1
                ORDER BY language ASC');

			if (APC)
			{
				apcu_store(SITE.'alang'.$this->area->id, $c);
			}
		}
		return $c;
	}
}
