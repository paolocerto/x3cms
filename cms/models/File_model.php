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
 * Model for File Items
 *
 * @package X3CMS
 */
class File_model extends X4Model_core
{
	/**
	 * Absolute path to files managed
	 */
	public $file_path = '';

	/**
	 * Constructor
	 * set the default table
	 */
	public function __construct()
	{
		parent::__construct('files');

		$this->file_path = FFPATH.SPREFIX.'/filemanager/';
	}

	/**
	 * Get file categories by Area ID
	 * Used for autocompletion
	 */
	public function get_cat(int $id_area, string $value = '') : array
	{
		// condition
		$like = (empty($value))
			? ''
			: ' AND category LIKE '.$this->db->escape($value.'%');

		return $this->db->query('SELECT DISTINCT category AS ctg FROM files WHERE id_area = '.$id_area.$like.' ORDER BY category ASC');
	}

	/**
	 * Get file subcategories by Area ID
	 * Used for autocompletion
	 */
	public function get_subcat(int $id_area, string $category = '', string $value = '') : array
	{
		// conditions
		$where = (empty($category) || $category == '-')
			? ''
			: ' AND category = '.$this->db->escape($category);

		$where .= (empty($value))
			? ''
			: ' AND subcategory LIKE '.$this->db->escape($value.'%');

		return $this->db->query('SELECT DISTINCT subcategory AS sctg FROM files WHERE id_area = '.$id_area.$where.' ORDER BY subcategory ASC');
	}

