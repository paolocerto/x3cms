<?php
namespace X3CMS;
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
 * Minimal dependency injection container
 *
 * Supports:
 *   - bind()      — register a factory closure (new instance each call)
 *   - singleton() — register a factory closure that is resolved only once
 *   - instance()  — register a pre-built object as a singleton
 *   - make()      — resolve a binding, or auto-wire via Reflection as fallback
 *   - has()       — check whether a binding exists
 *
 * Usage in controllers:
 *   $model = $this->container->make(MyModel::class);
 *
 * Usage in tests:
 *   $container->instance(MyModel::class, new MyModel('table', 'default', '', $stubDb));
 *
 * @package X4WEBAPP
 */
class X4Container_core
{
    /**
     * Registered factory closures  [ abstract => Closure ]
     */
    private array $bindings = [];

    /**
     * Registered singleton factories  [ abstract => Closure ]
     */
    private array $singletonBindings = [];

    /**
     * Resolved singleton instances  [ abstract => object ]
     */
    private array $instances = [];

    // -------------------------------------------------------------------------
    // Registration
    // -------------------------------------------------------------------------

    /**
     * Register a factory closure (new instance on every make() call).
     *
     * @param  string   $abstract  Class name or arbitrary key
     * @param  \Closure $factory   Receives the container as its only argument
     */
    public function bind(string $abstract, \Closure $factory): static
    {
        $this->bindings[$abstract] = $factory;
        return $this;
    }

    /**
     * Register a factory closure that is resolved only once.
     * Subsequent make() calls return the cached instance.
     *
     * @param  string   $abstract
     * @param  \Closure $factory  Receives the container as its only argument
     */
    public function singleton(string $abstract, \Closure $factory): static
    {
        $this->singletonBindings[$abstract] = $factory;
        return $this;
    }

    /**
     * Register an already-constructed object as a singleton.
     * Useful in tests to inject mocks / stubs directly.
     *
     * @param  string $abstract
     * @param  object $object
     */
    public function instance(string $abstract, object $object): static
    {
        $this->instances[$abstract] = $object;
        return $this;
    }

    // -------------------------------------------------------------------------
    // Resolution
    // -------------------------------------------------------------------------

    /**
     * Resolve the given abstract with a specific DB driver injected.
     * Equivalent to new Model($db) but goes through the container so tests
     * can still override via instance().
     *
     * Usage:
     *   $mod = $this->container->makeWithDb(Log_model::class, $this->site->data->db);
     *
     * @param  string $abstract
     * @param  mixed  $db        Driver instance to pass as constructor arg
     * @return object
     */
    public function makeWithDb(string $abstract, mixed $db): object
    {
        // Allow tests to override with a pre-built instance as usual
        if (isset($this->instances[$abstract]))
        {
            return $this->instances[$abstract];
        }

        if (!class_exists($abstract))
        {
            throw new \RuntimeException("X4Container: cannot resolve [{$abstract}] — class not found.");
        }

        return new $abstract($db);
    }

    /**
     * Resolve the given abstract.
     *
     * Resolution order:
     *   1. Pre-built instance (instance() / previously resolved singleton)
     *   2. Singleton factory
     *   3. Transient factory (bind())
     *   4. Auto-wire via ReflectionClass (no-arg or all-defaulted constructor)
     *
     * @param  string $abstract
     * @param  array  $params   Extra constructor args passed after the container
     *                          (only used in auto-wire path)
     * @return object
     * @throws \RuntimeException if the class cannot be resolved
     */
    public function make(string $abstract, array $params = []): object
    {
        // 1. Already-resolved singleton or pre-bound instance
        if (isset($this->instances[$abstract]))
        {
            return $this->instances[$abstract];
        }

        // 2. Singleton factory (resolve once and cache)
        if (isset($this->singletonBindings[$abstract]))
        {
            $instance = ($this->singletonBindings[$abstract])($this);
            $this->instances[$abstract] = $instance;
            unset($this->singletonBindings[$abstract]);
            return $instance;
        }

        // 3. Transient factory
        if (isset($this->bindings[$abstract]))
        {
            return ($this->bindings[$abstract])($this);
        }

        // 4. Auto-wire fallback: try to instantiate the class directly
        return $this->build($abstract, $params);
    }

    /**
     * Check whether a binding / instance exists for the given abstract.
     */
    public function has(string $abstract): bool
    {
        return isset($this->instances[$abstract])
            || isset($this->singletonBindings[$abstract])
            || isset($this->bindings[$abstract]);
    }

    /**
     * Forget a cached singleton instance (useful in tests between runs).
     */
    public function forgetInstance(string $abstract): static
    {
        unset($this->instances[$abstract]);
        return $this;
    }

    // -------------------------------------------------------------------------
    // Internal
    // -------------------------------------------------------------------------

    /**
     * Attempt to auto-wire a class by inspecting its constructor via Reflection.
     * Only works when constructor parameters either have type-hints registered in
     * the container or have default values.
     *
     * @throws \RuntimeException
     */
    private function build(string $abstract, array $params = []): object
    {
        if (!class_exists($abstract))
        {
            throw new \RuntimeException("X4Container: cannot resolve [{$abstract}] — class not found and no binding registered.");
        }

        $ref = new \ReflectionClass($abstract);

        if (!$ref->isInstantiable())
        {
            throw new \RuntimeException("X4Container: [{$abstract}] is not instantiable (abstract or interface).");
        }

        $constructor = $ref->getConstructor();

        if ($constructor === null || $constructor->getNumberOfParameters() === 0)
        {
            return $ref->newInstance();
        }

        $args = [];
        foreach ($constructor->getParameters() as $param)
        {
            $type = $param->getType();

            if ($type && !$type->isBuiltin())
            {
                $typeName = $type->getName();
                if ($this->has($typeName))
                {
                    $args[] = $this->make($typeName);
                    continue;
                }
            }

            if ($param->isDefaultValueAvailable())
            {
                $args[] = $param->getDefaultValue();
                continue;
            }

            // Check extra params array (positional override)
            if (array_key_exists($param->getPosition(), $params))
            {
                $args[] = $params[$param->getPosition()];
                continue;
            }

            throw new \RuntimeException(
                "X4Container: cannot auto-wire [{$abstract}] — parameter \${$param->getName()} has no binding and no default."
            );
        }

        return $ref->newInstanceArgs($args);
    }
}
