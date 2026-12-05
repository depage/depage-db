<?php

class PdoTest extends PHPUnit\Framework\TestCase
{
    // {{{ testGetPdoObject
    public function testGetPdoObject()
    {
        $dsn = depage_test_setting('DB_DSN');

        try {
            $pdo = new \Depage\Db\Pdo(
                $dsn,
                depage_test_setting('DB_USER'),
                depage_test_setting('DB_PASSWD'),
            );
        } catch (\PDOException $e) {
            throw depage_test_database_unreachable($dsn);
        }

        // Depage\Db\Pdo connects lazily, so the failure only shows up when
        // the real connection is requested
        try {
            $this->assertInstanceOf('PDO', $pdo->getPdoObject());
        } catch (\PDOException $e) {
            throw depage_test_database_unreachable($dsn);
        }
    }
    // }}}
}

/* vim:set ft=php sw=4 sts=4 fdm=marker et : */
