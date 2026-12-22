<?php
// Controller: admin login and logout
// AJAX: AdminLoginController.php?action=adminLogin   and   ?action=adminLogout

require_once __DIR__ . '/AdminController.php';

class AdminLoginController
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

    public function adminLogin()
    {
        $this->admin->requirePost();
        $this->admin->checkCsrf();

        $adminCode = $this->admin->postValue("adminId");
        $password = $this->admin->passwordValue("password");
        $remember = $this->admin->postValue("remember");

        // 1. check the input
        $errors = [];
        if (preg_match('/^ADM-[0-9]{4}$/', $adminCode) != 1) {
            $errors["adminId"] = "Enter an ID in the format ADM-1001.";
        }
        if ($password == "") {
            $errors["password"] = "Enter your password.";
        }
        if (count($errors) > 0) {
            $this->admin->sendJson(['success' => false, 'errors' => $errors, 'message' => 'Please correct the highlighted fields.']);
        }

        // 2. find the admin
        $wrongMessage = "Admin ID or password is not correct.";
        $admin = $this->model->findAdminByCode($adminCode);
        if (!$admin || $admin["is_active"] != 1) {
            $this->admin->sendJson(['success' => false, 'message' => $wrongMessage]);
        }

        // 3. is the account locked?
        if ($admin["locked_until"] != "" && strtotime($admin["locked_until"]) > time()) {
            $minutes = round((strtotime($admin["locked_until"]) - time()) / 60);
            if ($minutes < 1) {
                $minutes = 1;
            }
            $this->admin->sendJson(['success' => false, 'locked' => true,
                'message' => 'Account is locked. Try again after ' . $minutes . ' minute(s).']);
        }

        // 4. check the password (the database keeps a hash)
        if (!password_verify($password, $admin["password"])) {
            $attempts = $admin["failed_attempts"] + 1;
            if ($attempts >= 3) {
                $this->model->lockAdmin($admin["id"]);
                $this->admin->sendJson(['success' => false, 'locked' => true,
                    'message' => 'Too many wrong attempts. Account is locked for 5 minutes.']);
            }
            $this->model->addFailedAttempt($admin["id"]);
            $this->admin->sendJson(['success' => false, 'message' => $wrongMessage, 'attempts_left' => 3 - $attempts]);
        }

        // 5. login is ok
        $this->model->clearFailedAttempts($admin["id"]);
        $this->admin->makeAdminSession($admin);
        if ($remember == "1") {
            $this->admin->setRememberCookie($admin);
        } else {
            $this->model->clearRememberToken($admin["id"]);
            $this->admin->deleteRememberCookie();
        }
        $this->admin->sendJson(['success' => true, 'redirect' => 'AdminDashboard.php']);
    }

    public function adminLogout()
    {
        $this->admin->requirePost();
        $this->admin->checkCsrf();

        if (isset($_SESSION["admin_id"])) {
            $this->model->clearRememberToken($_SESSION["admin_id"]);
        }
        $this->admin->deleteRememberCookie();
        session_unset();
        session_destroy();
        $this->admin->sendJson(['success' => true, 'redirect' => 'AdminLogin.php']);
    }
}

// ---- entry: runs when the browser (AJAX) asks for an action ----
if (isset($_GET["action"]) && ($_GET["action"] == "adminLogin" || $_GET["action"] == "adminLogout")) {
    session_start();
    $controller = new AdminLoginController();
    try {
        if ($_GET["action"] == "adminLogin") {
            $controller->adminLogin();
        } else {
            $controller->adminLogout();
        }
    } catch (PDOException $e) {
        $controller->showServerProblem();
    }
}
