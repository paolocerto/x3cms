<?php
use X3CMS\Area_model;
use X3CMS\X3db_driver;

/**
 * X4StubDb — a in-memory test double for X3db_driver.
 *
 * Usage
 * -----
 *   $stub = new X4StubDb();
 *
 *   // Prime single-row responses by SQL keyword or exact match:
 *   $stub->addRowResponse((object)['id' => 1, 'name' => 'admin']);
 *   $stub->addRowsResponse([(object)['id' => 1], (object)['id' => 2]]);
 *   $stub->addVarResponse('admin');
 *   $stub->addExecResponse(7, 1);   // lastInsertId=7, affectedRows=1
 *
 *   // Pass to any model:
 *   $model = new Area_model('default', 'default', '', $stub);
 *
 *   // Assert what SQL was executed:
 *   $this->assertStringContainsString('SELECT', $stub->lastQuery());
 *   $this->assertCount(3, $stub->queries());
 *
 * Responses are consumed in FIFO order per method type.
 * If the queue is empty, sensible empty defaults are returned.
 */
class X4StubDb extends X3db_driver
{
    /** @var string[] All SQL strings in execution order */
    private array $queryLog = [];

    /** @var list<array<object>> Queue for query() (returns array of objects) */
    private array $rowsQueue = [];

    /** @var list<object|false> Queue for query_row() */
    private array $rowQueue = [];

    /** @var list<mixed> Queue for query_var() */
    private array $varQueue = [];

    /** @var list<array{int,int}> Queue for single_exec() → [lastInsertId, affectedRows] */
    private array $execQueue = [];

    // -------------------------------------------------------------------------
    // Queue priming
    // -------------------------------------------------------------------------

    /** Prime the next query() call to return an array of rows */
    public function addRowsResponse(array $rows): static
    {
        $this->rowsQueue[] = $rows;
        return $this;
    }

    /** Prime the next query_row() call to return an object (or false) */
    public function addRowResponse(object|false $row): static
    {
        $this->rowQueue[] = $row;
        return $this;
    }

    /** Prime the next query_var() call to return a scalar (or false) */
    public function addVarResponse(mixed $value): static
    {
        $this->varQueue[] = $value;
        return $this;
    }

    /**
     * Prime the next single_exec() call.
     *
     * @param int $lastInsertId  Simulated PDO::lastInsertId()
     * @param int $affectedRows  Simulated rowCount()
     */
    public function addExecResponse(int $lastInsertId = 0, int $affectedRows = 1): static
    {
        $this->execQueue[] = [$lastInsertId, $affectedRows];
        return $this;
    }

    // -------------------------------------------------------------------------
    // Inspection
    // -------------------------------------------------------------------------

    /** All SQL strings executed so far */
    public function queries(): array
    {
        return $this->queryLog;
    }

    /** The most recent SQL string, or '' if nothing was run yet */
    public function lastQuery(): string
    {
        return $this->queryLog ? end($this->queryLog) : '';
    }

    /** Reset all queues and the query log */
    public function reset(): static
    {
        $this->queryLog = $this->rowsQueue = $this->rowQueue = $this->varQueue = $this->execQueue = [];
        return $this;
    }

    // -------------------------------------------------------------------------
    // X3db_driver abstract method implementations
    // -------------------------------------------------------------------------

    public function connect(): void
    {
        // No real connection in tests
    }

    public function print_error(string $sql, string $msg): void
    {
        // Stub: silently record; tests assert via queries() if needed
        $this->log("ERROR:{$msg}|SQL:{$sql}");
    }

    /** Returns an array of stdClass rows (or empty array if queue is exhausted) */
    public function query(string $sql): array
    {
        $this->log($sql);
        return array_shift($this->rowsQueue) ?? [];
    }

    /** Returns a single stdClass row, or false */
    public function query_row(string $sql): stdClass|false
    {
        $this->log($sql);
        if (!empty($this->rowQueue)) {
            return array_shift($this->rowQueue);
        }
        return false;
    }

    /** Returns a scalar value, or false */
    public function query_var(string $sql): mixed
    {
        $this->log($sql);
        return array_shift($this->varQueue) ?? false;
    }

    /**
     * Returns [lastInsertId, affectedRows].
     * Default: [0, 0] when queue is empty.
     */
    public function single_exec(string $sql = '', string $action = ''): array
    {
        $this->log($sql);
        return array_shift($this->execQueue) ?? [0, 0];
    }

    /** Returns an array of [lastInsertId, affectedRows] pairs */
    public function multi_exec(array $sql): array
    {
        $results = [];
        foreach ($sql as $s) {
            $results[] = $this->single_exec($s);
        }
        return $results;
    }

    /**
     * Safe escape — for the stub we use addslashes so SQL built by
     * the model still contains the value in a recognisable form.
     */
    public function escape($value): string
    {
        return addslashes((string) $value);
    }

    // -------------------------------------------------------------------------
    // Internal
    // -------------------------------------------------------------------------

    private function log(string $sql): void
    {
        $this->queryLog[] = $sql;
        $this->latest_query = $sql;
        self::$queries++;
    }
}
