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
 * This is the abstract class for X3CMS models
 * Models have as their main task of interfacing with the database
 * This class provide the constructor which set the default table for the model
 * Other methods are: last_query, get_all, get_by_id, insert, update and delete
 * THIS FILE IS DERIVED FROM KOHANA
 *
 * @package		X3CMS
 */
abstract class X4Model_core
{
    protected $db_name;

    /**
     * Db object
     */
	protected $db;

    protected $type;

	protected $table;

	/**
	 * Logs are disabled as default
	 */
	protected $log = false;

	/**
	 * Current user ID — set via set_user().
	 * Zero means "not yet set"; uid() falls back to $_SESSION in that case
	 * so existing controllers keep working without modification.
	 */
	protected int $uid = 0;

	/**
	 * Current user privilege level — set via set_level().
	 * Zero means "not yet set"; level() falls back to $_SESSION['level'].
	 */
	protected int $level = 0;

	/**
	 * Shift is used to shift IDs on
	 */
	public $shift = 1000000;

	/**
	 * Loads the database instance, if the database is not already loaded
	 */
	/**
	 * Test-only DB override.
	 * Set via X4Model_core::setTestDb($stub) in setUp() and clear in tearDown().
	 * When non-null every newly constructed model uses this instead of the driver singleton,
	 * so no DB config or Docker is needed for unit tests.
	 */
	private static ?object $testDb = null;

	/**
	 * Override the DB connection for all subsequent model instantiations.
	 * Intended exclusively for unit tests. Pass null to clear.
	 *
	 * Usage:
	 *   protected function setUp(): void { X4Model_core::setTestDb(new X4StubDb()); }
	 *   protected function tearDown(): void { X4Model_core::setTestDb(null); }
	 */
	public static function setTestDb(?object $db): void
	{
		self::$testDb = $db;
	}

	public function __construct(string $table_name, string $db_name = 'default', string $adb = '')
	{
        $this->type = X4Core_core::$db[$db_name]['db_type'];
        $this->table = $table_name;
        $this->db_name = $db_name;

        if (self::$testDb !== null)
        {
            // Unit-test path: use the globally-set stub, skip the real driver
            $this->db = self::$testDb;
        }
        else
        {
            // Normal production path: get or create the driver instance
            $driver = __NAMESPACE__.'\\X4'.X4Core_core::$db[$db_name]['db_type'].'_driver';
            $this->db = $driver::instance($db_name);
        }
	}

	/**
	 * Build the form array required to set the parameter for plugins
	 * This method have to be overrided with the plugin options
	 */
	public function configurator(int $id_area, string $lang, int $id_page, string $param) : array
	{
	    $fields = [];

	    $fields[] = array(
			'label' => null,
			'type' => 'html',
			'value' => '<p>'._ARTICLE_PARAM_SETTING_NOT_REQUIRED.'</p>'
		);

		$fields[] = array(
			'label' => null,
			'type' => 'hidden',
			'value' => 1,
			'name' => 'no_options'
		);

		// options field store all possible cases and parts
		// cases are separated by §
		// parts are separated by |

		$fields[] = array(
			'label' => null,
			'type' => 'hidden',
			'value' => '',
			'name' => 'options'
		);
		return $fields;
	}

	/**
	 * Close connection
	 */
	final public function close() : void
	{
		$this->db->close();
	}

	/**
	 * Log setter
	 */
	final public function set_log(bool $status) : void
	{
		$this->log = $status;
	}

	/**
	 * Bind the active user ID to this model instance.
	 * Only needed before methods that JOIN against uprivs/privs.
	 * Returns $this for fluent use:
	 *   $list = (new Language_model())->set_user($_SESSION['xuid'])->get_languages();
	 * In tests, pass any integer to avoid needing a real session.
	 */
	final public function set_user(int $uid): static
	{
		$this->uid = $uid;
		return $this;
	}

	/**
	 * Bind the user privilege level to this model instance.
	 * Only needed before methods that filter results by the caller's level.
	 * Returns $this for fluent use:
	 *   $mod->set_level($_SESSION['level'])->get_levels();
	 */
	final public function set_level(int $level): static
	{
		$this->level = $level;
		return $this;
	}

