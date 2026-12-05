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
 * Reports an unreachable test database with the settings that were tried.
 *
 * This library is the database layer, so unlike the other depage packages it
 * has no fallback: every test needs a connection and a missing one is a
 * failure, not a skip. The plain PDO exception only reports the dsn string,
 * so the surrounding context is added here to make a misconfigured run easy
 * to diagnose.
 */
function depage_test_database_unreachable(string $dsn): \RuntimeException
{
    return new \RuntimeException(
        "the test database is not reachable.\n"
        . "DB_DSN=" . $dsn . "\n"
        . "DB_USER=" . depage_test_setting('DB_USER') . "\n"
        . "\n"
        . "Every test in this package needs a database. Point the suite at one\n"
        . "by setting the environment variables, or start one locally:\n"
        . "\n"
        . "    docker run --name depage-db-test -e MYSQL_DATABASE=test_db \\\n"
        . "        -e MYSQL_USER=test_db_user -e MYSQL_PASSWORD=test_db_password \\\n"
        . "        -e MYSQL_ROOT_PASSWORD=root -p 3306:3306 -d mariadb:11\n"
        . "\n"
        . "See Docs/Testing.md for the details."
    );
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

        $dsn = depage_test_setting('DB_DSN');

        try {
            $this->pdo = new PDOTestClass(
                $dsn,
                depage_test_setting('DB_USER'),
                depage_test_setting('DB_PASSWD'),
            );
        } catch (\PDOException $e) {
            throw depage_test_database_unreachable($dsn);
        }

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