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
        // The staff ID is saved as user_code (and username) in the shared users table
        $sql = "SELECT id FROM users WHERE user_code = ? OR username = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $stmt->store_result();
        $exist = $stmt->num_rows() > 0;
        $stmt->close();
        return $exist;
    }

    public function createCoordinator($name, $staffId, $password)
    {
        $hashpassword = password_hash($password, PASSWORD_DEFAULT);
        // Shared users table: role Coordinator, the staff ID as user_code and username, today as start_date
        date_default_timezone_set("Asia/Dhaka");
        $startDate = date("Y-m-d");
        $createdAt = date("Y-m-d H:i:s");
        $sql = "INSERT INTO users (user_code, name, username, password, role, start_date, created_at) VALUES (?, ?, ?, ?, 'Coordinator', ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssssss", $staffId, $name, $staffId, $hashpassword, $startDate, $createdAt);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }

    public function loginCoordinator($staffId, $password)
    {
        // Only an active Coordinator account can log in here (the Admin can suspend coordinators)
        $sql = "SELECT id, name, user_code AS username, password FROM users WHERE user_code = ? AND role = 'Coordinator' AND is_active = 1";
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
        $result = $this->conn->query("SELECT COUNT(*) AS total, SUM(availability_status = 'Available') AS available FROM donors");
        if ($result) {
            $row = $result->fetch_assoc();
            $data["totalDonors"] = (int)$row["total"];
            $data["availableDonors"] = (int)$row["available"];
        }
        $result = $this->conn->query("SELECT SUM(status = 'Pending') AS pending, SUM(urgency = 'Emergency') AS emergency FROM blood_requests");
        if ($result) {
            $row = $result->fetch_assoc();
            $data["pendingRequests"] = (int)$row["pending"];
            $data["emergencyRequests"] = (int)$row["emergency"];
        }
        $result = $this->conn->query("SELECT request_code AS id, blood_group AS blood, city, urgency, status FROM blood_requests ORDER BY date_needed ASC LIMIT 5");
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $data["recentRequests"][] = $row;
            }
        }
        return $data;
    }

    public function findDonors($name, $blood, $city, $available)
    {
        // Donors are the users with a donors row; AS keeps the names this page already uses
        $sql = "SELECT users.user_code AS id, users.name, donors.blood_group AS blood, users.city,
                       donors.availability_status = 'Available' AS available, users.phone
                FROM donors JOIN users ON users.id = donors.user_id
                WHERE users.is_active = 1 AND users.name LIKE ? AND donors.blood_group LIKE ? AND users.city LIKE ?";
        if ($available) {
            $sql .= " AND donors.availability_status = 'Available'";
        }
        $sql .= " ORDER BY users.name";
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
        $result = $this->conn->query("SELECT request_code AS id, patient_name AS patient, blood_group AS blood, units, city, hospital, date_needed AS needed_date, urgency, status, coordinator_remarks AS remarks FROM blood_requests ORDER BY date_needed ASC");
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
        // $id is the request code shown on the page, for example REQ-0013
        $sql = "UPDATE blood_requests SET status = ?, coordinator_remarks = ? WHERE request_code = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("sss", $status, $remarks, $id);
        $success = $stmt->execute() && $stmt->affected_rows > 0;
        $stmt->close();
        return $success;
    }

    public function getDonorsForSchedule()
    {
        $result = $this->conn->query("SELECT users.user_code AS id, users.name, donors.blood_group AS blood FROM donors JOIN users ON users.id = donors.user_id WHERE donors.availability_status = 'Available' AND users.is_active = 1 ORDER BY users.name");
        $rows = array();
        if ($result) {
            while ($row = $result->fetch_assoc()) $rows[] = $row;
        }
        return $rows;
    }

    public function addAppointment($donorId, $requestId, $centre, $date, $time, $notes, $coordinatorId)
    {
        // The page sends codes (DN-1001, REQ-0013). The appointments table needs their number ids.
        $valid = $this->conn->prepare("SELECT donors.donor_id FROM donors JOIN users ON users.id = donors.user_id WHERE users.user_code = ? AND donors.availability_status = 'Available' AND users.is_active = 1");
        $valid->bind_param("s", $donorId);
        $valid->execute();
        $donor = $valid->get_result()->fetch_assoc();
        $valid->close();
        $valid = $this->conn->prepare("SELECT request_id FROM blood_requests WHERE request_code = ?");
        $valid->bind_param("s", $requestId);
        $valid->execute();
        $request = $valid->get_result()->fetch_assoc();
        $valid->close();
        if (!$donor || !$request) return false;
        $donorNumber = $donor["donor_id"];
        $requestNumber = $request["request_id"];
        // The donor, or the centre at that time, must not already have an open appointment that day
        $check = $this->conn->prepare("SELECT appointment_id FROM appointments WHERE (donor_id = ? AND appointment_date = ? AND status IN ('Pending', 'Accepted')) OR (centre = ? AND appointment_date = ? AND appointment_time = ? AND status IN ('Pending', 'Accepted'))");
        $check->bind_param("issss", $donorNumber, $date, $centre, $date, $time);
        $check->execute();
        $check->store_result();
        $exists = $check->num_rows() > 0;
        $check->close();
        if ($exists) return false;
        // Status Pending: the donor sees it as an invitation on the Donor Appointments page
        $stmt = $this->conn->prepare("INSERT INTO appointments (request_id, donor_id, coordinator_id, centre, appointment_date, appointment_time, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')");
        $stmt->bind_param("iiissss", $requestNumber, $donorNumber, $coordinatorId, $centre, $date, $time, $notes);
        $success = $stmt->execute();
        $stmt->close();
        // The requester sees on the Status page that a donor was found
        if ($success) {
            $update = $this->conn->prepare("UPDATE blood_requests SET status = 'Donor Matched' WHERE request_id = ?");
            $update->bind_param("i", $requestNumber);
            $update->execute();
            $update->close();
        }
        return $success;
    }

    public function getAppointments()
    {
        $sql = "SELECT a.appointment_id AS id, u.user_code AS donor_id, u.name AS donor_name, r.request_code AS request_id, a.centre, a.appointment_date, TIME_FORMAT(a.appointment_time, '%H:%i') AS appointment_time, a.status
                FROM appointments a
                JOIN donors d ON d.donor_id = a.donor_id
                JOIN users u ON u.id = d.user_id
                JOIN blood_requests r ON r.request_id = a.request_id
                ORDER BY a.appointment_date, a.appointment_time";
        $result = $this->conn->query($sql);
        $rows = array();
        if ($result) {
            while ($row = $result->fetch_assoc()) $rows[] = $row;
        }
        return $rows;
    }

    public function cancelAppointment($id)
    {
        // An invitation can be cancelled while the donor has not donated yet
        $stmt = $this->conn->prepare("UPDATE appointments SET status = 'Cancelled' WHERE appointment_id = ? AND status IN ('Pending', 'Accepted')");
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