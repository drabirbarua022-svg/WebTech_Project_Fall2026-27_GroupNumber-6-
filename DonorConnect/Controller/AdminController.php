<?php
// Controller: everything the Administrator module asks with AJAX.
// Example: AdminController.php?action=showUsers
// The controller checks the input and calls AdminModel. It has no SQL.

require_once __DIR__ . '/AuthController.php';

class AdminController
{
    private $model;
    private $auth;

    public function __construct($pdo)
    {
        $this->model = new AdminModel($pdo);
        $this->auth = new AuthController($pdo);
    }

    // answer when the database has a problem
    public function showServerProblem()
    {
        $this->auth->sendJsonCode(['success' => false, 'message' => 'Server problem. Please try again later.'], 500);
    }

    // ---------- the router: which method runs ----------

    public function handle($action)
    {
        // every action here is only for a logged in admin
        $this->auth->checkAdminAjax();

        if ($action == "stats") {
            $this->stats();
        } elseif ($action == "showAnnouncements") {
            $this->showAnnouncements();
        } elseif ($action == "postAnnouncement") {
            $this->postAnnouncement();
        } elseif ($action == "showUsers") {
            $this->showUsers();
        } elseif ($action == "toggleUser") {
            $this->toggleUser();
        } elseif ($action == "addUser") {
            $this->addUser();
        } elseif ($action == "showCoordinators") {
            $this->showCoordinators();
        } elseif ($action == "toggleCoordinator") {
            $this->toggleCoordinator();
        } elseif ($action == "suspendCoordinator") {
            $this->suspendCoordinator();
        } elseif ($action == "createCoordinator") {
            $this->createCoordinator();
        } elseif ($action == "generateReport") {
            $this->generateReport();
        } else {
            $this->auth->sendJsonCode(['success' => false, 'message' => 'Unknown request.'], 400);
        }
    }

    // ---------- validation (the same rules as the JavaScript) ----------

    private function getCities()
    {
        return ['Dhaka', 'Chattogram', 'Sylhet', 'Rajshahi', 'Khulna', 'Barishal', 'Rangpur', 'Mymensingh'];
    }

    private function getRoles()
    {
        return ['Donor', 'Requester', 'Coordinator', 'Administrator'];
    }

    private function getBloodGroups()
    {
        return ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
    }

    private function getRequestStatuses()
    {
        return ['Pending', 'Under Review', 'Donor Matched', 'Completed', 'Cancelled'];
    }

    private function isValidName($name)
    {
        return preg_match("/^[a-zA-Z][a-zA-Z .'-]{2,}$/", $name) == 1;
    }

