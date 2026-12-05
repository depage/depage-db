Running the Tests
=================

The test suite lives in `Tests/` and uses [PHPUnit](https://phpunit.de/)
12.5. It consists of three pure unit test files (`SqlParserTest`,
`SchemaTest`, `PdoTest`) and one integration test file
(`SchemaDatabaseTest`), which needs a database.

Installation
------------

```bash
composer install
```

This installs PHPUnit into `vendor/`.

Configuration
-------------

The database connection for the test suite is configured in
`Tests/PhpUnit.xml`:

```xml
<php>
    <var name="DB_DSN" value="mysql:host=host.docker.internal;dbname=test_db"/>
    <var name="DB_USER" value="test_db_user"/>
    <var name="DB_PASSWD" value="test_db_password"/>
    <var name="DB_DBNAME" value="test_db"/>
</php>
```

The defaults point at a database that is reachable through
`host.docker.internal` (the name Docker provides for the host from
inside containers, also used by the GitHub Actions runners).

### Environment overrides

Every `<var>` entry can be overridden by an environment variable of
the same name. Environment variables win over the values in
`Tests/PhpUnit.xml`, so the suite can be pointed at a different
database server without editing any file:

```bash
DB_DSN="mysql:host=127.0.0.1;dbname=test_db" \
DB_USER="test_db_user" \
DB_PASSWD="test_db_password" \
vendor/bin/phpunit --configuration Tests/PhpUnit.xml
```

The following environment variables are recognized:

| Variable    | Purpose                                       |
|-------------|-----------------------------------------------|
| `DB_DSN`    | PDO DSN, including host and database name     |
| `DB_USER`   | database user                                 |
| `DB_PASSWD` | database password                             |
| `DB_DBNAME` | database name (used by some test helpers)     |

The lookup is implemented in `depage_test_setting()` in
`Tests/Bootstrap.php`, which every test case that needs a connection
uses. `Tests/PdoTest.php` uses the same function.

### CI

The repository has a GitHub Actions workflow in `.github/workflows/ci.yml`.
It runs the test suite on PHP 8.3, 8.4 and 8.5 against a MariaDB 11
service container. The workflow resolves `host.docker.internal` to the
service container on the runner (the default in `Tests/PhpUnit.xml`), and
the tests also support overriding the connection through the `DB_DSN`,
`DB_USER` and `DB_PASSWD` environment variables — see the
[Environment overrides](#environment-overrides) section above.

On other CI systems the database service usually maps to `localhost` or
`127.0.0.1`, so set `DB_DSN` accordingly, e.g.:

```yaml
services:
  mariadb:
    image: mariadb:11
    env:
      MYSQL_DATABASE: test_db
      MYSQL_USER: test_db_user
      MYSQL_PASSWORD: test_db_password
      MYSQL_ROOT_PASSWORD: root
    ports:
      - 3306:3306
    options: >-
      --health-cmd="mariadb-admin ping -h 127.0.0.1 -u root -proot"
      --health-interval=5s
      --health-timeout=5s
      --health-retries=10

steps:
  - uses: actions/checkout@v4

  - uses: shivammathur/setup-php@v2
    with:
      php-version: '8.5'
      extensions: dom, xml, mbstring, pdo, pdo_mysql
      coverage: none

  - name: Run tests
    run: vendor/bin/phpunit --configuration Tests/PhpUnit.xml Tests/
    env:
      DB_DSN: mysql:host=127.0.0.1;dbname=test_db
      DB_USER: test_db_user
      DB_PASSWD: test_db_password
```

Note that the tests drop and recreate the `test` table on every run;
they should therefore run against a dedicated, disposable database.

Running the tests
-----------------

From the repository root:

```bash
make test
```

or directly:

```bash
vendor/bin/phpunit --configuration Tests/PhpUnit.xml Tests/
```

Supported PHP versions: 8.3, 8.4, 8.5.
