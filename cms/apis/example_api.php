<?php
namespace X3CMS;
defined('ROOT') or die('No direct script access.');
/**
 * X3 CMS - A smart Content Management System
 *
 * @author		Paolo Certo
 * @copyright		(c) CBlu.net di Paolo Certo
 * @license		https://www.gnu.org/licenses/gpl-3.0.html
 * @package		X3CMS
 */

/**
 * API class
 * Here a very simple implementation
 * - Basic hello world
 * - Four cases GET, POST, PUT, DELETE (with protected require authorization)
 *
 */
class Example
{
    /**
     * Required by restler
     */
    public $restler;

	/**
	 * Model to use
	 */
	private $mod;

	/**
	 * Fields to use
	 */
	private $fields = array('lang', 'name', 'title', 'description');

	/**
	 * Constructor
	 */
	function __construct()
	{
		// set the model to use
		$this->mod = new Area_model();
	}

	/**
	 * Basic hello world example
	 * URL to call http://localhost/x3cms/api/example/hello/foo
	 */
	function hello($to = 'world') : string
	{
		return "Hello $to!";
	}

	/**
	 * GET
	 * XML format URL to call http://localhost/x3cms/api/example.xml
	 * XML format URL to call http://localhost/x3cms/api/example/2.xml
	 * JSON format URL to call http://localhost/x3cms/api/example.json
	 * JSON format URL to call http://localhost/x3cms/api/example/2.json
	 */
	public function get($id = NULL): mixed
	{
		return is_null($id)
			? $this->mod->get_all()
			: $this->mod->get_by_id($id);
	}

	/**
	 * POST
	 * set as protected so need authorization
	 */
	protected function post($request_data = NULL): mixed
	{
		return $this->mod->insert($this->_validate($request_data));
	}

	/**
	 * PUT
	 * set as protected so need authorization
	 */
	protected function put($id = NULL, $request_data = NULL): mixed
	{
		return $this->mod->update($id, $this->_validate($request_data));
	}

	/**
	 * DELETE
	 * set as protected so need authorization
	 */
	protected function delete($id = NULL): mixed
	{
		return $this->mod->delete($id);
	}

	/**
	 * Simple validation
	 */
	private function _validate($data) : array
	{
		$a = [];
		foreach ($this->fields as $i)
		{
			//you may also vaildate the data here
			if (!isset($data[$i]))
            {
				throw new RestException(417,"$i field missing");
            }
			$a[$i] = $data[$i];
		}

		return $a;
	}
}

/**
 * Example of simple authorization
 * just for a test
 * URL to call http://localhost/x3cms/api/example?key=my_secret
 *
 * /
class SimpleAuth implements iAuthenticate
{
	/**
	 * The secret key
	 * /
	const KEY = null;	// 'my_secret';

	/**
	 * Check the key
	 * Required method
	 * /
	function __isAuthenticated()
	{
		return isset($_GET['key']) && !is_null(SimpleAuth::KEY) && $_GET['key']==SimpleAuth::KEY ? TRUE : FALSE;
	}

	/**
	 * Return the key
	 * /
	function key()
	{
		return SimpleAuth::KEY;
	}
}
*/
