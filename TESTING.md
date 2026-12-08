# X3 CMS — Testing Guide

## Prerequisites

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (or Docker Engine + Compose v2)
- `make`
- Nothing else — PHP and Composer run inside the containers

---

## First-time setup

```bash
make setup
```

This single command builds the PHP image, starts all three containers (app, MySQL, PostgreSQL), installs Composer dependencies, and generates the Composer classmap. It takes a few minutes on a cold machine; subsequent runs are fast.

Once setup completes, load the database schemas:

```bash
make test-schema        # loads MySQL schema into x3cms_test
make test-schema-pgsql  # loads PostgreSQL schema into x3cms_test
```

You only need to run these once, or again after a schema change.

---

## Running tests

### Quick check — unit tests only (no database needed)

```bash
make test
```

Runs the entire `Unit` test suite: helpers, core classes, models (via DB stub), plugins. Fast — no containers other than `app` are used.

### Full suite — unit + integration

```bash
make test-all
```

Runs every test including MySQL integration tests (`@group db`). The `@group pgsql` tests are excluded by default; run them separately with `make test-pgsql`.

### PostgreSQL driver tests

```bash
make test-pgsql
```

Targets only `@group pgsql`. The test manages its own scratch table so `make test-schema-pgsql` is not required beforehand.

### Single file

```bash
make test-file FILE=tests/Unit/Helpers/TextHelperTest.php
```

Useful when working on a specific class and you want fast feedback.

### Watch mode (requires `entr`)

```bash
make test-watch   # brew install entr
```

Re-runs unit tests automatically whenever any `.php` file in `system/`, `cms/`, or `tests/` changes.

---

## Workflow for making changes

### Changing a helper or core class

1. Edit the file under `system/` or `cms/`.
2. Run `make test` — unit tests cover all helpers and most core classes without a database.
3. If the change touches SQL or DB interaction, run `make test-all`.

### Adding a new class

1. Create the file. All classes must start with:
   ```php
   <?php
   namespace X3CMS;
   ```
2. Classes in `system/` or `cms/` are discovered automatically by PSR-4 — no extra step needed.
3. Classes in `plugins/` are discovered by the Composer classmap. After adding a new plugin file, run:
   ```bash
   make autoload
   ```
4. Run `make test` to verify nothing is broken.

### Changing a plugin

1. Edit the plugin file under `plugins/`.
2. Run `make test` — plugin unit tests live in `tests/Unit/Plugins/`.
3. If the plugin has DB queries, run `make test-all`.

### Changing database schema

1. Edit `public/INSTALL/mysql.sql` and `public/INSTALL/pgsql.sql` in sync.
2. Reload the schemas:
   ```bash
   make test-schema
   make test-schema-pgsql
   ```
3. Run `make test-all` and `make test-pgsql`.

---

## Writing new tests

### Unit test (no database)

Create `tests/Unit/<Area>/YourClassTest.php`. The bootstrap file (`tests/bootstrap.php`) is loaded automatically — it defines all constants and requires the helpers, so you can `use X3CMS\YourClass;` directly.

Minimal template:

```php
<?php
use PHPUnit\Framework\TestCase;
use X3CMS\X4Text_helper;

class TextHelperSlugifyTest extends TestCase
{
    public function testLowercasesInput(): void
    {
        $this->assertSame('hello-world', X4Text_helper::slugify('Hello World'));
    }
}
```

Tag with `@group unit` if you want to run it selectively.

### Unit test for a plugin

Same as above, but also `require_once` the plugin file manually since plugins are not required by the bootstrap:

```php
<?php
require_once PATH . 'plugins/x3places/x3places_plugin.php';

use PHPUnit\Framework\TestCase;
use X3CMS\X3places_plugin;

class X3placesTest extends TestCase { ... }
```

### Testing a private/protected method

Use `ReflectionMethod` to bypass visibility:

```php
$plugin = (new ReflectionClass(X3places_plugin::class))->newInstanceWithoutConstructor();
$method = new ReflectionMethod(X3places_plugin::class, 'cleaner');
$method->setAccessible(true);
$result = $method->invoke($plugin, 'Hello World');
```

### Integration test (real database)

Create `tests/Integration/YourModelTest.php` and tag the class with `@group db`. The bootstrap `tests/Integration/bootstrap_db.php` connects to the MySQL test database using the `DB_*` environment variables set in `docker-compose.yml`.

```php
<?php
/**
 * @group db
 */
class YourModelTest extends TestCase
{
    public function testSomething(): void { ... }
}
```

Run with `make test-all` or `make test-db`.

### Testing with a DB stub (no real database)

For model logic that doesn't need a real database, use `X4StubDb`:

```php
require_once PATH . 'tests/Support/X4StubDb.php';
use X3CMS\X4Model_core;

$stub = new X4StubDb();
$stub->addRowsResponse([['id' => 1, 'name' => 'test']]);
X4Model_core::setTestDb($stub);

// ... test model method ...

X4Model_core::setTestDb(null); // teardown
```

---

## Useful commands

| Command | What it does |
|---|---|
| `make setup` | First-time build + install |
| `make up` | Start containers (after first setup) |
| `make down` | Stop containers |
| `make test` | Unit tests only |
| `make test-all` | Full suite (unit + MySQL integration) |
| `make test-pgsql` | PostgreSQL driver tests |
| `make test-file FILE=…` | Single test file |
| `make test-watch` | Auto-rerun unit tests on file change |
| `make autoload` | Rebuild Composer classmap after adding a plugin class |
| `make test-schema` | Reload MySQL schema |
| `make test-schema-pgsql` | Reload PostgreSQL schema |
| `make shell` | Open a bash shell inside the app container |
| `make logs` | Tail container logs |

---

## Test directory structure

```
tests/
├── bootstrap.php            # loaded by phpunit.xml — constants, requires, Composer autoload
├── Support/
│   └── X4StubDb.php         # DB stub for unit tests
├── Unit/
│   ├── Core/                # X4Container_core, X4Model_core, routing
│   ├── Helpers/             # all system helpers
│   ├── Models/              # CMS model logic via DB stub
│   ├── Plugins/             # plugin unit tests
│   └── Security/            # CSRF, SQL injection, eval() regression tests
└── Integration/
    ├── bootstrap_db.php     # MySQL connection bootstrap
    ├── bootstrap_db_pgsql.php
    ├── *ModelTest.php       # @group db — real MySQL queries
    └── PgsqlDriverTest.php  # @group pgsql — real PostgreSQL queries
```
