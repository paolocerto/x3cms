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
 * Model for Users Items
 *
 * @package X3CMS
 */
class User_model extends X4Model_core
{
	/**
	 * Constructor
	 * set the default table
	 */
	public function __construct()
	{
		parent::__construct('users');
	}

	/**
	 * Get permissions levels
	 */
	public function get_levels() : array
	{
		return $this->db->query('SELECT * FROM levels ORDER BY id ASC');
	}

	/**
	 * Get user by ID
	 */
	public function get_user_by_id(int $id) : stdClass|false
	{
		return $this->db->query_row('SELECT u.*, g.name AS groupname, CASE WHEN p.id IS NULL THEN up.level ELSE p.level END AS plevel
            FROM users u
            JOIN uprivs up ON up.id_user = '.$this->uid.' AND up.privtype = '.$this->db->escape('users').'
            LEFT JOIN privs p ON p.id_who = up.id_user AND p.what = up.privtype AND p.id_what = u.id
            JOIN xgroups g ON g.id = u.id_group
            WHERE u.id = '.$id);
	}

	/**
	 * Get users by Group ID
	 */
	public function get_users(int $id_group) : array
	{
        return $this->db->query('SELECT u.*, CASE WHEN p.id IS NULL THEN up.level ELSE p.level END AS level
            FROM users u
            JOIN uprivs up ON up.id_user = '.$this->uid.' AND up.privtype = '.$this->db->escape('users').'
            LEFT JOIN privs p ON p.id_who = up.id_user AND p.what = up.privtype AND p.id_what = u.id
            JOIN aprivs ap ON ap.id_user = '.$this->uid.' AND ap.id_area != 1
            JOIN aprivs ap2 ON ap2.id_user = u.id AND ap2.id_area = ap.id_area
            WHERE u.id_group = '.$id_group.' AND (u.hidden = 0 OR '.$this->level.' > 4)
            GROUP BY u.id, p.id, up.level
            ORDER BY u.username ASC');
	}

	/**
	 * Check if username and email address are already used by another user
	 */
	public function exists(string $username, string $mail, int $id = 0) : int
	{
		// condition
		$where = ($id)
			? ' AND id <> '.$id
			: '';

		return (int) $this->db->query_var('SELECT COUNT(*)
			FROM users
			WHERE (username = '.$this->db->escape($username).' OR mail = '.$this->db->escape($mail).') '.$where);
	}

}

/**
 * Empty User object
 * Necessary for the creation form of new user
 *
 * @package X3CMS
 */
class User_obj
{
	public $lang;
	public $id_group;
	public $username;
	public $password;
	public $description;
	public $mail;
	public $phone;
	public $level = 0;
    public $xlock = 0;

	/**
	 * Constructor
	 */
	public function __construct(int $id_group, string $lang)
	{
		$this->id_group = $id_group;
		$this->lang = $lang;
	}
}
