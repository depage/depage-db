depage-db
=========

Requirements
------------

- PHP >= 8.3
- a PDO driver for the database you use

PDO Wrapper
===========

A small wrapper around the pdo object which allows late/on demand initialization
of the database connection.

Schema
======

The Schema class imports or updates SQL database schemata. Schemata are
described by common SQL files with update instructions in comments. SQL files
can also be templates to allow for prefixing/replacement of table identifiers.

Instruction tags
----------------

- `@version`
    - mandatory, labels the following code with a version identifier
- `@tablename`
    - mandatory, declares database tablename to be updated
    - marks table identifier for replacement function
- `@connection`
    - marks table identifiers for replacement function

A `@version` starts a step. `update()` runs every step after the one the table
is on, so adding a version to an existing file applies only that step.

`@tablename` names the table the file updates, and a file may only have one.

`@connection` names a table the file refers to but does not own — the target of
a foreign key, say. Those identifiers go through the replacement function too,
so a reference stays pointing at the prefixed name:

```sql
# @tablename example
# @connection _auth_user

# @version 0.1
    CREATE TABLE example (
        uid int(10) unsigned NOT NULL DEFAULT '0',
        CONSTRAINT fk FOREIGN KEY (uid) REFERENCES _auth_user (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

Without the `@connection`, `_auth_user` would be left as it is and the foreign
key would point at a table that does not exist.

Example
-------

SQL schema file (schema.sql)

```sql
# @tablename example
# @version 0.1
CREATE TABLE example (
    uid int(10) unsigned NOT NULL DEFAULT '0',
    pid int(10) unsigned NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

# @version 0.2
ALTER TABLE example
ADD COLUMN did int(10) unsigned NOT NULL DEFAULT '0' AFTER pid;
```

Import/update in PHP
--------------------

```php
use Depage\Db\Schema;

$schema = new Schema($pdo);
$schema->setReplace(
    function ($tableName) {
        return 'prefix_' . $tableName;
    }
);
$schema->loadFile('schema.sql');
$schema->update();
```

`setReplace()` receives the table identifier of the file and returns the name
it should have in the database. `update()` applies the statements whose version
has not run yet, so running it again is a no-op and adding a version to the file
applies only that step. `loadFile()` and `setReplace()` return the schema, so
the calls chain.

`dryRun()` returns the statements that `update()` would run, without running
them, and adds a comment statement per version.

`run()` consumes what was loaded, so a `loadFile()` belongs in front of every
`update()` or `dryRun()` on the same object.

Testing
-------

The test suite uses PHPUnit 12.5 and is documented in
[Docs/Testing.md](Docs/Testing.md). The database connection defaults
to `host.docker.internal` and can be overridden with the
`DB_DSN`, `DB_USER` and `DB_PASSWD` environment variables without
editing any file.

```bash
composer install
make test
```

License (dual)
--------------

- GPL2: <http://www.gnu.org/licenses/gpl-2.0.html>
- MIT: <http://www.opensource.org/licenses/mit-license.php>

