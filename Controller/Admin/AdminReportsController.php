<?php
// Controller: Reports page
// AJAX: AdminReportsController.php?action=...
// The controller checks the input and calls AdminModel. It has no SQL.

require_once __DIR__ . '/AdminController.php';

class AdminReportsController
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

        if ($action == "generateReport") {
            $this->generateReport();
        } else {
            $this->admin->sendJsonCode(['success' => false, 'message' => 'Unknown request.'], 400);
        }
    }

    private function generateReport()
    {
        $type = $this->admin->getValue("reportType");
        $from = $this->admin->getValue("fromDate");
        $to = $this->admin->getValue("toDate");

        $errors = [];
        if (!in_array($type, ['blood', 'status', 'city', 'feedback'], true)) {
            $errors["reportType"] = "Choose a report type.";
        }
        if (!$this->admin->isValidDate($from)) {
            $errors["fromDate"] = "Choose a start date.";
        }
        if (!$this->admin->isValidDate($to)) {
            $errors["toDate"] = "Choose an end date.";
        }
        if (count($errors) == 0 && $from > $to) {
            $errors["fromDate"] = "From date cannot be after To date.";
        }
        if (count($errors) == 0 && $to > date('Y-m-d')) {
            $errors["toDate"] = "To date cannot be in the future.";
        }
        if (count($errors) > 0) {
            $this->admin->sendJson(['success' => false, 'errors' => $errors]);
        }

        if ($type == "blood") {
            $title = "Requests by Blood Group";
            $rows = $this->model->requestsByBlood($from, $to, $this->admin->getBloodGroups());
        }
        if ($type == "status") {
            $title = "Requests by Status";
            $rows = $this->model->requestsByStatus($from, $to, $this->admin->getRequestStatuses());
        }
        if ($type == "city") {
            $title = "Donors by City";
            $rows = $this->model->donorsByCity($from, $to, $this->admin->getCities());
        }
        if ($type == "feedback") {
            $title = "Feedback Summary";
            $rows = $this->model->feedbackSummary($from, $to);
        }

        $this->admin->sendJson(['success' => true, 'title' => $title, 'rows' => $rows, 'from' => $from, 'to' => $to]);
    }
}

// ---- entry: runs when the browser (AJAX) asks for an action ----
if (isset($_GET["action"])) {
    session_start();
    $controller = new AdminReportsController();
    try {
        $controller->handle($_GET["action"]);
    } catch (PDOException $e) {
        $controller->showServerProblem();
    }
}
