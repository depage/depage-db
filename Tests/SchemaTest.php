<?php

use Depage\Db\Schema;

// {{{ SchemaTestClass
class SchemaTestClass extends Schema
{
    public $executedStatements = array();
    public $currentTableVersion;
    public $updateTableName;
    public $updateVersion;
    public $tableExists;

    protected function execute($number, $statements)
    {
        $this->executedStatements[] = array($number, $statements);
    }

    protected function updateTableVersion($tableName, $version) {
        $this->updateTableName  = $tableName;
        $this->updateVersion    = $version;
    }

    protected function currentTableVersion($tableName)
    {
        return $this->currentTableVersion;
    }

    protected function tableExists($tableName)
    {
        return $this->tableExists;
    }

    public function extractTag($split = Array()) {
        return parent::extractTag($split);
    }
}
// }}}

class SchemaTest extends PHPUnit\Framework\TestCase
{
    protected SchemaTestClass $schema;

    // {{{ setUp
    protected function setUp(): void
    {
        parent::setUp();

        $this->schema = new SchemaTestClass('');
    }
    // }}}

    // {{{ testLoadSpecificFileFail
    public function testLoadSpecificFileFail()
    {
        $this->expectException('depage\DB\Exceptions\SchemaException');
        $this->expectExceptionMessage('File "fileDoesntExist.sql" doesn\'t exist or isn\'t readable.');

        $this->schema->loadFile('fileDoesntExist.sql');
    }
    // }}}
    // {{{ testLoadGlobFailWarning
    public function testLoadGlobFailWarning()
    {
        $caught = null;
        set_error_handler(function ($no, $msg) use (&$caught) {
            $caught = $msg;
            return true;
        }, E_USER_WARNING);

        try {
            $this->schema->loadGlob('fileDoesntExist.sql');
        } finally {
            restore_error_handler();
        }

        $this->assertSame('No file found matching "fileDoesntExist.sql".', $caught);
    }
    // }}}
    // {{{ testLoadGlobFailExecution
    public function testLoadGlobFailExecution()
    {
        @$this->schema->loadGlob('fileDoesntExist.sql');

        $this->assertEquals(array(), $this->schema->executedStatements);
    }
    // }}}
    // {{{ testLoadNoTableName
    public function testLoadNoTableName()
    {
        $this->expectException('depage\DB\Exceptions\SchemaException');
        $this->expectExceptionMessageMatches('/Tablename tag missing in ".*Fixtures\/TestNoTableName\.sql"/');

        $this->schema->loadGlob(__DIR__ . '/Fixtures/TestNoTableName.sql');
    }
    // }}}
    // {{{ testLoadMultipleTableNames
    public function testLoadMultipleTableNames()
    {
        $this->expectException('depage\DB\Exceptions\SchemaException');
        $this->expectExceptionMessageMatches('/More than one tablename tags in ".*Fixtures\/TestMultipleTableNames\.sql"/');

        $this->schema->loadGlob(__DIR__ . '/Fixtures/TestMultipleTableNames.sql');
    }
    // }}}
    // {{{ testLoadUnversionedCode
    public function testLoadUnversionedCode()
    {
        $this->expectException('depage\DB\Exceptions\SchemaException');
        $this->expectExceptionMessageMatches('/There is code without version tags in ".*Fixtures\/TestUnversionedCode\.sql" at line 4/');

        $this->schema->loadGlob(__DIR__ . '/Fixtures/TestUnversionedCode.sql');
    }
    // }}}
    // {{{ testLoadIncompleteFile
    public function testLoadIncompleteFile()
    {
        $this->expectException('depage\DB\Exceptions\SchemaException');
        $this->expectExceptionMessageMatches('/Incomplete statement at the end of ".*Fixtures\/TestIncompleteFile\.sql"/');

        $this->schema->loadGlob(__DIR__ . '/Fixtures/TestIncompleteFile.sql');
    }
    // }}}