    /**
	 * Get DB name
	 */
	final public function get_db_name() : string
	{
		return $this->db_name;
	}

	/**
	 * Replacement for MySQL NOW() function to use PHP timezone
	 */
	final public function now() : string
	{
		return date('Y-m-d H:i:s');
	}

	/**
	 * Replacement for MySQL UNIXTIMESTAMP function to use PHP timezone
	 */
	final public function time() : int
	{
		return time();
	}

	/**
	 * Get last query
	 */
	final public function last_query() : string
	{
		return $this->db->last_query();
	}

	/**
	 * Get all rows from a table
	 * to prevent the loading of different models to make base calls and to optimize queries you can set table and fields
	 */
	final public function get_all(string $table = '', string $fields = '*', array $criteria = [], string $sort = '') : array
	{
		$t = empty($table)
            ? $this->table
            : $table;

        // Relational DB
        $w = '';
        if (!empty($criteria))
        {
            $c = [];
            foreach ($criteria as $k => $v)
            {
                $c[] = $k.' = '.$this->db->escape($v);
            }
            $w = ' WHERE '.implode(' AND ', $c);
        }

        if (!empty($sort))
        {
            $sort = ' ORDER BY '.$sort;
        }
        return $this->db->query('SELECT '.$fields.' FROM '.$t.$w.$sort);
	}

	/**
	 * Find a row in a table
	 * to prevent the loading of different models to make base calls and to optimize queries you can set table and fields
	 */
	final public function find(string $table = '', string $fields = '*', array $criteria = [], string $sort = '') : mixed
	{
		$t = empty($table)
            ? $this->table
            : $table;

		// Relational DB
        $w = '';
        if (!empty($criteria))
        {
            $c = [];
            foreach ($criteria as $k => $v)
            {
                $c[] = $k.' = '.$this->db->escape($v);
            }
            $w = ' WHERE '.implode(' AND ', $c);
        }

        if (!empty($sort))
        {
            $sort = ' ORDER BY '.$sort;
        }
        if ($fields == '*' || sizeof(explode(',', $fields)) > 1)
        {
            return $this->db->query_row('SELECT '.$fields.' FROM '.$t.$w.$sort.' LIMIT 0, 1');
        }
        else
        {
            return $this->db->query_var('SELECT '.$fields.' FROM '.$t.$w.$sort.' LIMIT 0, 1');
        }
	}

	/**
	 * Get a row from a table
	 * to prevent the loading of different models to make base calls and to optimize queries you can set table and fields
	 */
	final public function get_by_id(int $id, string $table = '', string $fields = '*') : stdClass|false
	{
		$t = empty($table)
            ? $this->table
            : $table;

		return $this->db->query_row('SELECT '.$fields.' FROM '.$t.' WHERE id = '.$id);
	}

	/**
	 * Get a var from a table
	 * to prevent the loading of different models to make base calls and to optimize queries you can set table and fields
	 */
	final public function get_var(int $id, string $table = '', string $field = '') : mixed
	{
		$t = empty($table)
            ? $this->table
            : $table;

		return $this->db->query_var('SELECT '.$field.' FROM '.$t.' WHERE id = '.$id);
	}

    /**
	 * Get DB version
	 */
	final public function get_version() : string
	{
		return $this->db->query_var('SELECT version()');
	}

	/**
	 * Insert a row in a table
	 * to prevent the loading of different models to make base calls you can set table
	 * Return array(id row, success)
	 */
	final public function insert(array $data, string $table = '', array $floats = []) : array
	{
		$t = empty($table)
            ? $this->table
            : $table;

        // Relational DB
        $field = $insert = [];
        foreach ($data as $k => $v)
        {
            $field[] = $k;
            $insert[] = (in_array($k, $floats))
                ? str_replace(',', '.', floatval($v))
                : $this->db->escape($v);
        }

        $sql = (in_array('updated', $field))
            ? 'INSERT INTO '.$t.' ('.implode(',', $field).') VALUES ('.implode(',', $insert).')'
            : 'INSERT INTO '.$t.' (updated, '.implode(',', $field).') VALUES (\''.$this->now().'\', '.implode(',', $insert).')';

        $res = $this->db->single_exec($sql, 'insert');

        if ($this->log && $res[1])
        {
            $uid = $this->get_who();
            $this->logger($uid, $res[0], $t, 'insert');
        }
		return $res;
	}