	/**
	 * Get areas
	 */
	public function get_areas() : array
	{
		return $this->db->query('SELECT a.id, a.title, a.description, CASE WHEN p.id IS NULL THEN u.level ELSE p.level END AS level
			FROM areas a
			JOIN uprivs u ON u.id_area = a.id AND u.id_user = '.$this->uid.' AND u.privtype = '.$this->db->escape('areas').'
			LEFT JOIN privs p ON p.id_who = u.id_user AND p.what = u.privtype AND p.id_what = a.id
			ORDER BY a.id ASC');
	}

	/**
	 * Get tree of areas, categories and subcategories
	 */
	public function get_tree() : array
	{
		return $this->db->query('SELECT a.id, a.title, a.description, f.category, f.subcategory, CASE WHEN p.id IS NULL THEN u.level ELSE p.level END AS level
			FROM areas a
			JOIN files f ON f.id_area = a.id
			JOIN uprivs u ON u.id_area = a.id AND u.id_user = '.$this->uid.' AND u.privtype = '.$this->db->escape('files').'
			LEFT JOIN privs p ON p.id_who = u.id_user AND p.what = u.privtype AND p.id_what = f.id
			GROUP BY a.id, f.category, f.subcategory, p.id, u.level, p.level
			ORDER BY a.title ASC, f.category ASC, f.subcategory ASC');
	}

	/**
	 * Get file types
	 */
	public function get_types() : array
	{
		$a = array(
			array('name' => _ALL_FILES, 'value' => -1),
			array('name' => _DOCUMENTS, 'value' => 1),
			array('name' => _IMAGES, 'value' => 0),
			array('name' => _MEDIA, 'value' => 2),
			array('name' => _TEMPLATES, 'value' => 3)
		);
		return X4Array_helper::array2obj($a, 'value', 'name');
	}

	/**
	 * Get categories by Area ID
	 */
	public function get_categories(int $id_area) : array
	{
		return $this->db->query('SELECT DISTINCT category FROM files WHERE id_area = '.$id_area.' ORDER BY category ASC');
	}

	/**
	 * Get subcategories by Area ID and category name
	 */
	public function get_subcategories(int $id_area, string $category) : array
	{
		return $this->db->query('SELECT DISTINCT subcategory FROM files WHERE id_area = '.$id_area.' AND category = '.$this->db->escape($category).' ORDER BY subcategory ASC');
	}

	/**
	 * Get files by Area ID, Category and Subcategory
	 */
	public function get_files(int $id_area, array $qs) : array
	{
		// category condition
		$where = (empty($qs['xctg']))
			? ''
			: ' AND f.category = '.$this->db->escape(urldecode($qs['xctg']));

		// subcategory condition
		$where .= (empty($qs['xsctg']))
			? ''
			: ' AND f.subcategory = '.$this->db->escape(urldecode($qs['xsctg']));

		// xtype condition, is an integer
		$where .= ($qs['xxtype'] < 0)
			? ''
			: ' AND f.xtype = '.$qs['xxtype'];

		if (!empty($qs['xstr']))
		{
			$w = [];
			$tok = explode(' ', urldecode($qs['xstr']));
			foreach ($tok as $i)
			{
				$a = trim($i);
				if (!empty($a))
                {
					$w[] = 'f.name LIKE '.$this->db->escape('%'.$a.'%').' OR
						f.alt LIKE '.$this->db->escape('%'.$a.'%');
                }
			}

			if (!empty($w))
            {
				$where .= ' AND ('.implode(') AND (', $w).')';
            }
		}

		return $this->db->query('SELECT f.*, CASE WHEN p.id IS NULL THEN u.level ELSE p.level END AS level
			FROM files f
			JOIN uprivs u ON u.id_area = f.id_area AND u.id_user = '.$this->uid.' AND u.privtype = '.$this->db->escape('files').'
			LEFT JOIN privs p ON p.id_who = u.id_user AND p.what = u.privtype AND p.id_what = f.id
			WHERE f.id_area = '.$id_area.$where.'
			GROUP BY f.id, p.id, u.level, p.level
			ORDER BY f.name ASC');
	}

	/**
	 * Add record to files table
	 * Multiple insert
	 */
	public function insert_file(array $array) : array
	{
		// build queries
		$sql = [];
		foreach ($array as $i) {
			$field = $insert = '';
			foreach ($i as $k => $v) {
				$field .= ', '.$k;
				$insert .= ', '.$this->db->escape($v);
			}
			$sql[] = 'INSERT INTO files (updated '.$field.') VALUES (NOW() '.$insert.')';
		}
		return $this->db->multi_exec($sql);
	}

	/**
	 * Delete file
	 */
	public function delete_file(int $id) : array
	{
		// folders
		$what = array('img', 'files', 'media', 'template');

		// get object
		$file = $this->get_by_id($id);

		// delete record
		$result = $this->db->single_exec('DELETE FROM files WHERE id = '.$id);

		// delete file
		if ($result[1] && file_exists($this->file_path.$what[$file->xtype].'/'.$file->name))
		{
			// check if the same file is registered in other areas
			$check = $this->in_other_area($file->name);

			// delete the file
			if ($check == 0) {
				chmod($this->file_path.$what[$file->xtype].'/'.$file->name, 0766);
				unlink($this->file_path.$what[$file->xtype].'/'.$file->name);
			}
		}
		return $result;
	}

	/**
	 * Check if a file is registered in files table
	 */
	private function in_other_area(string $filename) : int
	{
		return (int) $this->db->query_var('SELECT COUNT(*) FROM files WHERE name = '.$this->db->escape($filename));
	}

	/**
	 * Get js lists
	 * Used in TinyMCE
	 */
	public function get_js_list(int $id_area, string $type) : string
	{
		// type are also folders
		$what = array(
			'img' => 0,
			'files' => 1,
			'media' => 2,
			'template' => 3
		);

        // build array to filter
        $qs = [
            'xctg' => '',
            'xsctg' => '',
            'xxtype' => $what[$type],
            'xstr' => ''
        ];

		// get files
		$files = $this->get_files($id_area, $qs);

		$c = 0;
		$txt = '';
		foreach ($files as $i)
		{
			if ($c > 0)
			{
				$txt .= ',';
			}

			if ($type == 'template')
			{
				$txt .= NL.'{"title": "'.addslashes(str_replace('\'', '&quote;', $i->alt)).'", "url": "'.FMPATH.$type.'/'.$i->name.'", "description": "'.$i->alt.'"}';
			}
			else
			{
				$txt .= NL.'{"title": "'.addslashes(str_replace('\'', '&quote;', $i->alt)).'", "value": "'.FMPATH.$type.'/'.$i->name.'"}';
			}
			$c++;
		}
		return '['.$txt.']';
	}
}
