<?php
/**
 * Unit tests for X4Container_core.
 *
 * No database, no HTTP, no Docker needed.
 *
 * @group unit
 */

use PHPUnit\Framework\TestCase;
use X3CMS\X4Container_core;

class ContainerTest extends TestCase
{
    private X4Container_core $c;

    protected function setUp(): void
    {
        $this->c = new X4Container_core();
    }

    // -------------------------------------------------------------------------
    // bind() — transient factory
    // -------------------------------------------------------------------------

    public function testBindReturnsNewInstanceEachCall(): void
    {
        $this->c->bind('counter', fn($c) => new stdClass());

        $a = $this->c->make('counter');
        $b = $this->c->make('counter');

        $this->assertNotSame($a, $b, 'bind() must return a new instance each call');
    }

    // -------------------------------------------------------------------------
    // singleton()
    // -------------------------------------------------------------------------

    public function testSingletonReturnsSameInstanceEveryCall(): void
    {
        $this->c->singleton('shared', fn($c) => new stdClass());

        $a = $this->c->make('shared');
        $b = $this->c->make('shared');

        $this->assertSame($a, $b, 'singleton() must return the same instance');
    }

    public function testSingletonFactoryIsCalledOnce(): void
    {
        $callCount = 0;
        $this->c->singleton('once', function($c) use (&$callCount) {
            $callCount++;
            return new stdClass();
        });

        $this->c->make('once');
        $this->c->make('once');
        $this->c->make('once');

        $this->assertSame(1, $callCount, 'Singleton factory must be called exactly once');
    }

    // -------------------------------------------------------------------------
    // instance()
    // -------------------------------------------------------------------------

    public function testInstanceReturnsPreBuiltObject(): void
    {
        $obj = new stdClass();
        $obj->tag = 'prebuilt';

        $this->c->instance('pre', $obj);

        $this->assertSame($obj, $this->c->make('pre'));
        $this->assertSame('prebuilt', $this->c->make('pre')->tag);
    }

    // -------------------------------------------------------------------------
    // has()
    // -------------------------------------------------------------------------

    public function testHasReturnsTrueForRegisteredBindings(): void
    {
        $this->c->bind('a', fn($c) => new stdClass());
        $this->c->singleton('b', fn($c) => new stdClass());
        $this->c->instance('c', new stdClass());

        $this->assertTrue($this->c->has('a'));
        $this->assertTrue($this->c->has('b'));
        $this->assertTrue($this->c->has('c'));
        $this->assertFalse($this->c->has('no_such_key'));
    }

    // -------------------------------------------------------------------------
    // forgetInstance()
    // -------------------------------------------------------------------------

    public function testForgetInstanceAllowsRebinding(): void
    {
        $first = new stdClass();
        $first->v = 1;
        $this->c->instance('obj', $first);

        $this->assertSame(1, $this->c->make('obj')->v);

        $this->c->forgetInstance('obj');

        $second = new stdClass();
        $second->v = 2;
        $this->c->instance('obj', $second);

        $this->assertSame(2, $this->c->make('obj')->v, 'After forgetInstance a new instance can be registered');
    }

    // -------------------------------------------------------------------------
    // Auto-wire fallback (no binding registered)
    // -------------------------------------------------------------------------

    public function testMakeAutoWiresNoArgClass(): void
    {
        // stdClass has no constructor parameters — container should instantiate it
        $obj = $this->c->make(stdClass::class);
        $this->assertInstanceOf(stdClass::class, $obj);
    }

    public function testMakeThrowsForUnresolvableClass(): void
    {
        $this->expectException(RuntimeException::class);
        $this->c->make('NoSuchClass_ThatDoesNotExist');
    }

    // -------------------------------------------------------------------------
    // Container is passed to factory closures
    // -------------------------------------------------------------------------

    public function testFactoryReceivesContainerAsArgument(): void
    {
        $receivedContainer = null;

        $this->c->bind('spy', function($c) use (&$receivedContainer) {
            $receivedContainer = $c;
            return new stdClass();
        });

        $this->c->make('spy');

        $this->assertSame($this->c, $receivedContainer, 'Factory closure must receive the container as its argument');
    }

    // -------------------------------------------------------------------------
    // Resolution order: instance > singleton > bind > auto-wire
    // -------------------------------------------------------------------------

    public function testInstanceTakesPriorityOverSingleton(): void
    {
        $expected = new stdClass();
        $expected->source = 'instance';

        $this->c->singleton('priority', fn($c) => (object)['source' => 'singleton']);
        $this->c->instance('priority', $expected);

        $resolved = $this->c->make('priority');
        $this->assertSame('instance', $resolved->source);
    }
}
