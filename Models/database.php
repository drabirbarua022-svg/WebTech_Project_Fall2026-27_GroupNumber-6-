<?php
class Database
{
    private $host = "localhost";
    private $user = "root";
    private $pass = "";
    private $dbname = "section_j";
    private $conn;

    public function __construct()
    {
        $this->conn = new mysqli($this->host, $this->user, $this->pass, $this->dbname);
        if ($this->conn->connect_error) {
            die("Database Connection failed " . $this->conn->connect_error);
        }
        $this->conn->set_charset("utf8mb4");
    }

    public function __destruct()
    {
        if ($this->conn) {
            $this->conn->close();
        }
    }

    public function userExist($username)
    {
        $sql = "SELECT id FROM users WHERE username = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();
        $exist = $stmt->num_rows() > 0;
        $stmt->close();
        return $exist;
    }

    public function createCoordinator($name, $staffId, $password)
    {
        $hashpassword = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (name, username, password) VALUES (?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("sss", $name, $staffId, $hashpassword);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }

    public function loginCoordinator($staffId, $password)
    {
        $sql = "SELECT id, name, username, password FROM users WHERE username = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $staffId);
        $stmt->execute();
        $coordinator = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($coordinator && password_verify($password, $coordinator["password"])) {
            return $coordinator;
        }
        return null;
    }

    public function getDashboard()
    {
        $data = array("totalDonors" => 0, "availableDonors" => 0, "pendingRequests" => 0, "emergencyRequests" => 0, "recentRequests" => array());
        $result = $this->conn->query("SELECT COUNT(*) AS total, SUM(available = 1) AS available FROM donors");
        if ($result) {
            $row = $result->fetch_assoc();
            $data["totalDonors"] = (int)$row["total"];
            $data["availableDonors"] = (int)$row["available"];
        }
        $result = $this->conn->query("SELECT SUM(status = 'Pending') AS pending, SUM(urgency = 'Emergency') AS emergency FROM requests");
        if ($result) {
            $row = $result->fetch_assoc();
            $data["pendingRequests"] = (int)$row["pending"];
            $data["emergencyRequests"] = (int)$row["emergency"];
        }
        $result = $this->conn->query("SELECT id, blood, city, urgency, status FROM requests ORDER BY needed_date ASC LIMIT 5");
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $data["recentRequests"][] = $row;
            }
        }
        return $data;
    }

    public function findDonors($name, $blood, $city, $available)
    {
        $sql = "SELECT id, name, blood, city, available, phone FROM donors WHERE name LIKE ? AND blood LIKE ? AND city LIKE ?";
        if ($available) {
            $sql .= " AND available = 1";
        }
        $sql .= " ORDER BY name";
        $stmt = $this->conn->prepare($sql);
        $name = $name === "" ? "%" : "%" . $name . "%";
        $blood = $blood === "" ? "%" : $blood;
        $city = $city === "" ? "%" : $city;
        $stmt->bind_param("sss", $name, $blood, $city);
        $stmt->execute();
        $result = $stmt->get_result();
        $donors = array();
        while ($row = $result->fetch_assoc()) {
            $donors[] = $row;
        }
        $stmt->close();
        return $donors;
    }

    public function getRequests()
    {
        $result = $this->conn->query("SELECT id, patient, blood, units, city, hospital, needed_date, urgency, status, remarks FROM requests ORDER BY needed_date ASC");
        $requests = array();
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $requests[] = $row;
            }
        }
        return $requests;
    }

    public function updateRequest($id, $status, $remarks)
    {
        $sql = "UPDATE requests SET status = ?, remarks = ? WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("sss", $status, $remarks, $id);
        $success = $stmt->execute() && $stmt->affected_rows > 0;
        $stmt->close();
        return $success;
    }

    public function getDonorsForSchedule()
    {
        $result = $this->conn->query("SELECT id, name, blood FROM donors WHERE available = 1 ORDER BY name");
        $rows = array();
        if ($result) {
            while ($row = $result->fetch_assoc()) $rows[] = $row;
        }
        return $rows;
    }

    public function addAppointment($donorId, $requestId, $centre, $date, $time, $notes)
    {
        $valid = $this->conn->prepare("SELECT d.id FROM donors d, requests r WHERE d.id = ? AND d.available = 1 AND r.id = ?");
        $valid->bind_param("ss", $donorId, $requestId);
        $valid->execute();
        $valid->store_result();
        $recordsExist = $valid->num_rows() > 0;
        $valid->close();
        if (!$recordsExist) return false;
        $check = $this->conn->prepare("SELECT id FROM appointments WHERE (donor_id = ? AND appointment_date = ? AND status = 'Planned') OR (centre = ? AND appointment_date = ? AND appointment_time = ? AND status = 'Planned')");
        $check->bind_param("sssss", $donorId, $date, $centre, $date, $time);
        $check->execute();
        $check->store_result();
        $exists = $check->num_rows() > 0;
        $check->close();
        if ($exists) return false;
        $stmt = $this->conn->prepare("INSERT INTO appointments (donor_id, request_id, centre, appointment_date, appointment_time, notes, status) VALUES (?, ?, ?, ?, ?, ?, 'Planned')");
        $stmt->bind_param("ssssss", $donorId, $requestId, $centre, $date, $time, $notes);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }

    public function getAppointments()
    {
        $sql = "SELECT a.id, a.donor_id, d.name AS donor_name, a.request_id, a.centre, a.appointment_date, a.appointment_time, a.status FROM appointments a JOIN donors d ON a.donor_id = d.id ORDER BY a.appointment_date, a.appointment_time";
        $result = $this->conn->query($sql);
        $rows = array();
        if ($result) {
            while ($row = $result->fetch_assoc()) $rows[] = $row;
        }
        return $rows;
    }

    public function cancelAppointment($id)
    {
        $stmt = $this->conn->prepare("UPDATE appointments SET status = 'Cancelled' WHERE id = ? AND status = 'Planned'");
        $stmt->bind_param("i", $id);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }

    public function addTask($coordinatorId, $text, $priority)
    {
        $stmt = $this->conn->prepare("INSERT INTO coordinator_tasks (coordinator_id, task_text, priority) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $coordinatorId, $text, $priority);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }

    public function getTasks($coordinatorId)
    {
        $stmt = $this->conn->prepare("SELECT id, task_text, priority, completed FROM coordinator_tasks WHERE coordinator_id = ? ORDER BY id DESC");
        $stmt->bind_param("i", $coordinatorId);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = array();
        while ($row = $result->fetch_assoc()) $rows[] = $row;
        $stmt->close();
        return $rows;
    }

    public function updateTask($id, $coordinatorId, $completed)
    {
        $stmt = $this->conn->prepare("UPDATE coordinator_tasks SET completed = ? WHERE id = ? AND coordinator_id = ?");
        $stmt->bind_param("iii", $completed, $id, $coordinatorId);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }

    public function deleteTask($id, $coordinatorId)
    {
        $stmt = $this->conn->prepare("DELETE FROM coordinator_tasks WHERE id = ? AND coordinator_id = ?");
        $stmt->bind_param("ii", $id, $coordinatorId);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }
}
?>
