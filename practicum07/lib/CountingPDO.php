<?php

class CountingStatement extends PDOStatement
{
    protected function __construct() {}

    public function execute(?array $params = null): bool
    {
        CountingPDO::$count++;
        return parent::execute($params);
    }
}

class CountingPDO extends PDO
{
    public static int $count = 0;

    public function __construct(string $dsn, string $user, string $pass)
    {
        parent::__construct($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STATEMENT_CLASS    => [CountingStatement::class],
        ]);
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$args): PDOStatement|false
    {
        self::$count++;
        return parent::query($query, $fetchMode, ...$args);
    }
}
