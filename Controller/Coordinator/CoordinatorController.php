<?php
require_once __DIR__ . "/../../Model/Coordinator/CoordinatorModel.php";
session_start();

$ScriptName = basename($_SERVER["SCRIPT_NAME"] ?? "");
$PageMap = array("CoordinatorDashboard.php" => "dashboard", "CoordinatorSearch.php" => "search", "CoordinatorReview.php" => "review", "CoordinatorSchedule.php" => "schedule", "CoordinatorLogout.php" => "logout", "CoordinatorRegister.php" => "register");
$Page = (isset($_GET["check"]) && $_GET["check"] == "1") ? "register" : ($PageMap[$ScriptName] ?? "login");
$ValidationFiles = array("login" => "CoordinatorLoginController.php", "register" => "CoordinatorRegisterController.php", "dashboard" => "CoordinatorDashboardController.php", "search" => "CoordinatorSearchController.php", "review" => "CoordinatorReviewController.php", "schedule" => "CoordinatorScheduleController.php");
if (isset($ValidationFiles[$Page])) require_once __DIR__ . "/" . $ValidationFiles[$Page];
$Message = $_SESSION["registration_message"] ?? "";
unset($_SESSION["registration_message"]);
$Errors = array();
$Data = array();
$UserName = $_COOKIE["remember_user"] ?? "";
$Remember = isset($_COOKIE["remember_user"]);
$db = new CoordinatorModel();

if ($Page == "register" && isset($_POST["checkStaffId"])) {
    $StaffId = trim($_POST["staffId"] ?? "");
    if (validateStaffId($StaffId) != "") {
        echo "Enter a valid staff ID, for example CO-2001.";
    } elseif ($db->userExist($StaffId)) {
        echo "This staff ID is already registered.";
    } else {
        echo "This staff ID is available.";
    }
    exit();
}

