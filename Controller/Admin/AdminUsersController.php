<?php
// Controller: Users page: list, activate / deactivate, add user
// AJAX: AdminUsersController.php?action=...
// The controller checks the input and calls AdminModel. It has no SQL.

require_once __DIR__ . '/AdminController.php';

class AdminUsersController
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

        if ($action == "showUsers") {
            $this->showUsers();
        } elseif ($action == "toggleUser") {
            $this->toggleUser();
        } elseif ($action == "addUser") {
            $this->addUser();
        } else {
            $this->admin->sendJsonCode(['success' => false, 'message' => 'Unknown request.'], 400);
        }
    }

    private function showUsers()
    {
        $found = $this->model->searchUsers(
            $this->admin->getValue("search"), $this->admin->getValue("role"), $this->admin->getValue("status"));
        $this->admin->sendJson(['success' => true, 'users' => $found, 'total' => $this->model->countAllUsers()]);
    }

    private function toggleUser()
    {
        $this->admin->requirePost();
        $this->admin->checkCsrf();

        $code = $this->admin->postValue("userCode");
        $user = $this->model->findUserByCode($code);
        if (!$user) {
            $this->admin->sendJson(['success' => false, 'message' => 'User not found.']);
        }
        // the admin must not block himself
        if ($user["user_code"] == $_SESSION["admin_code"]) {
            $this->admin->sendJson(['success' => false, 'message' => 'You cannot deactivate your own account.']);
        }
        if ($user["is_active"] == 1) {
            $this->model->changeUserStatus($code, 0);
        } else {
            $this->model->changeUserStatus($code, 1);
        }
        $this->admin->sendJson(['success' => true]);
    }

    private function addUser()
    {
        $this->admin->requirePost();
        $this->admin->checkCsrf();

        $name = $this->admin->postValue("userName");
        $email = $this->admin->postValue("userEmail");
        $role = $this->admin->postValue("userRole");
        $city = $this->admin->postValue("userCity");
        $password = $this->admin->passwordValue("userPassword");

        $errors = [];
        if (!$this->admin->isValidName($name)) {
            $errors["userName"] = "Enter a name with at least 3 letters.";
        }
        if (!$this->admin->isValidEmail($email) || $this->model->findUserByEmail($email)) {
            $errors["userEmail"] = "Enter a valid email that is not already used.";
        }
        if (!in_array($role, $this->admin->getRoles(), true)) {
            $errors["userRole"] = "Choose a role.";
        }
        if (!in_array($city, $this->admin->getCities(), true)) {
            $errors["userCity"] = "Choose a city.";
        }
        if (!$this->admin->isValidPassword($password)) {
            $errors["userPassword"] = "Use at least 8 characters with uppercase, lowercase and a number.";
        }
        if (count($errors) > 0) {
            $this->admin->sendJson(['success' => false, 'errors' => $errors]);
        }

        $code = $this->model->addUser($name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $city);
        $this->admin->sendJson(['success' => true, 'message' => 'User added. User ID is ' . $code . '.']);
    }
}

// ---- entry: runs when the browser (AJAX) asks for an action ----
if (isset($_GET["action"])) {
    session_start();
    $controller = new AdminUsersController();
    try {
        $controller->handle($_GET["action"]);
    } catch (PDOException $e) {
        $controller->showServerProblem();
    }
}