    /**
	 * Insert a row in a table
	 * to prevent the loading of different models to make base calls you can set table
	 * Return array(id row, success)
	 */
	final public function insert_or_update(array $data, string $table = '', array $floats = []) : array
	{
		$t = empty($table)
            ? $this->table
            : $table;

        // Relational DB
        $field = $insert = $update = [];
        foreach ($data as $k => $v)
        {
            $field[] = $k;
            $insert[] = (in_array($k, $floats))
                ? str_replace(',', '.', floatval($v))
                : $this->db->escape($v);

            $update[] = $k.' = '.$this->db->escape($v);
        }

        $sql = (in_array('updated', $field))
            ? 'INSERT INTO '.$t.' ('.implode(',', $field).') VALUES ('.implode(',', $insert).')'
            : 'INSERT INTO '.$t.' (updated, '.implode(',', $field).') VALUES (\''.$this->now().'\', '.implode(',', $insert).')';

        $sql .= ' ON DUPLICATE KEY UPDATE '.implode(',', $update);

        $res = $this->db->single_exec($sql, 'insert');

        if ($this->log && $res[1])
        {
            $uid = $this->get_who();
            $this->logger($uid, $res[0], $t, 'insert_or_update');
        }
		return $res;
	}

	/**
	 * Get user ID for logger
	 */
	private function get_who() : int
	{
		if ($this->uid !== 0)
		{
			return $this->uid;
		}

	    if (isset($_SESSION['xuid']))
	    {
	        return $_SESSION['xuid'];
	    }

	    if (isset($_SESSION['uid']))
	    {
	        return $_SESSION['uid'];
	    }
	    return 0;
	}

