<?php
// Model: all database work of the Administrator module.
// Admins, donors, requesters and coordinators are rows of the users table.
class AdminModel
{
    private $pdo;

    // The connection settings (host, port, database name, user, password) come from
    // Model/DbConfig.php, the one settings file the whole project shares.
    public function __construct()
    {
        require __DIR__ . "/../DbConfig.php";
        $dsn  = "mysql:host=" . $DB_HOST . ";port=" . $DB_PORT . ";dbname=" . $DB_NAME . ";charset=utf8mb4";
        $user = $DB_USER;
        $pass = $DB_PASS;

        try {
            $this->pdo = new PDO($dsn, $user, $pass);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            // real prepared statements: the SQL and the values go to MySQL separately
            $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        } catch (PDOException $e) {
            die("Connection failed.");
        }
    }

    // ================= admin login =================

    // returns the row, or false when there is no such admin
    public function findAdminByCode($code)
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, user_code, name, password, is_active, failed_attempts, locked_until, remember_token
             FROM users WHERE user_code = ? AND role = 'Administrator'");
        $stmt->execute([$code]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findAdminById($id)
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, user_code, name FROM users
             WHERE id = ? AND role = 'Administrator' AND is_active = 1");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function addFailedAttempt($id)
    {
        $stmt = $this->pdo->prepare("UPDATE users SET failed_attempts = failed_attempts + 1 WHERE id = ?");
        $stmt->execute([$id]);
    }

    // lock for 5 minutes
    public function lockAdmin($id)
    {
        $until = date('Y-m-d H:i:s', time() + 300);
        $stmt = $this->pdo->prepare("UPDATE users SET locked_until = ?, failed_attempts = 0 WHERE id = ?");
        $stmt->execute([$until, $id]);
    }

    public function clearFailedAttempts($id)
    {
        $stmt = $this->pdo->prepare("UPDATE users SET failed_attempts = 0, locked_until = '' WHERE id = ?");
        $stmt->execute([$id]);
    }

    public function saveRememberToken($id, $tokenHash)
    {
        $stmt = $this->pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
        $stmt->execute([$tokenHash, $id]);
    }

    public function clearRememberToken($id)
    {
        $stmt = $this->pdo->prepare("UPDATE users SET remember_token = '' WHERE id = ?");
        $stmt->execute([$id]);
    }

    // ================= users page =================

    public function searchUsers($search, $role, $status)
    {
        // The SQL text is only fixed words. The values go in with "?".
        $sql = "SELECT user_code, name, email, role, city, is_active FROM users WHERE id > 0";
        $params = [];

        if ($search != '') {
            $sql = $sql . " AND (user_code LIKE ? OR name LIKE ? OR email LIKE ?)";
            $like = "%" . $search . "%";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ($role != '') {
            $sql = $sql . " AND role = ?";
            $params[] = $role;
        }
        if ($status == 'Active') {
            $sql = $sql . " AND is_active = 1";
        }
        if ($status == 'Inactive') {
            $sql = $sql . " AND is_active = 0";
        }
        $sql = $sql . " ORDER BY id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Requesters have their own login table (Requester module), so they are read from requesters.
        // Their code is REQ- and 4000 + requester_id, for example REQ-4001.
        if ($role == '' || $role == 'Requester') {
            $sql = "SELECT CONCAT('REQ-', 4000 + requester_id) AS user_code, name, email, 'Requester' AS role, city, is_active
                    FROM requesters WHERE requester_id > 0";
            $params = [];
            if ($search != '') {
                $sql = $sql . " AND (CONCAT('REQ-', 4000 + requester_id) LIKE ? OR name LIKE ? OR email LIKE ?)";
                $like = "%" . $search . "%";
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
            }
            if ($status == 'Active') {
                $sql = $sql . " AND is_active = 1";
            }
            if ($status == 'Inactive') {
                $sql = $sql . " AND is_active = 0";
            }
            $sql = $sql . " ORDER BY requester_id";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $users = array_merge($users, $stmt->fetchAll(PDO::FETCH_ASSOC));
        }
        return $users;
    }

    public function countAllUsers()
    {
        $users = $this->pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $requesters = $this->pdo->query("SELECT COUNT(*) FROM requesters")->fetchColumn();
        return $users + $requesters;
    }

    public function findUserByCode($code)
    {
        $stmt = $this->pdo->prepare("SELECT id, user_code, name, role, is_active FROM users WHERE user_code = ?");
        $stmt->execute([$code]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Not in users: a requester code such as REQ-4001 means requester_id 1
        if (!$user && substr($code, 0, 4) == 'REQ-') {
            $requesterId = (int)substr($code, 4) - 4000;
            $stmt = $this->pdo->prepare(
                "SELECT requester_id AS id, CONCAT('REQ-', 4000 + requester_id) AS user_code, name, 'Requester' AS role, is_active
                 FROM requesters WHERE requester_id = ?");
            $stmt->execute([$requesterId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        }
        return $user;
    }

    public function findUserByEmail($email)
    {
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Saves a new user and gives a user code like DN-1011. Returns the code.
    public function addUser($name, $email, $passwordHash, $role, $city)
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO users (user_code, name, email, phone, password, role, city, blood_group, start_date,
                                is_active, suspend_reason, suspend_details, failed_attempts, locked_until,
                                remember_token, created_at)
             VALUES ('', ?, ?, '', ?, ?, ?, '', '', 1, '', '', 0, '', '', ?)");
        $stmt->execute([$name, $email, $passwordHash, $role, $city, date('Y-m-d H:i:s')]);

        $id = $this->pdo->lastInsertId();
        $prefixes = ['Donor' => 'DN-', 'Requester' => 'REQ-', 'Coordinator' => 'CO-', 'Administrator' => 'ADM-'];
        $code = $prefixes[$role] . (1000 + $id);

        $stmt = $this->pdo->prepare("UPDATE users SET user_code = ? WHERE id = ?");
        $stmt->execute([$code, $id]);
        return $code;
    }

    public function changeUserStatus($code, $status)
    {
        if ($status == 1) {
            // active again, so the old suspend reason is not needed
            $sql = "UPDATE users SET is_active = 1, suspend_reason = '', suspend_details = '' WHERE user_code = ?";
        } else {
            $sql = "UPDATE users SET is_active = 0 WHERE user_code = ?";
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$code]);

        // No users row changed: a requester code such as REQ-4001 is saved in requesters
        if ($stmt->rowCount() == 0 && substr($code, 0, 4) == 'REQ-') {
            $requesterId = (int)substr($code, 4) - 4000;
            $stmt = $this->pdo->prepare("UPDATE requesters SET is_active = ? WHERE requester_id = ?");
            $stmt->execute([$status, $requesterId]);
        }
    }

    // ================= dashboard =================

    public function dashboardNumbers($bloodGroups)
    {
        $stmt = $this->pdo->query("SELECT role, is_active, blood_group FROM users");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $numbers = ['donors' => 0, 'requesters' => 0, 'coordinators' => 0, 'inactive' => 0, 'blood' => []];
        foreach ($bloodGroups as $group) {
            $numbers['blood'][$group] = 0;
        }

        foreach ($rows as $row) {
            if ($row['role'] == 'Donor') {
                $numbers['donors'] = $numbers['donors'] + 1;
                if (in_array($row['blood_group'], $bloodGroups, true)) {
                    $numbers['blood'][$row['blood_group']] = $numbers['blood'][$row['blood_group']] + 1;
                }
            }
            if ($row['role'] == 'Requester') {
                $numbers['requesters'] = $numbers['requesters'] + 1;
            }
            if ($row['role'] == 'Coordinator') {
                $numbers['coordinators'] = $numbers['coordinators'] + 1;
            }
            if ($row['is_active'] == 0) {
                $numbers['inactive'] = $numbers['inactive'] + 1;
            }
        }

        // Requesters are counted from their own table (Requester module)
        $stmt = $this->pdo->query("SELECT is_active FROM requesters");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $numbers['requesters'] = $numbers['requesters'] + 1;
            if ($row['is_active'] == 0) {
                $numbers['inactive'] = $numbers['inactive'] + 1;
            }
        }
        return $numbers;
    }

    public function addAnnouncement($subject, $message, $targets, $priority, $adminId)
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO announcements (subject, message, targets, priority, posted_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$subject, $message, $targets, $priority, $adminId, date('Y-m-d H:i:s')]);
    }

    // the newest announcements first, at most $howMany
    public function recentAnnouncements($howMany)
    {
        $stmt = $this->pdo->query("SELECT subject, message, targets, priority, created_at FROM announcements ORDER BY id");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $list = [];
        for ($i = count($rows) - 1; $i >= 0 && count($list) < $howMany; $i = $i - 1) {
            $row = $rows[$i];
            $row['date'] = substr($row['created_at'], 0, 10);
            $list[] = $row;
        }
        return $list;
    }

    // ================= coordinators page =================
    // coordinators are users with role = 'Coordinator'; the city column is the centre

    public function getCoordinators()
    {
        $stmt = $this->pdo->query(
            "SELECT user_code, name, email, phone, city, start_date, is_active
             FROM users WHERE role = 'Coordinator' ORDER BY id");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findCoordinator($code)
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, user_code, is_active FROM users WHERE user_code = ? AND role = 'Coordinator'");
        $stmt->execute([$code]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function createCoordinator($code, $name, $email, $phone, $centre, $startDate, $passwordHash)
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO users (user_code, name, email, phone, password, role, city, blood_group, start_date,
                                is_active, suspend_reason, suspend_details, failed_attempts, locked_until,
                                remember_token, created_at)
             VALUES (?, ?, ?, ?, ?, 'Coordinator', ?, '', ?, 1, '', '', 0, '', '', ?)");
        $stmt->execute([$code, $name, $email, $phone, $passwordHash, $centre, $startDate, date('Y-m-d H:i:s')]);
    }

    // suspend with a reason (from the Suspend form)
    public function suspendCoordinator($code, $reason, $details)
    {
        $stmt = $this->pdo->prepare(
            "UPDATE users SET is_active = 0, suspend_reason = ?, suspend_details = ?
             WHERE user_code = ? AND role = 'Coordinator'");
        $stmt->execute([$reason, $details, $code]);
    }

    // suspend (0) or reactivate (1) from the table button
    public function setCoordinatorActive($code, $status)
    {
        if ($status == 1) {
            $sql = "UPDATE users SET is_active = 1, suspend_reason = '', suspend_details = ''
                    WHERE user_code = ? AND role = 'Coordinator'";
        } else {
            $sql = "UPDATE users SET is_active = 0 WHERE user_code = ? AND role = 'Coordinator'";
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$code]);
    }

    // ================= reports page =================

    // count how many times each name is found in one column of the rows
    private function countNames($rows, $column, $names)
    {
        $result = [];
        foreach ($names as $name) {
            $result[] = [$name, 0];
        }
        foreach ($rows as $row) {
            for ($i = 0; $i < count($result); $i++) {
                if ($result[$i][0] == $row[$column]) {
                    $result[$i][1] = $result[$i][1] + 1;
                }
            }
        }
        return $result;
    }

    public function requestsByBlood($from, $to, $names)
    {
        $stmt = $this->pdo->prepare("SELECT blood_group FROM blood_requests WHERE created_at >= ? AND created_at <= ?");
        $stmt->execute([$from . " 00:00:00", $to . " 23:59:59"]);
        return $this->countNames($stmt->fetchAll(PDO::FETCH_ASSOC), 'blood_group', $names);
    }

    public function requestsByStatus($from, $to, $names)
    {
        $stmt = $this->pdo->prepare("SELECT status FROM blood_requests WHERE created_at >= ? AND created_at <= ?");
        $stmt->execute([$from . " 00:00:00", $to . " 23:59:59"]);
        return $this->countNames($stmt->fetchAll(PDO::FETCH_ASSOC), 'status', $names);
    }

    public function donorsByCity($from, $to, $names)
    {
        $stmt = $this->pdo->prepare(
            "SELECT city FROM users WHERE role = 'Donor' AND created_at >= ? AND created_at <= ?");
        $stmt->execute([$from . " 00:00:00", $to . " 23:59:59"]);
        return $this->countNames($stmt->fetchAll(PDO::FETCH_ASSOC), 'city', $names);
    }

    public function feedbackSummary($from, $to)
    {
        // The Requester module saves feedback in requester_feedback; recommendation is 'Yes' or 'No'
        $stmt = $this->pdo->prepare("SELECT rating, recommendation FROM requester_feedback WHERE created_at >= ? AND created_at <= ?");
        $stmt->execute([$from . " 00:00:00", $to . " 23:59:59"]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $total = count($rows);
        $sum = 0;
        $recommend = 0;
        foreach ($rows as $row) {
            $sum = $sum + $row['rating'];
            if ($row['recommendation'] == 'Yes') {
                $recommend = $recommend + 1;
            }
        }
        $average = 0;
        if ($total > 0) {
            $average = round($sum / $total, 1);
        }
        return [['Average rating', $average], ['Total feedback', $total], ['Would recommend', $recommend]];
    }
}