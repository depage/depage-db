<?php

class PdoTest extends PHPUnit\Framework\TestCase
{
    // {{{ testGetPdoObject
    public function testGetPdoObject()
    {
        $pdo = new \Depage\Db\Pdo(
            depage_test_setting('DB_DSN'),
            depage_test_setting('DB_USER'),
            depage_test_setting('DB_PASSWD'),
        );
        $this->assertInstanceOf('PDO', $pdo->getPdoObject());
    }
    // }}}
}

/* vim:set ft=php sw=4 sts=4 fdm=marker et : */
