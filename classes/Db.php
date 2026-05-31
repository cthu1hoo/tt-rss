<?php
class Db {
    private static ?Db $instance = null;

    private ?PDO $pdo = null;

    function __construct() {
        ORM::configure(self::get_dsn());
        ORM::configure('username', Config::get(Config::DB_USER));
        ORM::configure('password', Config::get(Config::DB_PASS));
        ORM::configure('return_result_sets', true);
    }

    /**
     * @param int $delta adjust generated timestamp by this value in seconds (either positive or negative)
     * @return string
     */
    static function NOW(int $delta = 0): string {
        return date("Y-m-d H:i:s", time() + $delta);
    }

    private function __clone() {
        //
    }

    public static function get_dsn(): string {
        $db_port = Config::get(Config::DB_PORT) ? ';port=' . Config::get(Config::DB_PORT) : '';
        $db_host = Config::get(Config::DB_HOST) ? ';host=' . Config::get(Config::DB_HOST) : '';
        $db_sslmode = Config::get(Config::DB_SSLMODE);

        return 'pgsql:dbname=' . Config::get(Config::DB_NAME) . $db_host . $db_port .
            ";sslmode=$db_sslmode";
    }

    // this really shouldn't be used unless a separate PDO connection is needed
    // normal usage is Db::pdo()->prepare(...) etc
    public function pdo_connect() : PDO {

        try {
            $pdo = new PDO(self::get_dsn(),
                Config::get(Config::DB_USER),
                Config::get(Config::DB_PASS));
        } catch (Exception $e) {
            print "<pre>Exception while creating PDO object:" . $e->getMessage() . "</pre>";
            exit(101);
        }

        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->query("set client_encoding = 'UTF-8'");
        $pdo->query("set datestyle = 'ISO, european'");
        $pdo->query("set TIME ZONE 0");
        $pdo->query("set cpu_tuple_cost = 0.5");
        $pdo->query("set synchronous_commit = off");

        return $pdo;
    }

    public static function instance() : Db {
        if (self::$instance == null)
            self::$instance = new self();

        return self::$instance;
    }

    public static function pdo() : PDO {
        if (self::$instance == null)
            self::$instance = new self();

        if (empty(self::$instance->pdo)) {
            self::$instance->pdo = self::$instance->pdo_connect();
        }

        return self::$instance->pdo;
    }

    /** this is a helper method to specifically deal with PDO casting boolean false parameters to an empty string
     * and breaking SQL syntax, it's a replacement for using checkbox_to_sql_bool() and similar hacks
     *
     * @param array<int|string, mixed> $params a key/value map of params for named placeholders (i.e. :abcdef) or flat list of values for unnamed placeholders (i.e. ?)
     */
    static function execute(PDOStatement $stmt, array $params): bool {
        foreach ($params as $key => $value) {
            // If the key is an integer, shift it to be 1-indexed for positional '?' placeholders
            $paramKey = is_int($key) ? $key + 1 : $key;

            if (is_bool($value)) {
                $stmt->bindValue($paramKey, $value, PDO::PARAM_BOOL);
            } elseif (is_null($value)) {
                // Explicitly bind NULL database types
                $stmt->bindValue($paramKey, null, PDO::PARAM_NULL);
            } else {
                // Default to string for everything else (strings, ints, floats)
                $stmt->bindValue($paramKey, $value, PDO::PARAM_STR);
            }
        }
        return $stmt->execute();
    }


    /** @deprecated usages should be replaced with `RANDOM()` */
    public static function sql_random_function(): string {
        return "RANDOM()";
    }
}