    private function isValidEmail($email)
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false && strlen($email) <= 100;
    }

    private function isValidPassword($password)
    {
        if (strlen($password) < 8 || strlen($password) > 72) {
            return false;
        }
        return preg_match('/[A-Z]/', $password) == 1
            && preg_match('/[a-z]/', $password) == 1
            && preg_match('/[0-9]/', $password) == 1;
    }

    private function isValidPhone($phone)
    {
        return preg_match('/^01[0-9]{9}$/', $phone) == 1;
    }

    // date like 2026-12-21
    private function isValidDate($date)
    {
        if (preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $date) != 1) {
            return false;
        }
        $time = strtotime($date);
        if ($time === false) {
            return false;
        }
        // 2026-02-30 becomes 2026-03-02, so it is not the same text
        return date('Y-m-d', $time) == $date;
    }

    // ================= dashboard =================

    private function stats()
    {
        $numbers = $this->model->dashboardNumbers($this->getBloodGroups());
        $numbers["success"] = true;
        $this->auth->sendJson($numbers);
    }

    private function showAnnouncements()
    {
        $this->auth->sendJson(['success' => true, 'list' => $this->model->recentAnnouncements(10)]);
    }

    private function postAnnouncement()
    {
        $this->auth->requirePost();
        $this->auth->checkCsrf();

        $targetText = $this->auth->postValue("targets");          // example: Donor,Requester
        $subject = $this->auth->postValue("subject");
        $message = $this->auth->postValue("announcementMessage");
        $priority = $this->auth->postValue("priority");

        $errors = [];

        $targets = [];
        if ($targetText != "") {
            $targets = explode(",", $targetText);
        }
        $targetOk = count($targets) > 0;
        foreach ($targets as $one) {
            if (!in_array($one, $this->getRoles(), true)) {
                $targetOk = false;
            }
        }
        if (!$targetOk) {
            $errors["target"] = "Choose at least one target role.";
        }
        if (strlen($subject) < 5 || strlen($subject) > 60) {
            $errors["subject"] = "Subject must be 5–60 characters.";
        }
        if (strlen($message) < 15 || strlen($message) > 300) {
            $errors["announcementMessage"] = "Message must be 15–300 characters.";
        }
        if (!in_array($priority, ['Low', 'Normal', 'High'], true)) {
            $errors["priority"] = "Choose a priority.";
        }
        if (count($errors) > 0) {
            $this->auth->sendJson(['success' => false, 'errors' => $errors]);
        }

        $this->model->addAnnouncement($subject, $message, implode(", ", $targets), $priority, $_SESSION["admin_id"]);
        $this->auth->sendJson(['success' => true, 'message' => 'Announcement posted.']);
    }

    // ================= users page =================

    private function showUsers()
    {
        $found = $this->model->searchUsers(
            $this->auth->getValue("search"), $this->auth->getValue("role"), $this->auth->getValue("status"));
        $this->auth->sendJson(['success' => true, 'users' => $found, 'total' => $this->model->countAllUsers()]);
    }

    private function toggleUser()
    {
        $this->auth->requirePost();
        $this->auth->checkCsrf();

        $code = $this->auth->postValue("userCode");
        $user = $this->model->findUserByCode($code);
        if (!$user) {
            $this->auth->sendJson(['success' => false, 'message' => 'User not found.']);
        }
        // the admin must not block himself
        if ($user["user_code"] == $_SESSION["admin_code"]) {
            $this->auth->sendJson(['success' => false, 'message' => 'You cannot deactivate your own account.']);
        }
        if ($user["is_active"] == 1) {
            $this->model->changeUserStatus($code, 0);
        } else {
            $this->model->changeUserStatus($code, 1);
        }
        $this->auth->sendJson(['success' => true]);
    }

    private function addUser()
    {
        $this->auth->requirePost();
        $this->auth->checkCsrf();

        $name = $this->auth->postValue("userName");
        $email = $this->auth->postValue("userEmail");
        $role = $this->auth->postValue("userRole");
        $city = $this->auth->postValue("userCity");
        $password = $this->auth->passwordValue("userPassword");

        $errors = [];
        if (!$this->isValidName($name)) {
            $errors["userName"] = "Enter a name with at least 3 letters.";
        }
        if (!$this->isValidEmail($email) || $this->model->findUserByEmail($email)) {
            $errors["userEmail"] = "Enter a valid email that is not already used.";
        }
        if (!in_array($role, $this->getRoles(), true)) {
            $errors["userRole"] = "Choose a role.";
        }
        if (!in_array($city, $this->getCities(), true)) {
            $errors["userCity"] = "Choose a city.";
        }
        if (!$this->isValidPassword($password)) {
            $errors["userPassword"] = "Use at least 8 characters with uppercase, lowercase and a number.";
        }
        if (count($errors) > 0) {
            $this->auth->sendJson(['success' => false, 'errors' => $errors]);
        }

        $code = $this->model->addUser($name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $city);
        $this->auth->sendJson(['success' => true, 'message' => 'User added. User ID is ' . $code . '.']);
    }

    // ================= coordinators page =================

    private function showCoordinators()
    {
        $list = $this->model->getCoordinators();
        $active = 0;
        foreach ($list as $one) {
            if ($one["is_active"] == 1) {
                $active = $active + 1;
            }
        }
        $this->auth->sendJson(['success' => true, 'coordinators' => $list,
            'active' => $active, 'suspended' => count($list) - $active]);
    }

    private function toggleCoordinator()
    {
        $this->auth->requirePost();
        $this->auth->checkCsrf();

        $code = $this->auth->postValue("staffId");
        $coordinator = $this->model->findCoordinator($code);
        if (!$coordinator) {
            $this->auth->sendJson(['success' => false, 'message' => 'Coordinator not found.']);
        }
        if ($coordinator["is_active"] == 1) {
            $this->model->setCoordinatorActive($code, 0);
        } else {
            $this->model->setCoordinatorActive($code, 1);
        }
        $this->auth->sendJson(['success' => true]);
    }

    private function suspendCoordinator()
    {
        $this->auth->requirePost();
        $this->auth->checkCsrf();

        $code = $this->auth->postValue("suspendId");
        $reason = $this->auth->postValue("suspendReason");
        $details = $this->auth->postValue("suspendDetails");

        $errors = [];
        $coordinator = $this->model->findCoordinator($code);
        if (!$coordinator || $coordinator["is_active"] != 1) {
            $errors["suspendId"] = "Choose a coordinator.";
        }
        if (!in_array($reason, ['Policy violation', 'Inactive account', 'Information verification', 'Other'], true)) {
            $errors["suspendReason"] = "Choose a reason.";
        }
        if (strlen($details) < 10 || strlen($details) > 300) {
            $errors["suspendDetails"] = "Provide 10 to 300 characters of details.";
        }
        if (count($errors) > 0) {
            $this->auth->sendJson(['success' => false, 'errors' => $errors]);
        }

        $this->model->suspendCoordinator($code, $reason, $details);
        $this->auth->sendJson(['success' => true, 'message' => 'Coordinator suspended. The reason is saved.']);
    }

    private function createCoordinator()
    {
        $this->auth->requirePost();
        $this->auth->checkCsrf();

        $name = $this->auth->postValue("coordName");
        $staffId = $this->auth->postValue("staffId");
        $email = $this->auth->postValue("coordEmail");
        $phone = $this->auth->postValue("coordPhone");
        $centre = $this->auth->postValue("centre");
        $startDate = $this->auth->postValue("startDate");
        $password = $this->auth->passwordValue("coordPassword");

        $errors = [];
        if (!$this->isValidName($name)) {
            $errors["coordName"] = "Enter a valid name (at least 3 letters).";
        }
        if (preg_match('/^CO-[0-9]{4}$/', $staffId) != 1 || $this->model->findUserByCode($staffId)) {
            $errors["staffId"] = "Use a new staff ID such as CO-2007.";
        }
        if (!$this->isValidEmail($email) || $this->model->findUserByEmail($email)) {
            $errors["coordEmail"] = "Enter a valid email that is not already used.";
        }
        if (!$this->isValidPhone($phone)) {
            $errors["coordPhone"] = "Enter an 11-digit Bangladeshi mobile number.";
        }
        if (!in_array($centre, $this->getCities(), true)) {
            $errors["centre"] = "Choose a centre.";
        }
        $today = date('Y-m-d');
        $lastDay = date('Y-m-d', strtotime('+30 days'));
        if (!$this->isValidDate($startDate) || $startDate < $today || $startDate > $lastDay) {
            $errors["startDate"] = "Choose a date from today to 30 days ahead.";
        }
        if (!$this->isValidPassword($password)) {
            $errors["coordPassword"] = "Use at least 8 characters with uppercase, lowercase and a number.";
        }
        if (count($errors) > 0) {
            $this->auth->sendJson(['success' => false, 'errors' => $errors]);
        }

        $this->model->createCoordinator($staffId, $name, $email, $phone, $centre, $startDate,
            password_hash($password, PASSWORD_DEFAULT));
        $this->auth->sendJson(['success' => true, 'message' => 'Coordinator created.']);
    }

    // ================= reports page =================

    private function generateReport()
    {
        $type = $this->auth->getValue("reportType");
        $from = $this->auth->getValue("fromDate");
        $to = $this->auth->getValue("toDate");

        $errors = [];
        if (!in_array($type, ['blood', 'status', 'city', 'feedback'], true)) {
            $errors["reportType"] = "Choose a report type.";
        }
        if (!$this->isValidDate($from)) {
            $errors["fromDate"] = "Choose a start date.";
        }
        if (!$this->isValidDate($to)) {
            $errors["toDate"] = "Choose an end date.";
        }
        if (count($errors) == 0 && $from > $to) {
            $errors["fromDate"] = "From date cannot be after To date.";
        }
        if (count($errors) == 0 && $to > date('Y-m-d')) {
            $errors["toDate"] = "To date cannot be in the future.";
        }
        if (count($errors) > 0) {
            $this->auth->sendJson(['success' => false, 'errors' => $errors]);
        }

        if ($type == "blood") {
            $title = "Requests by Blood Group";
            $rows = $this->model->requestsByBlood($from, $to, $this->getBloodGroups());
        }
        if ($type == "status") {
            $title = "Requests by Status";
            $rows = $this->model->requestsByStatus($from, $to, $this->getRequestStatuses());
        }
        if ($type == "city") {
            $title = "Donors by City";
            $rows = $this->model->donorsByCity($from, $to, $this->getCities());
        }
        if ($type == "feedback") {
            $title = "Feedback Summary";
            $rows = $this->model->feedbackSummary($from, $to);
        }

        $this->auth->sendJson(['success' => true, 'title' => $title, 'rows' => $rows, 'from' => $from, 'to' => $to]);
    }
}

// ---- entry: runs when the browser (AJAX) asks for an action ----
if (isset($_GET["action"])) {
    session_start();
    $controller = new AdminController($pdo);
    try {
        $controller->handle($_GET["action"]);
    } catch (PDOException $e) {
        // the user sees a simple message, not the database error
        $controller->showServerProblem();
    }
}
