<?php
// Controller: dashboard numbers, announcement list, new announcement
// AJAX: AdminDashboardController.php?action=...
// The controller checks the input and calls AdminModel. It has no SQL.

require_once __DIR__ . '/AdminController.php';

class AdminDashboardController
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

        if ($action == "stats") {
            $this->stats();
        } elseif ($action == "showAnnouncements") {
            $this->showAnnouncements();
        } elseif ($action == "postAnnouncement") {
            $this->postAnnouncement();
        } else {
            $this->admin->sendJsonCode(['success' => false, 'message' => 'Unknown request.'], 400);
        }
    }

    private function stats()
    {
        $numbers = $this->model->dashboardNumbers($this->admin->getBloodGroups());
        $numbers["success"] = true;
        $this->admin->sendJson($numbers);
    }

    private function showAnnouncements()
    {
        $this->admin->sendJson(['success' => true, 'list' => $this->model->recentAnnouncements(10)]);
    }

    private function postAnnouncement()
    {
        $this->admin->requirePost();
        $this->admin->checkCsrf();

        $targetText = $this->admin->postValue("targets");          // example: Donor,Requester
        $subject = $this->admin->postValue("subject");
        $message = $this->admin->postValue("announcementMessage");
        $priority = $this->admin->postValue("priority");

        $errors = [];

        $targets = [];
        if ($targetText != "") {
            $targets = explode(",", $targetText);
        }
        $targetOk = count($targets) > 0;
        foreach ($targets as $one) {
            if (!in_array($one, $this->admin->getRoles(), true)) {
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
            $this->admin->sendJson(['success' => false, 'errors' => $errors]);
        }

        $this->model->addAnnouncement($subject, $message, implode(", ", $targets), $priority, $_SESSION["admin_id"]);
        $this->admin->sendJson(['success' => true, 'message' => 'Announcement posted.']);
    }
}

// ---- entry: runs when the browser (AJAX) asks for an action ----
if (isset($_GET["action"])) {
    session_start();
    $controller = new AdminDashboardController();
    try {
        $controller->handle($_GET["action"]);
    } catch (PDOException $e) {
        $controller->showServerProblem();
    }
}
