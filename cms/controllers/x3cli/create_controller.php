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
 * Controller for CLI
 *
 * @package X3CMS
 */
class Create_controller extends X4Cms_controller
{
	/**
	 * Constructor
	 */
	public function __construct(X4Container_core $container)
	{
		parent::__construct($container);
	}

	/**
	 * default method
	 */
	public function _default() : void
	{
	    // Error message
		echo NL.
		    'WARNING: The create command require three parameters:'.NL.
		    ' - type of object (controller, model, view, dictionary or mvc (that means model + view + controller + dictionary))'.NL.
		    ' - area (area name)'.NL.
		    ' - name (name for the object)'.NL.
		    ' Example: php x3 create controller public "foo bar"'.NL;
	}

	/**
	 * Create controller
	 */
	public function controller(string $area, string $name) : void
	{
	    // get the final name
	    $name = X4Utils_helper::slugify($name, true, true);

	    // check if the object already exists
        if (file_exists(APATH.'controllers/'.$area.'/'.$name.'_controller.php'))
        {
            // print an error message
	        echo NL.'WARNING: A file named '.$name.'_controller.php already exists in '.APATH.'controllers/'.$area.'/'.NL;
        }
	    else
	    {
	        // create the controller
	        $mod = $this->container->make(X3cli_model::class);
	        $res = $mod->create_controller($area, $name);

            if ($res)
            {
                echo NL.'The controller '.$name.' was created successfully!'.NL;

                if ($area == 'admin')
                {
                    // create form
                    $res = $mod->create_form($area, $name);

                    if ($res)
                    {
                        echo NL.'Also the form '.$name.' was created successfully!'.NL;
                    }
                    else
                    {
                        echo NL.'WARNING: an error occurred'.NL.'Please, check for write permissions on the folder '.APATH.'forms/'.$area.NL;
                    }
                }
            }
            else
            {
                echo NL.'WARNING: an error occurred'.NL.'Please, check for write permissions on the folder '.APATH.'controllers/'.$area.NL;
            }
	    }
	}

	/**
	 * Create model
	 */
	public function model(string $area, string $name) : void
	{
	    // get the final name
	    $name = X4Utils_helper::slugify($name, true, true);

	    // check if the object already exists
	    if (file_exists(APATH.'models/'.$name.'_model.php'))
        {
            // print an error message
	        echo NL.
                'WARNING: A file named '.$name.'_model.php already exists in '.APATH.'models/'.NL;
        }
        else
        {
            // create the model
            $mod = $this->container->make(X3cli_model::class);
	        $res = $mod->create_model($area, $name);

            if ($res)
            {
                echo NL.'The model '.$name.' was created successfully!'.NL;
            }
            else
            {
                echo NL.'WARNING: an error occurred'.NL.'Please, check for write permissions on the folder '.APATH.'models/'.NL;
            }
        }
	}

	/**
	 * Create view
	 */
	public function view(string $area, string $name) : void
	{
	    // get the final name
	    $name = X4Utils_helper::slugify($name, true, true);

	    // check if the object already exists
        if (file_exists(APATH.'views/'.$area.'/'.$name.'_view.php'))
        {
            // print an error message
	        echo NL.
                'WARNING: A file named '.$name.'_view.php already exists in '.APATH.'views/'.$area.'/'.NL;
        }
	    else
	    {
	        // create the view
	        $mod = $this->container->make(X3cli_model::class);
	        $res = $mod->create_view($area, $name);

            if ($res)
            {
                echo NL.'The view '.$name.' was created successfully!'.NL;
            }
            else
            {
                echo NL.'WARNING: an error occurred'.NL.'Please, check for write permissions on the folder '.APATH.'views/'.$area.'/'.NL;
            }
	    }
	}

	/**
	 * Create a basic dictionary
	 */
	public function dictionary(string $area, string $name) : void
	{
	    if ($area == 'admin')
	    {
            // get the final name
            $name = X4Utils_helper::slugify($name, true, true);

            // create the dictionary section
            $mod = $this->container->make(X3cli_model::class);
            $res = $mod->create_dictionary($area, $name);

            if (!is_null($res))
            {
                echo NL.'The dictionary section "'.$name.'" was created successfully!'.NL;
            }
            else
            {
                echo NL.'WARNING: an error occurred'.NL;
            }
        }
        else
        {
            // dictionary is available only for admin area
            echo NL.'WARNING: you can create dictionary section only for the "admin" area'.NL;
        }
	}

	/**
	 * Create mvc (controller + model + view + dictionary)
	 */
	public function mvc(string $area, string $name) : void
	{
	    $this->controller($area, $name);
	    $this->model($area, $name);
	    $this->view($area, $name);
	    if ($area == 'admin')
	    {
	        $this->dictionary($area, $name);
	    }
	}
}
