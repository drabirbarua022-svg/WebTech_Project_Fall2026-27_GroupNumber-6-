<?php
session_start();
require_once __DIR__ . '/../../Controller/Admin/AdminController.php';
$admin = new AdminController();
// already logged in (session or remember me cookie) = go to dashboard
if ($admin->isAdminLoggedIn()) {
    header('Location: AdminDashboard.php');
    exit;
}
$csrfToken = $admin->getCsrfToken();
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8">
<meta id="csrfToken" content="<?php echo htmlspecialchars($csrfToken); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Administrator Login | DonorConnect</title>
<link rel="stylesheet" href="../Design/Style.css">
<link rel="stylesheet" href="../Design/AdminStyle.css">
</head>
<body class="admin-login">
<header class="site-header"><div class="brand">🩸 DonorConnect</div>
<div class="admin-header-right">
    <span>Administrator Portal</span>
    <a href="../../index.html" class="admin-home-btn">Home Page</a>
</div>
</header>
<main>
<section class="card narrow">
  <h2>Administrator Login</h2>
  <p class="muted">Sign in to manage the DonorConnect system.</p>
  <form id="loginForm" novalidate>
    <label for="adminId">Admin ID</label>
    <input id="adminId" placeholder="ADM-1001" autocomplete="username">
    <p class="error" id="adminIdError"></p>
    <label for="password">Password</label>
    <div class="password-row"><input id="password" type="password" placeholder="Enter password" autocomplete="current-password"><button class="btn secondary" type="button" id="togglePassword">Show</button></div>
    <p class="error" id="passwordError"></p>
    <div class="checks"><label><input type="checkbox" id="remember"> Keep me logged in for 7 days</label></div>
    <p id="attempts" class="notice">3 attempts remaining.</p>
    <div id="locked" class="alert hidden"></div>
    <button class="btn" id="loginButton" type="submit">Login</button>
    <p id="loginMessage" class="message" aria-live="polite"></p>
  </form>
  <p class="hint">Sample login: ADM-1001 / Admin123</p>
</section>
</main><footer class="site-footer">DonorConnect · Medical staff decide donor eligibility.</footer>

<script src="../../JS/Common.js"></script>
<script src="../../JS/Admin/AdminCommon.js"></script>
<script src="../../JS/Admin/AdminLogin.js"></script>
</body></html>
