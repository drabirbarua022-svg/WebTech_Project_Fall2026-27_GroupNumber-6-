<?php
// Controller: login, logout, session, cookie, CSRF token.
// The View pages and AdminController also use this class for the session check.
// Other roles (Donor, Requester, Coordinator) can add their own login methods here.
//
// AJAX:  AuthController.php?action=adminLogin   and   ?action=adminLogout

date_default_timezone_set('Asia/Dhaka');

require_once __DIR__ . '/../Models/database.php';
require_once __DIR__ . '/../Models/AdminModel.php';

class AuthController
{
    private $admins;

    public function __construct($pdo)
    {
        $this->admins = new AdminModel($pdo);
    }

    // ================= small helpers =================

    // send the answer to the browser as JSON (the AJAX answer)
    public function sendJson($data)
    {
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    public function sendJsonCode($data, $code)
    {
        http_response_code($code);
        $this->sendJson($data);
    }

    public function requirePost()
    {
        if ($_SERVER["REQUEST_METHOD"] != "POST") {
            $this->sendJsonCode(['success' => false, 'message' => 'Wrong request type.'], 405);
        }
    }

    // text from $_POST, spaces removed from both sides
    public function postValue($name)
    {
        if (isset($_POST[$name]) && is_string($_POST[$name])) {
            return trim($_POST[$name]);
        }
        return "";
    }

    // password from $_POST (no trim)
    public function passwordValue($name)
    {
        if (isset($_POST[$name]) && is_string($_POST[$name])) {
            return $_POST[$name];
        }
        return "";
    }

    // text from $_GET
    public function getValue($name)
    {
        if (isset($_GET[$name]) && is_string($_GET[$name])) {
            return trim($_GET[$name]);
        }
        return "";
    }

    // ================= CSRF token =================
    // Every POST must bring the secret token of the session.
    // Another website does not know it, so it cannot send a fake POST.

    public function getCsrfToken()
    {
        if (!isset($_SESSION["csrf"])) {
            $_SESSION["csrf"] = bin2hex(random_bytes(32));
        }
        return $_SESSION["csrf"];
    }

    public function checkCsrf()
    {
        $sent = $this->postValue("csrf_token");
        if (!isset($_SESSION["csrf"]) || !hash_equals($_SESSION["csrf"], $sent)) {
            $this->sendJsonCode(['success' => false, 'message' => 'Security check failed. Please reload the page.'], 403);
        }
    }

    // ================= admin session =================

    private function makeAdminSession($admin)
    {
        session_regenerate_id(true);       // new session id after login
        $_SESSION["admin_id"] = $admin["id"];
        $_SESSION["admin_code"] = $admin["user_code"];
        $_SESSION["admin_name"] = $admin["name"];
        $_SESSION["last_active"] = time();
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }

    private function clearAdminSession()
    {
        unset($_SESSION["admin_id"]);
        unset($_SESSION["admin_code"]);
        unset($_SESSION["admin_name"]);
        unset($_SESSION["last_active"]);
    }

    public function isAdminLoggedIn()
    {
        if (isset($_SESSION["admin_id"])) {
            $timeGone = time() - $_SESSION["last_active"];
            $admin = $this->admins->findAdminById($_SESSION["admin_id"]);   // still an active admin?
            if ($timeGone <= 1800 && $admin) {                              // 30 minutes
                $_SESSION["last_active"] = time();
                return true;
            }
            $this->clearAdminSession();
        }
        return $this->loginWithCookie();
    }

    // For View pages. Not logged in = go to the login page.
    public function checkAdminPage()
    {
        if (!$this->isAdminLoggedIn()) {
            header("Location: AdminLogin.php");
            exit;
        }
    }

    // For AJAX. Not logged in = JSON answer, the JavaScript opens the login page.
    public function checkAdminAjax()
    {
        if (!$this->isAdminLoggedIn()) {
            $this->sendJsonCode(['success' => false, 'login_needed' => true, 'message' => 'Please login again.'], 401);
        }
    }

    // ================= remember me cookie =================

    private function setRememberCookie($admin)
    {
        $token = bin2hex(random_bytes(32));
        // the database keeps only a hash of the token, the cookie keeps the token
        $this->admins->saveRememberToken($admin["id"], password_hash($token, PASSWORD_DEFAULT));
        setcookie("admin_remember", $admin["user_code"] . ":" . $token, [
            "expires"  => time() + 86400 * 7,
            "path"     => "/",
            "httponly" => true,
            "samesite" => "Lax"
        ]);
    }

    private function deleteRememberCookie()
    {
        setcookie("admin_remember", "", time() - 3600, "/");
    }

    private function loginWithCookie()
    {
        if (!isset($_COOKIE["admin_remember"]) || !is_string($_COOKIE["admin_remember"])) {
            return false;
        }
        $parts = explode(":", $_COOKIE["admin_remember"]);
        if (count($parts) != 2) {
            $this->deleteRememberCookie();
            return false;
        }
        $admin = $this->admins->findAdminByCode($parts[0]);
        if ($admin && $admin["is_active"] == 1 && $admin["remember_token"] != ""
            && password_verify($parts[1], $admin["remember_token"])) {
            $this->makeAdminSession($admin);
            return true;
        }
        $this->deleteRememberCookie();
        return false;
    }

    // ================= actions =================

    public function adminLogin()
    {
        $this->requirePost();
        $this->checkCsrf();

        $adminCode = $this->postValue("adminId");
        $password = $this->passwordValue("password");
        $remember = $this->postValue("remember");

        // 1. check the input
        $errors = [];
        if (preg_match('/^ADM-[0-9]{4}$/', $adminCode) != 1) {
            $errors["adminId"] = "Enter an ID in the format ADM-1001.";
        }
        if ($password == "") {
            $errors["password"] = "Enter your password.";
        }
        if (count($errors) > 0) {
            $this->sendJson(['success' => false, 'errors' => $errors, 'message' => 'Please correct the highlighted fields.']);
        }

        // 2. find the admin
        $wrongMessage = "Admin ID or password is not correct.";
        $admin = $this->admins->findAdminByCode($adminCode);
        if (!$admin || $admin["is_active"] != 1) {
            $this->sendJson(['success' => false, 'message' => $wrongMessage]);
        }

        // 3. is the account locked?
        if ($admin["locked_until"] != "" && strtotime($admin["locked_until"]) > time()) {
            $minutes = round((strtotime($admin["locked_until"]) - time()) / 60);
            if ($minutes < 1) {
                $minutes = 1;
            }
            $this->sendJson(['success' => false, 'locked' => true,
                'message' => 'Account is locked. Try again after ' . $minutes . ' minute(s).']);
        }

        // 4. check the password (the database keeps a hash)
        if (!password_verify($password, $admin["password"])) {
            $attempts = $admin["failed_attempts"] + 1;
            if ($attempts >= 3) {
                $this->admins->lockAdmin($admin["id"]);
                $this->sendJson(['success' => false, 'locked' => true,
                    'message' => 'Too many wrong attempts. Account is locked for 5 minutes.']);
            }
            $this->admins->addFailedAttempt($admin["id"]);
            $this->sendJson(['success' => false, 'message' => $wrongMessage, 'attempts_left' => 3 - $attempts]);
        }

        // 5. login is ok
        $this->admins->clearFailedAttempts($admin["id"]);
        $this->makeAdminSession($admin);
        if ($remember == "1") {
            $this->setRememberCookie($admin);
        } else {
            $this->admins->clearRememberToken($admin["id"]);
            $this->deleteRememberCookie();
        }
        $this->sendJson(['success' => true, 'redirect' => 'AdminDashboard.php']);
    }

    public function adminLogout()
    {
        $this->requirePost();
        $this->checkCsrf();

        if (isset($_SESSION["admin_id"])) {
            $this->admins->clearRememberToken($_SESSION["admin_id"]);
        }
        $this->deleteRememberCookie();
        session_unset();
        session_destroy();
        $this->sendJson(['success' => true, 'redirect' => 'AdminLogin.php']);
    }
}

// ---- entry: only when the browser asks for one of the two login actions ----
if (isset($_GET["action"]) && ($_GET["action"] == "adminLogin" || $_GET["action"] == "adminLogout")) {
    session_start();
    $controller = new AuthController($pdo);
    try {
        if ($_GET["action"] == "adminLogin") {
            $controller->adminLogin();
        } else {
            $controller->adminLogout();
        }
    } catch (PDOException $e) {
        // the user sees a simple message, not the database error
        $controller->sendJsonCode(['success' => false, 'message' => 'Server problem. Please try again later.'], 500);
    }
}
