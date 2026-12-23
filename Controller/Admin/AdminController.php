<?php
// Controller (shared part) of the Administrator module.
// The five admin controllers use this class for: JSON answer, request values,
// session check, remember me cookie, CSRF token and validation.
// It has no SQL. SQL is only in Models/AdminModel.php.

date_default_timezone_set('Asia/Dhaka');

require_once __DIR__ . '/../../Model/Admin/AdminModel.php';

class AdminController
{
    private $model;

    public function __construct()
    {
        $this->model = new AdminModel();
    }

    // answer when the database has a problem
    public function showServerProblem()
    {
        $this->sendJsonCode(['success' => false, 'message' => 'Server problem. Please try again later.'], 500);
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

    public function makeAdminSession($admin)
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
            $admin = $this->model->findAdminById($_SESSION["admin_id"]);   // still an active admin?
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

    public function setRememberCookie($admin)
    {
        $token = bin2hex(random_bytes(32));
        // the database keeps only a hash of the token, the cookie keeps the token
        $this->model->saveRememberToken($admin["id"], password_hash($token, PASSWORD_DEFAULT));
        setcookie("admin_remember", $admin["user_code"] . ":" . $token, [
            "expires"  => time() + 86400 * 7,
            "path"     => "/",
            "httponly" => true,
            "samesite" => "Lax"
        ]);
    }

    public function deleteRememberCookie()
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
        $admin = $this->model->findAdminByCode($parts[0]);
        if ($admin && $admin["is_active"] == 1 && $admin["remember_token"] != ""
            && password_verify($parts[1], $admin["remember_token"])) {
            $this->makeAdminSession($admin);
            return true;
        }
        $this->deleteRememberCookie();
        return false;
    }

    // ================= validation (the same rules as the JavaScript) =================

    public function getCities()
    {
        return ['Dhaka', 'Chattogram', 'Sylhet', 'Rajshahi', 'Khulna', 'Barishal', 'Rangpur', 'Mymensingh'];
    }

    public function getRoles()
    {
        return ['Donor', 'Requester', 'Coordinator', 'Administrator'];
    }

    public function getBloodGroups()
    {
        return ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
    }

    public function getRequestStatuses()
    {
        return ['Pending', 'Under Review', 'Donor Matched', 'Completed', 'Cancelled'];
    }

    public function isValidName($name)
    {
        return preg_match("/^[a-zA-Z][a-zA-Z .'-]{2,}$/", $name) == 1;
    }

    public function isValidEmail($email)
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false && strlen($email) <= 100;
    }

    public function isValidPassword($password)
    {
        if (strlen($password) < 8 || strlen($password) > 72) {
            return false;
        }
        return preg_match('/[A-Z]/', $password) == 1
            && preg_match('/[a-z]/', $password) == 1
            && preg_match('/[0-9]/', $password) == 1;
    }

    public function isValidPhone($phone)
    {
        return preg_match('/^01[0-9]{9}$/', $phone) == 1;
    }

    // date like 2026-12-21
    public function isValidDate($date)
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
}
