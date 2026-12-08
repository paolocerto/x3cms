<?php
namespace X3CMS;
use stdClass;
use PDO;
use PDOException;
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
 * Manage PostgreSQL Db connection and queries
 * Uses PDO (pdo_pgsql extension required)
 *
 * Configuration keys (same as mysql driver):
 *   db_type  => 'pgsql'
 *   db_host  => 'localhost'
 *   db_port  => 5432          (optional, default 5432)
 *   db_name  => 'mydb'
 *   db_user  => 'myuser'
 *   db_pass  => 'mypass'
 *   charset  => 'UTF8'        (optional, default UTF8)
 *
 * Notable differences from X4mysql_driver:
 *   - DSN uses pgsql: scheme; no socket support (use pg_host/pgbouncer instead)
 *   - Charset is applied via SET client_encoding after connect
 *   - query_row() uses LIMIT 1 (not MySQL's LIMIT 0,1)
 *   - single_exec('insert') calls lastInsertId() without sequence argument;
 *     PDO_PGSQL translates this to SELECT LASTVAL() internally
 *   - optimize() runs VACUUM ANALYZE on each user table instead of OPTIMIZE TABLE
 *
 * @package		X4WEBAPP
 */
final class X4pgsql_driver extends X3db_driver
{
	/** @var bool Switcher for NoSQL compatibility flag */
	public $sql = true;

	/**
	 * Sets up the database configuration.
	 */
	public function __construct(string $name = 'default')
	{
		if (isset(X4Core_core::$db[$name]))
		{
			$this->name = $name;
			$cfg  = X4Core_core::$db[$name];
			$host = $cfg['db_host'] ?? 'localhost';
			$port = $cfg['db_port'] ?? 5432;
			$db   = $cfg['db_name'];
			$this->dsn = "pgsql:host={$host};port={$port};dbname={$db}";
		}
	}

	/**
	 * Opens a PDO connection to PostgreSQL.
	 */
	public function connect(): void
	{
		if (!is_object($this->link))
		{
			$cfg     = X4Core_core::$db[$this->name];
			// Normalise MySQL-style charset names to PostgreSQL equivalents
			$charset = strtolower($cfg['charset'] ?? 'utf8');
			if ($charset === 'utf8mb4') { $charset = 'UTF8'; }
			else { $charset = strtoupper($charset); }

			try
			{
				$this->link = new PDO(
					$this->dsn,
					$cfg['db_user'],
					$cfg['db_pass'],
					[PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
				);
				// Set client encoding (equivalent of MySQL's SET NAMES)
				$this->link->exec("SET client_encoding TO '{$charset}'");

				self::instance($this->name);
			}
			catch (PDOException $e)
			{
				echo '<h1>Error establishing a database connection!</h1>';
				die($e->getMessage());
			}
		}
	}

	/**
	 * Outputs a formatted SQL/DB error.
	 */
	public function print_error(string $sql, string $msg): void
	{
		echo '<h1>SQL/DB Error</h1><blockquote><b>SQL: ' . $sql . '</b><br /><br />ERROR: ' . $msg . '</blockquote><br /><br />';
	}

	/**
	 * Runs a SELECT query and returns all rows as an array of stdClass objects.
	 *
	 * @return array<stdClass>
	 */
	public function query(string $sql): mixed
	{
		if (empty($sql))
		{
			return [];
		}

		$this->link || $this->connect();
		$this->latest_query = $sql;
		$res = [];

		try
		{
			$sth = $this->link->prepare($sql);
			$sth->execute();
			$sth->setFetchMode(PDO::FETCH_OBJ);
			$res = $sth->fetchAll();
			$sth = null;
		}
		catch (PDOException $e)
		{
			if (DEBUG)
			{
				$this->print_error($sql, $e->getMessage());
				die;
			}
		}

		self::$queries++;
		return $res;
	}

	/**
	 * Runs a SELECT query and returns the first row, or false.
	 * Appends LIMIT 1 automatically if not already present.
	 */
	public function query_row(string $sql): stdClass|false
	{
		if (empty($sql))
		{
			return false;
		}

		$this->link || $this->connect();
		$this->latest_query = $sql;

		// PostgreSQL uses LIMIT 1 (not MySQL's LIMIT 0,1)
		if (stripos($sql, 'LIMIT') === false)
		{
			$sql .= ' LIMIT 1';
		}

		$res = false;
		try
		{
			$sth = $this->link->prepare($sql);
			$sth->execute();
			$sth->setFetchMode(PDO::FETCH_OBJ);
			$res = $sth->fetch();
			$sth->closeCursor();
		}
		catch (PDOException $e)
		{
			if (DEBUG)
			{
				$this->print_error($sql, $e->getMessage());
				die;
			}
		}

		self::$queries++;
		return $res;
	}

	/**
	 * Runs a SELECT query and returns the first column of the first row.
	 */
	public function query_var(string $sql): mixed
	{
		if (empty($sql))
		{
			return false;
		}

		$this->link || $this->connect();
		$this->latest_query = $sql;
		$res = false;

		try
		{
			$sth = $this->link->prepare($sql);
			$sth->execute();
			$res = $sth->fetchColumn();
			$sth->closeCursor();
		}
		catch (PDOException $e)
		{
			if (DEBUG)
			{
				$this->print_error($sql, $e->getMessage());
				die;
			}
		}

		self::$queries++;
		return $res;
	}

	/**
	 * Executes a single DML statement and returns [lastInsertId, affectedRows].
	 *
	 * For INSERT with $action='insert', PDO_PGSQL's lastInsertId() (no args)
	 * maps to SELECT LASTVAL(), which returns the last sequence value used in
	 * the current session — works correctly for SERIAL / GENERATED columns.
	 */
	public function single_exec(string $sql = '', string $action = ''): array
	{
		if (empty($sql))
		{
			return [0, 0];
		}

		$this->link || $this->connect();
		$this->latest_query = $sql;

		try
		{
			$res = (int) $this->link->exec($sql);

			switch ($action)
			{
				case 'insert':
					// lastInsertId() without a sequence name calls SELECT LASTVAL()
					$last_id = (int) $this->link->lastInsertId();
					$result  = [$last_id, $res];
					break;
				case 'update':
				case 'delete':
					$result = [0, $res];
					break;
				default:
					$result = [1, $res];
					break;
			}
		}
		catch (PDOException $e)
		{
			if (DEBUG)
			{
				$this->print_error($sql, $e->getMessage());
				die;
			}
			$result = [0, 0];
		}

		self::$queries++;
		return $result;
	}

	/**
	 * Executes an array of DML statements inside a transaction.
	 * Returns [0, total_affected_rows].
	 */
	public function multi_exec(array $sql): array
	{
		$result = [0, 0];
		if (empty($sql))
		{
			return $result;
		}

		$this->link || $this->connect();
		$this->link->beginTransaction();

		try
		{
			$res = 0;
			foreach ($sql as $q)
			{
				$this->latest_query = $q;
				self::$queries++;
				$tmp = $this->link->exec($q);
				if ($tmp !== false)
				{
					$res += $tmp;
				}
				elseif (DEBUG)
				{
					print_r($this->link->errorInfo());
					die;
				}
			}

			if ($this->link->inTransaction())
			{
				$this->link->commit();
			}
			$result = [0, $res];
		}
		catch (PDOException $e)
		{
			if ($this->link->inTransaction())
			{
				$this->link->rollBack();
			}
			if (DEBUG)
			{
				$this->print_error($this->latest_query, $e->getMessage());
				die;
			}
		}

		return $result;
	}

	/**
	 * Returns a safely quoted string value.
	 * PDO::quote() in pdo_pgsql uses PostgreSQL's E'...' quoting when needed.
	 */
	public function escape(string $value): string
	{
		$value = trim($value);
		$this->link || $this->connect();
		return $this->link->quote($value);
	}

	/**
	 * Runs VACUUM ANALYZE on all user tables (PostgreSQL equivalent of OPTIMIZE TABLE).
	 * Note: VACUUM cannot run inside a transaction, so we execute each statement
	 * independently outside any transaction block.
	 *
	 * @return array [0, count_of_tables_analyzed]
	 */
	public function optimize(): array
	{
		$this->link || $this->connect();

		// Fetch user table names from the information schema
		$tables = $this->query(
			"SELECT tablename AS name
			 FROM pg_catalog.pg_tables
			 WHERE schemaname = 'public'
			 ORDER BY tablename"
		);

		$count = 0;
		foreach ($tables as $t)
		{
			try
			{
				// VACUUM cannot run inside a transaction block
				$this->link->exec('VACUUM ANALYZE ' . $t->name);
				$count++;
			}
			catch (PDOException $e)
			{
				if (DEBUG)
				{
					$this->print_error('VACUUM ANALYZE ' . $t->name, $e->getMessage());
				}
			}
		}

		return [0, $count];
	}

	/**
	 * Returns the value of a PDO connection attribute.
	 */
	public function get_attribute(string $attr): string
	{
		$this->link || $this->connect();
		return $this->link->getAttribute(constant('PDO::ATTR_' . $attr));
	}
}