if ($Page == "register") {
    $Name = ""; $UserName = "";
    if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST") {
        $Name = trim($_POST["name"] ?? "");
        $UserName = trim($_POST["staffId"] ?? "");
        $Password = $_POST["password"] ?? "";
        $ConfirmPassword = $_POST["confirmPassword"] ?? "";
        $Errors["name"] = validateName($Name);
        $Errors["staffId"] = validateStaffId($UserName);
        $Errors["password"] = validatePassword($Password);
        $Errors["confirmPassword"] = ($Password !== "" && $Password === $ConfirmPassword) ? "" : "Passwords do not match.";
        $RegistrationValid = $Errors["name"] == "" && $Errors["staffId"] == "" && $Errors["password"] == "" && $Errors["confirmPassword"] == "";
        if ($RegistrationValid && $db->userExist($UserName)) { $Errors["staffId"] = "That staff ID is already registered."; $RegistrationValid = false; }
        if ($RegistrationValid && $db->createCoordinator($Name, $UserName, $Password)) {
            $_SESSION["registration_message"] = "Account created. You can now log in.";
            header("Location: CoordinatorLogin.php");
            exit();
        } elseif ($RegistrationValid) $Message = "Account could not be created.";
    }
} elseif ($Page == "login") {
    if (!isset($_SESSION["math_total"])) {
        $first = mt_rand(2, 9);
        $second = mt_rand(2, 9);
        $_SESSION["math_total"] = $first + $second;
        $_SESSION["math_question"] = "What is " . $first . " + " . $second . "?";
    }
    if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST") {
        if (isset($_POST["newQuestion"])) {
            $first = mt_rand(2, 9);
            $second = mt_rand(2, 9);
            $_SESSION["math_total"] = $first + $second;
            $_SESSION["math_question"] = "What is " . $first . " + " . $second . "?";
        } else {
            $UserName = trim($_POST["staffId"] ?? "");
            $Password = $_POST["password"] ?? "";
            $Centre = trim($_POST["centre"] ?? "");
            $Answer = trim($_POST["mathAnswer"] ?? "");
            $Remember = isset($_POST["remember"]);
            $Errors["staffId"] = validateStaffId($UserName);
            $Errors["password"] = validatePassword($Password);
            $Errors["centre"] = in_array($Centre, array("Dhaka", "Chattogram", "Sylhet", "Rajshahi"), true) ? "" : "Choose a centre.";
            $Errors["mathAnswer"] = ($Answer !== "" && (int)$Answer === (int)$_SESSION["math_total"]) ? "" : "That answer is not correct.";
            if ($Errors["staffId"] == "" && $Errors["password"] == "" && $Errors["centre"] == "" && $Errors["mathAnswer"] == "") {
                $Coordinator = $db->loginCoordinator($UserName, $Password);
                if ($Coordinator) {
                    session_regenerate_id(true);
                    $_SESSION["loged_in"] = true;
                    $_SESSION["username"] = $UserName;
                    $_SESSION["coordinator_id"] = $Coordinator["id"];
                    $_SESSION["centre"] = $Centre;
                    if ($Remember) setcookie("remember_user", $UserName, time() + 86400 * 3, "/");
                    else setcookie("remember_user", "", time() - 86400 * 3, "/");
                    header("Location: CoordinatorDashboard.php");
                    exit();
                }
                $Message = "Login Not Okay";
            } else $Message = "Please fix the fields above.";
            $first = mt_rand(2, 9);
            $second = mt_rand(2, 9);
            $_SESSION["math_total"] = $first + $second;
            $_SESSION["math_question"] = "What is " . $first . " + " . $second . "?";
        }
    }
} else {
    if (!isset($_SESSION["loged_in"]) || $_SESSION["loged_in"] !== true) {
        header("Location: CoordinatorLogin.php");
        exit();
    }
    if ($Page == "logout") {
        $_SESSION = array();
        session_destroy();
        setcookie("remember_user", "", time() - 86400 * 3, "/");
        header("Location: CoordinatorLogin.php");
        exit();
    }
    if ($Page == "dashboard") {
        if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST") {
            if (isset($_POST["addTask"])) {
                $TaskText = trim($_POST["taskText"] ?? "");
                $Priority = $_POST["priority"] ?? "";
                if (($TaskError = validateTaskText($TaskText)) != "") $Errors["taskText"] = $TaskError;
                if (($PriorityError = validateTaskPriority($Priority)) != "") $Errors["priority"] = $PriorityError;
                if (!$Errors && $db->addTask((int)$_SESSION["coordinator_id"], $TaskText, $Priority)) $Message = "Task added.";
                else if (!$Errors) $Message = "Task could not be added.";
            } elseif (isset($_POST["updateTask"])) {
                $db->updateTask((int)($_POST["taskId"] ?? 0), (int)$_SESSION["coordinator_id"], isset($_POST["completed"]) ? 1 : 0);
            } elseif (isset($_POST["deleteTask"])) {
                $db->deleteTask((int)($_POST["taskId"] ?? 0), (int)$_SESSION["coordinator_id"]);
            }
        }
        $Data = $db->getDashboard();
        $Data["tasks"] = $db->getTasks((int)$_SESSION["coordinator_id"]);
    } elseif ($Page == "search") {
        $Name = trim($_POST["nameFilter"] ?? "");
        $Blood = trim($_POST["bloodFilter"] ?? "");
        $City = trim($_POST["cityFilter"] ?? "");
        $Available = isset($_POST["availableFilter"]);
        $HasFilter = $Name !== "" || $Blood !== "" || $City !== "" || $Available;
        if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST") {
            if ($Name !== "" && validateName($Name) !== "") $Errors["nameFilter"] = "Use at least 2 letters for the name.";
            if (!$HasFilter) $Errors["filter"] = "Choose or enter at least one filter.";
        }
        $Data["donors"] = (!$Errors && $HasFilter) ? $db->findDonors($Name, $Blood, $City, $Available) : array();
    } elseif ($Page == "review") {
        if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST") {
            $RequestId = trim($_POST["requestId"] ?? "");
            $Status = trim($_POST["newStatus"] ?? "");
            $Remarks = trim($_POST["remarks"] ?? "");
            $StatusError = validateReviewStatus($Status);
            if (!$RequestId) $Errors["request"] = "Choose a request to review.";
            if ($StatusError != "") $Errors["newStatus"] = $StatusError;
            if (strlen($Remarks) > 250) $Errors["remarks"] = "Remarks must be 250 characters or fewer.";
            if (in_array($Status, array("Needs More Information", "Closed"), true) && strlen($Remarks) < 10) $Errors["remarks"] = "Write at least 10 characters for this status.";
            if (!$Errors && $db->updateRequest($RequestId, $Status, $Remarks)) $Message = "Request review saved.";
            elseif (!$Errors) $Message = "Request review could not be saved.";
        }
        $Data["requests"] = $db->getRequests();
    } elseif ($Page == "schedule") {
        if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST") {
            if (isset($_POST["cancelAppointment"])) {
                $db->cancelAppointment((int)($_POST["appointmentId"] ?? 0));
            } else {
                $Donor = trim($_POST["donor"] ?? "");
                $Request = trim($_POST["request"] ?? "");
                $Centre = trim($_POST["centre"] ?? "");
                $Date = trim($_POST["date"] ?? "");
                $Time = trim($_POST["time"] ?? "");
                $Notes = trim($_POST["notes"] ?? "");
                $AllowedCentres = array("Dhaka", "Chattogram", "Sylhet", "Rajshahi", "Khulna", "Barishal", "Rangpur", "Mymensingh");
                if ($Donor == "") $Errors["donor"] = "Choose a donor.";
                if ($Request == "") $Errors["request"] = "Choose a request.";
                if (($CentreError = validateScheduleCentre($Centre)) != "") $Errors["centre"] = $CentreError;
                $Tomorrow = strtotime("tomorrow");
                $LastDate = strtotime("+30 days", strtotime("today"));
                $ChosenDate = strtotime($Date);
                if (!$ChosenDate || $ChosenDate < $Tomorrow || $ChosenDate > $LastDate) $Errors["date"] = "Choose a date from tomorrow to 30 days from today.";
                if (($TimeError = validateScheduleTime($Time)) != "") $Errors["time"] = $TimeError;
                if (strlen($Notes) > 200) $Errors["notes"] = "Notes must be 200 characters or fewer.";
                if (!$Errors && $db->addAppointment($Donor, $Request, $Centre, $Date, $Time, $Notes, (int)$_SESSION["coordinator_id"])) $Message = "Appointment added.";
                elseif (!$Errors) $Message = "This donor or centre time is already booked.";
            }
        }
        $Data["donors"] = $db->getDonorsForSchedule();
        $Data["requests"] = $db->getRequests();
        $Data["appointments"] = $db->getAppointments();
    }
}
?>