	/**
	 * Update a row in a table
	 * to prevent the loading of different models to make base calls you can set table
	 * Return array(id row, success)
	 */
	final public function update(
        int $id,
        array $data,
        string $table = '',
        array $conditions = [],
        array $floats = [],
        array $concat = []
    ) : array
	{
		$t = empty($table)
            ? $this->table
            : $table;

		$update = [];
        foreach ($data as $k => $v)
        {
            $col = $k;
            if (in_array($k, $floats))
            {
                $update[] = $col.' = '.str_replace(',', '.', floatval($v));
            }
            elseif (in_array($k, $concat))
            {
                $update[] = $col.' = CONCAT('.$col.', '.$v.')';
            }
            else
            {
                $update[] = $col.' = '.$this->db->escape($v);
            }
        }

        $where = [];
        if (!empty($conditions))
        {
            foreach($conditions as $k => $v)
            {
                $where[] = $k.' '.$v['relation'].' '.$this->db->escape($v['value']);
            }
        }

        $where = (empty($where))
            ? ''
            : ' AND '.implode(' AND ', $where);

        $res = $this->db->single_exec('UPDATE '.$t.'
            SET updated = \''.$this->now().'\', '.implode(',', $update).'
            WHERE id = '.$id.$where, 'update');

        $res = array($id, $res[1]);

        if ($this->log && $res[1])
        {
            $uid = $this->get_who();
            $this->logger($uid, $id, $t, 'update');
        }
		return $res;
	}

	/**
	 * Delete a row from a table
	 * to prevent the loading of different models to make base calls you can set table
	 * Return array(rows affected, id row)
	 */
	final public function delete(int $id, string $table = '') : array
	{
		$t = empty($table)
            ? $this->table
            : $table;

        $res = $this->db->single_exec('DELETE FROM '.$t.' WHERE id = '.$id, 'delete');
        $res = array($id, $res[1]);

        if ($this->log && $res[1])
        {
            $uid = $this->get_who();
            $this->logger($uid, $id, $t, 'delete');
        }
        return $res;
	}

	/**
	 * Get last ID in a table
	 */
    public function get_last_id(string $table) : int
	{
		return (int) $this->db->query_var('SELECT id FROM '.$table.' ORDER BY id DESC');
	}

	/**
	 * Log an action
	 */
    public function logger(
        int $id_who,
        int $id_what,
        string $what,
        string $action,
        string $memo = '',
        int $xon = 1,
        string $extra = ''
    ) : array
	{
		// default result
		$res = array(0, 0);

		if (LOGS && $this->db->sql)
		{
			$log = (empty($memo))
				? $this->db->escape($this->db->latest_query)
				: $this->db->escape($memo);

			// do not store logs for $id_what == 0
			if (intval($id_what) != 0)
			{
				$table = (
                    strpos($what, 'debug') === false &&
                    strpos($action, 'debug') === false &&
                    (isset($_SESSION['id_area']) && $_SESSION['id_area'] > 1)
                )
				    ? 'logs'
                    : 'debug';

                // here we don't use insert to avoid loops
                $res = $this->db->single_exec('INSERT INTO '.$table.'
                        (updated, who, what, id_what, action, memo, extra, xon)
                    VALUES (
                        \''.$this->now().'\',
                        '.$id_who.',
                        '.$this->db->escape($what).',
                        '.$id_what.',
                        '.$this->db->escape($action).',
                        '.$log.',
                        '.$this->db->escape($extra).',
                        '.$xon.')');
			}
		}
		return $res;
	}

	/**
	 * Get attribute
	 */
	public function get_attribute(string $attr) : string
	{
		return $this->db->get_attribute($attr);
	}


    /**
	 * Get by what and id_what
	 */
    public function get_by_what(string $table, string $what, int $id_what) : mixed
	{
		return $this->db->query_row('SELECT * FROM '.$table.' WHERE what = '.$this->db->escape($what).' AND id_what = '.$id_what.'
            ORDER BY id DESC');
	}

    /**
	 * Get domain
	 */
	public function get_domain(int $id_area) : string
	{
        return $this->db->query_var('SELECT s.domain
				FROM sites s
                JOIN areas a ON a.id_site = s.id
				WHERE a.id = '.$id_area);
	}


}

/**
 * Abstract class for X3CMS database drivers
 */
abstract class X3db_driver
{
	// Database instances
	protected $name = '';
	public static $instances = [];
	// DSN
	protected $dsn = '';
	// query counter
	public static $queries = 0;
	// the connection
	protected $link;
	// last query memo
	public $latest_query = '';

	/**
	 * @var Switcher for NoSQL DBs
	 */
	public $sql = null;

	/**
	 * Returns a singleton instance of Database
	 */
	public static function & instance(string $name = 'default') : X3db_driver
	{
		if (!isset(self::$instances[$name]) && isset(X4Core_core::$db[$name]))
		{
            $driver = 'X3CMS\\X4'.X4Core_core::$db[$name]['db_type'].'_driver';
            self::$instances[$name] = new $driver($name);
		}
		return self::$instances[$name];
	}

	/**
	 * Simple connect method to get the database queries up and running
	 */
	abstract function connect(): void;

	/**
	 * A primitive debug system
	 */
	abstract function print_error(string $sql, string $msg): void;

	/**
	 * Runs a query and returns the result
	 */
	abstract public function query(string $sql): mixed;

	/**
	 * Runs a query and returns the first result row
	 */
	abstract public function query_row(string $sql): stdClass|false;

	/**
	 * Runs a query and returns the first value
	 */
	abstract public function query_var(string $sql): mixed;

	/**
	 * Compiles an exec query and runs it
	 */
	abstract public function single_exec(string $sql): array;

	/**
	 * Compiles an array of exec query and runs it
	 */
	abstract public function multi_exec(array $sql): array;

	/**
	 * Escapes a value for a query
	 */
	abstract public function escape(string $value): string;

	/**
	 * Returns the last query run.
	 */
	public function last_query() : string
	{
	   return $this->latest_query;
	}

	/**
	 * close db connection
	 */
	public function close(): void
	{
		$this->link = null;
	}
}
