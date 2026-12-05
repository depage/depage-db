<?php

use Depage\Db\Schema;

// {{{ DatabaseSchemaTestClass
class DatabaseSchemaTestClass extends Schema
{
    public function currentTableVersion($tableName)
    {
        return parent::currentTableVersion($tableName);
    }
}
// }}}

class SchemaDatabaseTest extends DepageTests_DatabaseTestCase
{
    protected DatabaseSchemaTestClass $schema;
    protected string $finalShowCreate;

    // {{{ setUp
    protected function setUp(): void
    {
        parent::setUp();

        $this->schema = new DatabaseSchemaTestClass($this->pdo);
        $this->dropTable('test');

        // the SHOW CREATE TABLE output of MariaDB 11 renders integer
        // defaults without quotes and appends the collation of the
        // character set
        $this->finalShowCreate = "CREATE TABLE `test` (\n" .
        "  `uid` int(10) unsigned NOT NULL DEFAULT 0,\n" .
        "  `pid` int(10) unsigned NOT NULL DEFAULT 0,\n" .
        "  `did` int(10) unsigned NOT NULL DEFAULT 0\n" .
        ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='version 0.2'";
    }
    // }}}
    // {{{ tearDown
    protected function tearDown(): void
    {
        $this->dropTable('test');

        parent::tearDown();
    }
    // }}}
    // {{{ showCreateTestTable
    public function showCreateTestTable()
    {
        $statement = $this->pdo->query('SHOW CREATE TABLE test');
        $statement->execute();
        $row = $statement->fetch();

        return $row['Create Table'];
    }
    // }}}
    // {{{ assertShowCreateEquals
    /**
     * Compares SHOW CREATE TABLE output, ignoring the collation.
     *
     * SHOW CREATE TABLE reports the effective collation of the table,
     * which is inherited from the database or server configuration when
     * the CREATE TABLE does not specify one. MariaDB 11 changed the
     * default collation for utf8mb4 from utf8mb4_general_ci to
     * utf8mb4_uca1400_ai_ci, so the same schema is rendered differently
     * on differently configured servers. The collation is not something
     * the Schema class manages, so it must not break the comparison.
     */
    private function assertShowCreateEquals(string $expected, string $actual): void
    {
        $withoutCollation = fn (string $sql): string => preg_replace('/ COLLATE=\S+/', '', $sql);

        $this->assertEquals($withoutCollation($expected), $withoutCollation($actual));
    }
    // }}}

    // {{{ testCompleteUpdate
    public function testCompleteUpdate()
    {
        $this->schema->loadFile(__DIR__ . '/Fixtures/TestFile.sql');
        $this->schema->update();
        $this->assertShowCreateEquals($this->finalShowCreate, $this->showCreateTestTable());
    }
    // }}}
    // {{{ testIncrementalUpdates
    public function testIncrementalUpdates()
    {
        $this->schema->loadFile(__DIR__ . '/Fixtures/TestFilePart.sql');
        $this->schema->update();

        $firstVersion = "CREATE TABLE `test` (\n" .
        "  `uid` int(10) unsigned NOT NULL DEFAULT 0,\n" .
        "  `pid` int(10) unsigned NOT NULL DEFAULT 0\n" .
        ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='version 0.1'";

        $this->assertShowCreateEquals($firstVersion, $this->showCreateTestTable());

        $this->schema->loadFile(__DIR__ . '/Fixtures/TestFile.sql');
        $this->schema->update();
        $this->assertShowCreateEquals($this->finalShowCreate, $this->showCreateTestTable());
    }
    // }}}
    // {{{ testUpToDate
    public function testUpToDate()
    {
        $this->schema->loadFile(__DIR__ . '/Fixtures/TestFile.sql');
        $this->schema->update();
        $this->assertShowCreateEquals($this->finalShowCreate, $this->showCreateTestTable());

        $this->schema->loadFile(__DIR__ . '/Fixtures/TestFile.sql');
        $this->schema->update();
        $this->assertShowCreateEquals($this->finalShowCreate, $this->showCreateTestTable());
    }
    // }}}
    // {{{ testDryRun
    public function testDryRun()
    {
        $this->schema->loadFile(__DIR__ . '/Fixtures/TestFile.sql');

        $expected = array(
            'CREATE TABLE test ( uid int(10) unsigned NOT NULL DEFAULT \'0\', pid int(10) unsigned NOT NULL DEFAULT \'0\' ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
            'ALTER TABLE test ADD COLUMN did int(10) unsigned NOT NULL DEFAULT \'0\' AFTER pid',
            'ALTER TABLE test COMMENT \'version 0.2\'',
        );

        $this->assertEquals($expected, $this->schema->dryRun());

        $statement = $this->pdo->query('SHOW TABLES LIKE \'test\'');
        $statement->execute();
        $row = $statement->fetch();

        $this->assertFalse($row);
    }
    // }}}

