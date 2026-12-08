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
 * Model for memo
 *
 * @package X3CMS
 */
class Memo_model extends X4Model_core
{
	/**
	 * Constructor
	 * set the default table
	 */
	public function __construct(string $db = 'default')
	{
		parent::__construct('memos', $db);
	}

    /**
	 * Get memos
	 */
	public function get_memos(string $url, int $id_user) : array
	{
		return $this->db->query('SELECT m.*,
                CASE WHEN u.id IS NULL THEN \'Unknown\' ELSE u.username END AS author,
                CASE WHEN u.id IS NULL THEN \'nomail\' ELSE u.mail END AS email
			FROM memos m
            LEFT JOIN users u ON u.id = m.xuid
			WHERE m.url = '.$this->db->escape($url).' AND
                (m.personal = 0 OR m.xuid = '.$id_user.')');
	}

    /**
	 * Count memos for a page
	 */
	public function count_memos(string $url, int $id_user) : array
	{
        $n = (int) $this->db->query_var('SELECT COUNT(*) AS n
			FROM memos
            WHERE url = '.$this->db->escape($url).' AND (personal = 0 OR xuid = '.$id_user.')');

        return $n > 0
            ? ['n' => 'note']
            : ['n' => ''];
	}


}

/**
 * Empty Memo object
 * Necessary for the creation form of new memos
 *
 * @package X3CMS
 */
class Memo_obj
{
    public $id = 0;
	public $lang;
    public $xuid = 0;
    public $url;
	public $title;
	public $description = 0;
    public $personal = 0;

    /**
	 * Constructor
	 * Initialize the new category
	 */
	public function __construct(string $lang, string $url)
	{
		$this->lang = $lang;
        $this->url = $url;
	}
}
