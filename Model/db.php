<?php
// db.php
// The one shared database connection for the whole project (all four roles),
// written in the style of the teacher's Lab3 (db)/Model/db.php.

// Make mysqli throw an exception when something goes wrong, so it can be caught below
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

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
        // Read this computer's settings. require (not require_once), because the
        // variables must be loaded again every time a new Database object is made.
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
            // A simple message for the visitor. The real error is not shown,
            // because it can reveal the database name and server details.
            die("Database connection failed. Please try again later.");
        }
    }

    // The models call this to run their queries on the same connection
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