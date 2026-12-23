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
        // The settings are read from Model/DbConfig.php, the one settings file the whole project shares.
        // require (not require_once), so the values are loaded every time a Database object is made.
        require __DIR__ . "/../DbConfig.php";
        $this->host = $DB_HOST;
        $this->user = $DB_USER;
        $this->pass = $DB_PASS;
        $this->dbname = $DB_NAME;
        $this->port = $DB_PORT;

        $this->conn = new mysqli($this->host, $this->user, $this->pass, $this->dbname, $this->port);
        if ($this->conn->connect_error) {
            die("Database Connection failed: " . $this->conn->connect_error);
        }
        $this->conn->set_charset("utf8mb4");
    }

    public function __destruct()
    {
        if ($this->conn) {
            $this->conn->close();
        }
    }

    public function usernameExists($username)
    {
        $sql = "SELECT requester_id FROM requesters WHERE username = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();
        return $exists;
    }

    public function requesterExist($username, $email, $phone)
    {
        $sql = "SELECT requester_id FROM requesters WHERE username = ? OR email = ? OR phone = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("sss", $username, $email, $phone);
        $stmt->execute();
        $stmt->store_result();
        $exist = $stmt->num_rows > 0;
        $stmt->close();
        return $exist;
    }

    public function createRequester($name, $email, $phone, $type, $city, $address, $username, $password)
    {
        $hashpassword = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO requesters (name,email,phone,requester_type,city,address,username,password) VALUES (?,?,?,?,?,?,?,?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssssssss", $name, $email, $phone, $type, $city, $address, $username, $hashpassword);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }

    public function loginRequester($loginInput, $method, $password)
    {
        // is_active = 1: a requester suspended by the Admin cannot log in
        if ($method == "phone") {
            $sql = "SELECT requester_id,name,username,password FROM requesters WHERE phone = ? AND is_active = 1";
        } else {
            $sql = "SELECT requester_id,name,username,password FROM requesters WHERE email = ? AND is_active = 1";
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $loginInput);
        $stmt->execute();
        $requester = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($requester && password_verify($password, $requester["password"])) {
            return $requester;
        }
        return null;
    }

    public function addRequest($requesterId, $patient, $blood, $units, $hospital, $city, $date, $urgency, $phone, $notes)
    {
        $sql = "INSERT INTO blood_requests (requester_id,patient_name,blood_group,units,hospital,city,date_needed,urgency,contact_phone,notes,status) VALUES (?,?,?,?,?,?,?,?,?,?, 'Pending')";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ississssss", $requesterId, $patient, $blood, $units, $hospital, $city, $date, $urgency, $phone, $notes);
        $success = $stmt->execute();
        $id = $success ? $this->conn->insert_id : 0;
        $stmt->close();
        if ($id) {
            $requestCode = "REQ-" . str_pad($id, 4, "0", STR_PAD_LEFT);
            $update = $this->conn->prepare("UPDATE blood_requests SET request_code = ? WHERE request_id = ?");
            $update->bind_param("si", $requestCode, $id);
            $update->execute();
            $update->close();
        }
        return $id;
    }

    public function getRequesterRequests($requesterId)
    {
        $sql = "SELECT * FROM blood_requests WHERE requester_id = ? ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $requesterId);
        $stmt->execute();
        $result = $stmt->get_result();
        $requests = [];
        while ($row = $result->fetch_assoc()) $requests[] = $row;
        $stmt->close();
        return $requests;
    }

    public function getRequestByCode($requesterId, $requestCode)
    {
        $sql = "SELECT * FROM blood_requests WHERE requester_id = ? AND request_code = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("is", $requesterId, $requestCode);
        $stmt->execute();
        $request = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $request;
    }

    public function cancelRequest($requesterId, $requestId)
    {
        $sql = "UPDATE blood_requests SET status = 'Cancelled' WHERE requester_id = ? AND request_id = ? AND status = 'Pending'";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $requesterId, $requestId);
        $success = $stmt->execute() && $stmt->affected_rows > 0;
        $stmt->close();
        return $success;
    }

    public function addFeedback($requesterId, $requestId, $rating, $topics, $comment, $recommend)
    {
        $topicsText = implode(", ", $topics);
        if ($requestId === null) {
            $sql = "INSERT INTO requester_feedback (requester_id,request_id,rating,topics,comment,recommendation) VALUES (?,NULL,?,?,?,?)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("iisss", $requesterId, $rating, $topicsText, $comment, $recommend);
        } else {
            $sql = "INSERT INTO requester_feedback (requester_id,request_id,rating,topics,comment,recommendation) VALUES (?,?,?,?,?,?)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("iiisss", $requesterId, $requestId, $rating, $topicsText, $comment, $recommend);
        }
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }

    public function getCompletedRequests($requesterId)
    {
        $sql = "SELECT request_id,request_code FROM blood_requests WHERE requester_id = ? AND status = 'Completed' ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $requesterId);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = [];
        while ($row = $result->fetch_assoc()) $rows[] = $row;
        $stmt->close();
        return $rows;
    }

    public function getFeedback($requesterId)
    {
        $sql = "SELECT f.rating,f.topics,f.comment,f.recommendation,f.created_at,b.request_code FROM requester_feedback f LEFT JOIN blood_requests b ON f.request_id=b.request_id WHERE f.requester_id=? ORDER BY f.created_at DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $requesterId);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = [];
        while ($row = $result->fetch_assoc()) $rows[] = $row;
        $stmt->close();
        return $rows;
    }
}
?>