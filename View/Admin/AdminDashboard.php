<?php
session_start();
require_once __DIR__ . '/../../Controller/Admin/AdminController.php';
$admin = new AdminController();
$admin->checkAdminPage();
$csrfToken = $admin->getCsrfToken();
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta id="csrfToken" content="<?php echo htmlspecialchars($csrfToken); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Administrator Dashboard | DonorConnect</title><link rel="stylesheet" href="../Design/Style.css">
<link rel="stylesheet" href="../Design/AdminStyle.css">
</head>
<body class="admin-dashboard"><header class="site-header"><div class="brand">🩸 DonorConnect</div><span>Administrator Portal · <?php echo htmlspecialchars($_SESSION['admin_name']); ?></span></header>
<nav class="topnav"><a href="AdminDashboard.php">Dashboard</a><a href="AdminUsers.php">Users</a><a href="AdminCoordinators.php">Coordinators</a><a href="AdminReports.php">Reports</a><a href="#" id="logoutLink">Logout</a></nav><main class="container">
<h2>Administrator Dashboard</h2>
<p class="muted">A quick overview of DonorConnect data.</p>
<div class="stats-grid" id="stats"></div>
<section class="card">
  <h3>Donors by Blood Group</h3><div id="bloodChart" class="bar-chart"></div>
</section>
<section class="card">
  <h3>Post an Announcement</h3>
  <form id="announcementForm" novalidate>
    <fieldset><legend>Target roles</legend><div class="checks">
      <label><input type="checkbox" name="target" value="Donor"> Donors</label>
      <label><input type="checkbox" name="target" value="Requester"> Requesters</label>
      <label><input type="checkbox" name="target" value="Coordinator"> Coordinators</label>
      <label><input type="checkbox" name="target" value="Administrator"> Administrators</label>
    </div><p class="error" id="targetError"></p></fieldset>
    <label for="subject">Subject</label><input id="subject" maxlength="60">
    <p class="error" id="subjectError"></p>
    <label for="announcementMessage">Message</label><textarea id="announcementMessage" maxlength="300" rows="4"></textarea>
    <p class="hint" id="messageCount">0 / 300 characters</p><p class="error" id="announcementMessageError"></p>
    <label for="priority">Priority</label><select id="priority"><option value="">Choose priority</option><option>Low</option><option>Normal</option><option>High</option></select>
    <p class="error" id="priorityError"></p>
    <button class="btn" type="submit">Post announcement</button><p id="announcementFeedback" class="message"></p>
  </form>
</section>
<section class="card"><h3>Recent Announcements</h3><div id="announcementList"></div></section>
</main><footer class="site-footer">DonorConnect · Medical staff decide donor eligibility.</footer>
<script src="../../JS/Common.js"></script>
<script src="../../JS/Admin/AdminCommon.js"></script>
<script src="../../JS/Admin/AdminDashboard.js"></script>
</body></html>