    // {{{ testProcessNewestVersion
    public function testProcessNewestVersion()
    {
        $this->schema->tableExists          = true;
        $this->schema->currentTableVersion  = 'version 0.2';
        $this->schema->loadGlob(__DIR__ . '/Fixtures/TestFile.sql');

        $expected = array();
        $this->assertEquals($expected, $this->schema->executedStatements);
    }
    // }}}
    // {{{ testProcessUpdate
    public function testProcessUpdate()
    {
        $this->schema->tableExists          = true;
        $this->schema->currentTableVersion  = 'version 0.1';
        $this->schema->loadGlob(__DIR__ . '/Fixtures/TestFile.sql');
        $this->schema->update();

        $expected = array(
            array(11, array("ALTER TABLE test ADD COLUMN did int(10) unsigned NOT NULL DEFAULT '0' AFTER pid")),
        );
        $this->assertEquals($expected, $this->schema->executedStatements);
    }
    // }}}
    // {{{ testProcessEntireFile
    public function testProcessEntireFile()
    {
        $this->schema->tableExists = false;
        $this->schema->loadGlob(__DIR__ . '/Fixtures/TestFile.sql');
        $this->schema->update();

        $expected = array(
            array(7, array("CREATE TABLE test ( uid int(10) unsigned NOT NULL DEFAULT '0', pid int(10) unsigned NOT NULL DEFAULT '0' ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")),
            array(11, array("ALTER TABLE test ADD COLUMN did int(10) unsigned NOT NULL DEFAULT '0' AFTER pid",)),
        );

        $this->assertEquals($expected, $this->schema->executedStatements);
    }
    // }}}
    // {{{ testProcessUnknownVersionWarning
    public function testProcessUnknownVersionWarning()
    {
        $caught = null;
        set_error_handler(function ($no, $msg) use (&$caught) {
            $caught = $msg;
            return true;
        }, E_USER_WARNING);

        try {
            $this->schema->tableExists = true;
            $this->schema->currentTableVersion = 'bogus version';
            $this->schema->loadGlob(__DIR__ . '/Fixtures/TestFile.sql');
            $this->schema->update();
        } finally {
            restore_error_handler();
        }

        $this->assertSame('Current table version (bogus version) not in schema file.', $caught);
    }
    // }}}
    // {{{ testProcessUnknownVersionExecution
    public function testProcessUnknownVersionExecution()
    {
        $this->schema->tableExists          = true;
        $this->schema->currentTableVersion  = 'bogus version';
        @$this->schema->loadGlob(__DIR__ . '/Fixtures/TestFile.sql');

        $this->assertEquals(array(), $this->schema->executedStatements);
    }
    // }}}
    // {{{ testProcessConnections
    public function testProcessConnections()
    {
        $this->schema->currentTableVersion = '';
        $this->schema->loadGlob(__DIR__ . '/Fixtures/TestConnections.sql');
        $this->schema->update();

        $expected = array(
            array(9, array("CREATE TABLE testTable ( uid int(10) unsigned NOT NULL DEFAULT '0', pid int(10) unsigned NOT NULL DEFAULT '0' ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")),
            array(15, array("CREATE VIEW testView AS SELECT id, name FROM testConnection WHERE someCondition=TRUE")),
        );

        $this->assertEquals($expected, $this->schema->executedStatements);
    }
    // }}}
    // {{{ testProcessPrefixes
    public function testProcessPrefixes()
    {
        $this->schema->currentTableVersion = '';
        $this->schema->setReplace(
            function ($tableName) {
                return 'testPrefix_' . $tableName;
            }
        );
        $this->schema->loadGlob(__DIR__ . '/Fixtures/TestConnections.sql');
        $this->schema->update();

        $expected = array(
            array(9, array("CREATE TABLE testPrefix_testTable ( uid int(10) unsigned NOT NULL DEFAULT '0', pid int(10) unsigned NOT NULL DEFAULT '0' ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")),
            array(15, array("CREATE VIEW testPrefix_testView AS SELECT id, name FROM testPrefix_testConnection WHERE someCondition=TRUE")),
        );

        $this->assertEquals($expected, $this->schema->executedStatements);
    }
    // }}}
    // {{{ testProcessBackticks
    public function testProcessBackticks()
    {
        $this->schema->currentTableVersion = '';
        $this->schema->loadGlob(__DIR__ . '/Fixtures/TestBackticks.sql');
        $this->schema->update();

        $expected = array(
            array(9, array("CREATE TABLE `table backticks` ( uid int(10) unsigned NOT NULL DEFAULT '0', pid int(10) unsigned NOT NULL DEFAULT '0' ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")),
            array(15, array("CREATE VIEW `view backticks` AS SELECT id, name FROM `connection backticks` WHERE someCondition=TRUE")),
        );

        $this->assertEquals($expected, $this->schema->executedStatements);
    }
    // }}}
    // {{{ testProcessMultipleFiles
    public function testProcessMultipleFiles()
    {
        $this->schema->tableExists = false;
        $this->schema->loadFile(__DIR__ . '/Fixtures/TestFile.sql');
        $this->schema->loadFile(__DIR__ . '/Fixtures/TestFile2.sql');
        $this->schema->update();

        $expected = array(
            array(7, array("CREATE TABLE test ( uid int(10) unsigned NOT NULL DEFAULT '0', pid int(10) unsigned NOT NULL DEFAULT '0' ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")),
            array(11, array("ALTER TABLE test ADD COLUMN did int(10) unsigned NOT NULL DEFAULT '0' AFTER pid",)),
            array(7, array("CREATE TABLE test2 ( uid int(10) unsigned NOT NULL DEFAULT '0', pid int(10) unsigned NOT NULL DEFAULT '0' ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")),
            array(11, array("ALTER TABLE test2 ADD COLUMN did int(10) unsigned NOT NULL DEFAULT '0' AFTER pid",)),
        );

        $this->assertEquals($expected, $this->schema->executedStatements);
    }
    // }}}

