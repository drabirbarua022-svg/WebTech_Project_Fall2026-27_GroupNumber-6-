<?php
// Controller: Coordinators page: list, suspend, reactivate, create
// AJAX: AdminCoordinatorsController.php?action=...
// The controller checks the input and calls AdminModel. It has no SQL.

require_once __DIR__ . '/AdminController.php';

class AdminCoordinatorsController
{
    private $model;
    private $admin;

    public function __construct()
    {
        $this->model = new AdminModel();
        $this->admin = new AdminController();
    }

    // answer when the database has a problem
    public function showServerProblem()
    {
        $this->admin->showServerProblem();
    }

    // which method runs
    public function handle($action)
    {
        // only a logged in admin can use this controller
        $this->admin->checkAdminAjax();

        if ($action == "showCoordinators") {
            $this->showCoordinators();
        } elseif ($action == "toggleCoordinator") {
            $this->toggleCoordinator();
        } elseif ($action == "suspendCoordinator") {
            $this->suspendCoordinator();
        } elseif ($action == "createCoordinator") {
            $this->createCoordinator();
        } else {
            $this->admin->sendJsonCode(['success' => false, 'message' => 'Unknown request.'], 400);
        }
    }

    private function showCoordinators()
    {
        $list = $this->model->getCoordinators();
        $active = 0;
        foreach ($list as $one) {
            if ($one["is_active"] == 1) {
                $active = $active + 1;
            }
        }
        $this->admin->sendJson(['success' => true, 'coordinators' => $list,
            'active' => $active, 'suspended' => count($list) - $active]);
    }

    private function toggleCoordinator()
    {
        $this->admin->requirePost();
        $this->admin->checkCsrf();

        $code = $this->admin->postValue("staffId");
        $coordinator = $this->model->findCoordinator($code);
        if (!$coordinator) {
            $this->admin->sendJson(['success' => false, 'message' => 'Coordinator not found.']);
        }
        if ($coordinator["is_active"] == 1) {
            $this->model->setCoordinatorActive($code, 0);
        } else {
            $this->model->setCoordinatorActive($code, 1);
        }
        $this->admin->sendJson(['success' => true]);
    }

    private function suspendCoordinator()
    {
        $this->admin->requirePost();
        $this->admin->checkCsrf();

        $code = $this->admin->postValue("suspendId");
        $reason = $this->admin->postValue("suspendReason");
        $details = $this->admin->postValue("suspendDetails");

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
            $this->admin->sendJson(['success' => false, 'errors' => $errors]);
        }

        $this->model->suspendCoordinator($code, $reason, $details);
        $this->admin->sendJson(['success' => true, 'message' => 'Coordinator suspended. The reason is saved.']);
    }

    private function createCoordinator()
    {
        $this->admin->requirePost();
        $this->admin->checkCsrf();

        $name = $this->admin->postValue("coordName");
        $staffId = $this->admin->postValue("staffId");
        $email = $this->admin->postValue("coordEmail");
        $phone = $this->admin->postValue("coordPhone");
        $centre = $this->admin->postValue("centre");
        $startDate = $this->admin->postValue("startDate");
        $password = $this->admin->passwordValue("coordPassword");

        $errors = [];
        if (!$this->admin->isValidName($name)) {
            $errors["coordName"] = "Enter a valid name (at least 3 letters).";
        }
        if (preg_match('/^CO-[0-9]{4}$/', $staffId) != 1 || $this->model->findUserByCode($staffId)) {
            $errors["staffId"] = "Use a new staff ID such as CO-2007.";
        }
        if (!$this->admin->isValidEmail($email) || $this->model->findUserByEmail($email)) {
            $errors["coordEmail"] = "Enter a valid email that is not already used.";
        }
        if (!$this->admin->isValidPhone($phone)) {
            $errors["coordPhone"] = "Enter an 11-digit Bangladeshi mobile number.";
        }
        if (!in_array($centre, $this->admin->getCities(), true)) {
            $errors["centre"] = "Choose a centre.";
        }
        $today = date('Y-m-d');
        $lastDay = date('Y-m-d', strtotime('+30 days'));
        if (!$this->admin->isValidDate($startDate) || $startDate < $today || $startDate > $lastDay) {
            $errors["startDate"] = "Choose a date from today to 30 days ahead.";
        }
        if (!$this->admin->isValidPassword($password)) {
            $errors["coordPassword"] = "Use at least 8 characters with uppercase, lowercase and a number.";
        }
        if (count($errors) > 0) {
            $this->admin->sendJson(['success' => false, 'errors' => $errors]);
        }

        $this->model->createCoordinator($staffId, $name, $email, $phone, $centre, $startDate,
            password_hash($password, PASSWORD_DEFAULT));
        $this->admin->sendJson(['success' => true, 'message' => 'Coordinator created.']);
    }
}

// ---- entry: runs when the browser (AJAX) asks for an action ----
if (isset($_GET["action"])) {
    session_start();
    $controller = new AdminCoordinatorsController();
    try {
        $controller->handle($_GET["action"]);
    } catch (PDOException $e) {
        $controller->showServerProblem();
    }
}
