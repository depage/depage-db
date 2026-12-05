<?php

require_once(__DIR__ . '/../SqlParser.php');
require_once(__DIR__ . '/../Schema.php');
require_once(__DIR__ . '/../Pdo.php');
require_once(__DIR__ . '/../Exceptions/SchemaException.php');
require_once(__DIR__ . '/../Exceptions/PdoException.php');

/**
 * PDO test double.
 *
 * Records every query and throws a PDOException for the query that is
 * configured as "queryFail", so that the fallback paths of
 * Depage\Db\Schema can be tested without touching the database.
 */
class PDOTestClass extends PDO
{
    public $queryFail = '';

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        if ($query == $this->queryFail) {
            throw new PDOException();
        }

        return parent::query($query, $fetchMode, ...$fetchModeArgs);
    }
}

/**
 * Returns the given test configuration entry.
 *
 * An environment variable of the same name wins over the <var> entry in
 * Tests/PhpUnit.xml, so the suite can be pointed at a different database
 * server without editing any file, e.g. in CI:
 *
 *     DB_DSN="mysql:host=127.0.0.1;dbname=test_db" \
 *     DB_USER="test_db_user" \
 *     DB_PASSWD="test_db_password" \
 *     vendor/bin/phpunit --configuration Tests/PhpUnit.xml
 */
function depage_test_setting(string $name): string
{
    $value = getenv($name);

    if ($value !== false) {
        return $value;
    }

    return $GLOBALS[$name];
}

/**
 * Base class for the test cases that need a database connection.
 *
 * The connection is configured in Tests/PhpUnit.xml, the credentials are
 * read from the $GLOBALS that PHPUnit fills from the <var> entries.
 *
 * Environment variables take precedence over the defaults from
 * PhpUnit.xml, see depage_test_setting().
 */
abstract class DepageTests_DatabaseTestCase extends PHPUnit\Framework\TestCase
{
    protected ?PDOTestClass $pdo = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pdo = new PDOTestClass(
            depage_test_setting('DB_DSN'),
            depage_test_setting('DB_USER'),
            depage_test_setting('DB_PASSWD'),
        );
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    }

    protected function tearDown(): void
    {
        $this->pdo = null;

        parent::tearDown();
    }

    /**
     * Drops the table if it exists. Tables might not exist, so the
     * exception is caught.
     */
    protected function dropTable(string $tableName): void
    {
        try {
            $this->pdo->exec('DROP TABLE ' . $tableName);
        } catch (PDOException $expected) {
        }
    }
}

/* vim:set ft=php sw=4 sts=4 fdm=marker et : */