    // {{{ testExtractTagNoTag
    public function testExtractTagNoTag()
    {
        $noTag = array(
            '@version'      => false,
            '@tablename'    => false,
            '@connection'   => false,
        );

        // empty
        $this->assertEquals($noTag, $this->schema->extractTag(array()));

        // unknown tag
        $testUnknown = array(
            array(
                'type'      => 'comment',
                'string'    => '# @bogusTag imakenosense',
            ),
        );
        $this->assertEquals($noTag, $this->schema->extractTag($testUnknown));

        // tag outside comments
        $testOutsideComments = array(
            array(
                'type'      => 'code',
                'string'    => '# @connection testConnection',
            ),
        );
        $this->assertEquals($noTag, $this->schema->extractTag($testOutsideComments));

        // empty tag
        $testEmpty = array(
            array(
                'type'      => 'comment',
                'string'    => '# @version ',
            ),
        );
        $this->assertEquals($noTag, $this->schema->extractTag($testEmpty));

        // empty tag
        $testEmpty = array(
            array(
                'type'      => 'comment',
                'string'    => '/* @version */',
            ),
        );
        $this->assertEquals($noTag, $this->schema->extractTag($testEmpty));
    }
    // }}}
    // {{{ testExtractTagSimple
    public function testExtractTagSimple()
    {
        // simple version tag
        $testVersion = array(
            array(
                'type'      => 'comment',
                'string'    => '# @version 42',
            ),
        );
        $expectedVersion = array(
            '@version'      => '42',
            '@tablename'    => false,
            '@connection'   => false,
        );
        $this->assertEquals($expectedVersion, $this->schema->extractTag($testVersion));

        // simple tablename tag
        $testTablename = array(
            array(
                'type'      => 'comment',
                'string'    => '# @tablename testTable',
            ),
        );
        $expectedTablename = array(
            '@version'      => false,
            '@tablename'    => 'testTable',
            '@connection'   => false,
        );
        $this->assertEquals($expectedTablename, $this->schema->extractTag($testTablename));

        // simple connection tag
        $testConnection = array(
            array(
                'type'      => 'comment',
                'string'    => '# @connection testConnection',
            ),
        );
        $expectedConnection = array(
            '@version'      => false,
            '@tablename'    => false,
            '@connection'   => 'testConnection',
        );
        $this->assertEquals($expectedConnection, $this->schema->extractTag($testConnection));
    }
    // }}}
    // {{{ testExtractTagFilter
    public function testExtractTagFilter()
    {
        $testFilter = array(
            array(
                'type'      => 'string',
                'string'    => '"# @version 1"',
            ),
            array(
                'type'      => 'break',
                'string'    => ';',
            ),
            array(
                'type'      => 'code',
                'string'    => '\n',
            ),
            array(
                'type'      => 'comment',
                'string'    => '/* @version 42 */',
            ),
            array(
                'type'      => 'code',
                'string'    => ' @version 2',
            ),
        );
        $expectedFilter = array(
            '@version'      => '42',
            '@tablename'    => false,
            '@connection'   => false,
        );
        $this->assertEquals($expectedFilter, $this->schema->extractTag($testFilter));
    }
    // }}}
    // {{{ testTagSubstringException
    public function testTagSubstringException()
    {
        $this->expectException('depage\DB\Exceptions\SchemaException');
        $this->expectExceptionMessage('Tags cannot be substrings of each other');

        $this->schema->loadFile(__DIR__ . '/Fixtures/TestTagSubstring.sql');
    }
    // }}}
}

/* vim:set ft=php sw=4 sts=4 fdm=marker et : */