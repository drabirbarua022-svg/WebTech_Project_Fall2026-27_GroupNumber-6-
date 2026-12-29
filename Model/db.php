<?php
class Database
{
    private $host;
    private $user;
    private $pass;
    private $dbname;
    private $port;
    private $conn;

    public function __construct()
    {
        require __DIR__ . "/DbConfig.php";

        $this->host = $DB_HOST;
        $this->user = $DB_USER;
        $this->pass = $DB_PASS;
        $this->dbname = $DB_NAME;
        $this->port = $DB_PORT;

        try {
            $this->conn = new mysqli($this->host, $this->user, $this->pass, $this->dbname, $this->port);
            $this->conn->set_charset("utf8mb4");
        } catch (mysqli_sql_exception $e) {
            die("Database connection failed. Please try again later.");
        }
    }

    public function getConnection()
    {
        return $this->conn;
    }

    public function __destruct()
    {
        if ($this->conn) {
            $this->conn->close();
        }
    }
}
?>