    // {{{ testPDOException
    public function testPDOException()
    {
        // the test double is a plain PDO subclass, so the exception
        // is a raw PDOException (not wrapped in PdoException) and the
        // message is not extended with the failing query.
        // Schema::execute() rewrites the line number to the line of
        // the statement in the schema file
        $expectedMessage =  'SQLSTATE[42000]: Syntax error or access violation: ' .
                            '1064 You have an error in your SQL syntax; ' .
                            'check the manual that corresponds to your MariaDB server version ' .
                            'for the right syntax to use near \'=InnoDB DEFAULT CHARSET=utf8mb4\' at line 7';

        $this->schema->loadFile(__DIR__ . '/Fixtures/TestSyntaxError.sql');

        try {
            $this->schema->update();
        } catch (PDOException $e) {
            $this->assertEquals($expectedMessage, $e->getMessage());
            $this->assertEquals(7, $e->getLine());

            return;
        }

        $this->fail();
    }
    // }}}
    // {{{ testVersionIdentifierMissingException
    public function testVersionIdentifierMissingException()
    {
        $this->expectException('depage\DB\Exceptions\SchemaException');
        $this->expectExceptionMessage('Missing version identifier in table "test".');

        // create table without version comment
        $preparedStatement = $this->pdo->prepare("CREATE TABLE test (uid int(10) unsigned NOT NULL DEFAULT '0') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $preparedStatement->execute();

        // check if it's really there
        $expected = "CREATE TABLE `test` (\n  `uid` int(10) unsigned NOT NULL DEFAULT 0\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
        $this->assertShowCreateEquals($expected, $this->showCreateTestTable());

        // trigger exception
        $this->schema->loadFile(__DIR__ . '/Fixtures/TestFile.sql');
        $this->schema->update();
    }
    // }}}
    // {{{ testCurrentTableVersion
    public function testCurrentTableVersion()
    {
        $this->schema->loadFile(__DIR__ . '/Fixtures/TestFile.sql');
        $this->schema->update();
        $this->assertEquals('version 0.2', $this->schema->currentTableVersion('test'));
    }
    // }}}
    // {{{ testCurrentTableVersionFallback
    public function testCurrentTableVersionFallback()
    {
        $this->pdo->queryFail = 'SELECT TABLE_COMMENT FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME = "test"  AND TABLE_SCHEMA=database() LIMIT 1';
        $this->schema->loadFile(__DIR__ . '/Fixtures/TestFile.sql');
        $this->schema->update();
        $this->assertEquals('version 0.2', $this->schema->currentTableVersion('test'));
    }
    // }}}
    // {{{ testVersionIdentifierMissingFallbackException
    public function testVersionIdentifierMissingFallbackException()
    {
        $this->expectException('depage\DB\Exceptions\SchemaException');
        $this->expectExceptionMessage('Missing version identifier in table "test".');

        // create table without version comment
        $preparedStatement = $this->pdo->prepare("CREATE TABLE test (uid int(10) unsigned NOT NULL DEFAULT '0') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $preparedStatement->execute();

        // check if it's really there
        $expected = "CREATE TABLE `test` (\n  `uid` int(10) unsigned NOT NULL DEFAULT 0\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
        $this->assertShowCreateEquals($expected, $this->showCreateTestTable());

        // make information_schema unavailable
        $this->pdo->queryFail = 'SELECT TABLE_COMMENT FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME = "test"  AND TABLE_SCHEMA=database() LIMIT 1';

        // trigger exception
        $this->schema->loadFile(__DIR__ . '/Fixtures/TestFile.sql');
        $this->schema->update();
    }
    // }}}
    // {{{ testTableExistsPDOException
    public function testTableExistsPDOException()
    {
        $this->expectException('PDOException');

        // make select statement fail
        $this->pdo->queryFail = 'SELECT 1 FROM test';

        // trigger exception
        $this->schema->loadFile(__DIR__ . '/Fixtures/TestFile.sql');
        $this->schema->update();
    }
    // }}}
}

/* vim:set ft=php sw=4 sts=4 fdm=marker et : */