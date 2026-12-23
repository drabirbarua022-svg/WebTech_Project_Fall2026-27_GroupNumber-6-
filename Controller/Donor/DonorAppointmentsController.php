<?php
// DonorAppointmentsController.php
// Controller for View/Donor/DonorAppointments.php
//
// This file has two jobs:
// 1. AJAX: JS/Donor/DonorAppointments.js sends a request here with XMLHttpRequest
//    (filter the list, accept an invitation or decline one). PHP does the work,
//    echoes the new HTML for the appointments area and stops. The page does not reload.
// 2. Page guard: when the page itself is opened, only a logged-in donor may see it.

require_once __DIR__ . "/../AuthCheck.php";
require_once __DIR__ . "/../../Model/Donor/DonorModel.php";


// ===== Helper functions =====

// Checks the decline reason. Returns "" when it is fine, or an error message.
function validateDeclineReason($Reason)
{
    if ($Reason == "") {
        return "Please write a reason for declining.";
    }
    if (strlen($Reason) < 10 || strlen($Reason) > 200) {
        return "The reason must contain 10 to 200 characters.";
    }
    return "";
}

// Chooses the badge colour for a status
function badgeClass($Status)
{
    if ($Status == "Accepted") {
        return "badge badge-success";
    }
    if ($Status == "Declined") {
        return "badge badge-danger";
    }
    return "badge badge-warning";
}

// Prints the whole appointments area: the three counters, the filter, a message, and one card per invitation.
// The view calls it when the page opens, and the AJAX requests call it again after every change.
// Every value from the database goes through htmlspecialchars(), so it can never run as HTML.
function showAppointmentArea($DonorModel, $DonorId, $Filter, $Message, $Error)
{
    $Appointments = $DonorModel->getAppointments($DonorId, $Filter);
    ?>
        <section class="dash-row">
            <div class="card stat-card">
                <p class="stat-label">Pending Invitations</p>
                <p class="stat-value" id="CountPending"><?php echo $DonorModel->countAppointments($DonorId, "Pending"); ?></p>
            </div>
            <div class="card stat-card">
                <p class="stat-label">Accepted Invitations</p>
                <p class="stat-value" id="CountAccepted"><?php echo $DonorModel->countAppointments($DonorId, "Accepted"); ?></p>
            </div>
            <div class="card stat-card">
                <p class="stat-label">Declined Invitations</p>
                <p class="stat-value" id="CountDeclined"><?php echo $DonorModel->countAppointments($DonorId, "Declined"); ?></p>
            </div>
        </section>

        <div class="form-group filter-group">
            <label for="StatusFilter">Filter Appointments</label>
            <select class="form-input" id="StatusFilter" name="StatusFilter" onchange="changeFilter()">
<?php foreach (["All" => "All Appointments", "Pending" => "Pending", "Accepted" => "Accepted", "Declined" => "Declined"] as $Value => $Label) { ?>
                <option value="<?php echo $Value; ?>" <?php if ($Filter == $Value) { echo "selected"; } ?>><?php echo $Label; ?></option>
<?php } ?>
            </select>
        </div>

<?php if ($Message != "") { ?>
        <p class="message message-success" id="AppointmentMessage"><?php echo $Message; ?></p>
<?php } ?>
        <p class="error" id="AppointmentError"><?php echo $Error; ?></p>

        <section id="AppointmentList">
<?php foreach ($Appointments as $Row) { $Id = $Row["appointment_id"]; ?>
            <div class="card appointment-card">
                <div class="appointment-top">
                    <h3 class="card-heading">Donation Invitation</h3>
                    <span class="<?php echo badgeClass($Row["status"]); ?>"><?php echo htmlspecialchars($Row["status"]); ?></span>
                </div>

                <p class="appointment-line">Appointment ID: APT-<?php echo 5000 + $Id; ?></p>
                <p class="appointment-line">Donation Centre: <?php echo htmlspecialchars($Row["centre"]); ?></p>
                <p class="appointment-line">Blood Group Needed: <?php echo htmlspecialchars($Row["blood_group"]); ?></p>
                <p class="appointment-line">Donation Type: <?php echo htmlspecialchars($Row["donation_type"]); ?></p>
                <p class="appointment-line">Appointment Date: <?php echo date("d M Y", strtotime($Row["appointment_date"])); ?></p>
                <p class="appointment-line">Appointment Time: <?php echo date("g:i A", strtotime($Row["appointment_time"])); ?></p>
                <p class="appointment-line">Urgency: <?php echo htmlspecialchars($Row["urgency"]); ?></p>
<?php if ($Row["notes"] != "") { ?>
                <p class="appointment-line">Notes: <?php echo htmlspecialchars($Row["notes"]); ?></p>
<?php } ?>
<?php if ($Row["status"] == "Declined") { ?>
                <p class="appointment-line">Decline Reason: <?php echo htmlspecialchars($Row["decline_reason"]); ?></p>
<?php } ?>

<?php if ($Row["status"] == "Pending") { ?>
                <!-- Only Pending invitations can be answered -->
                <div class="form-actions appointment-actions" id="Actions<?php echo $Id; ?>">
                    <button class="btn btn-inline" type="button" onclick="acceptAppointment(<?php echo $Id; ?>)">Accept</button>
                    <button class="btn btn-inline btn-secondary" type="button" onclick="startDecline(<?php echo $Id; ?>)">Decline</button>
                </div>

                <!-- The decline form stays hidden until Decline is clicked -->
                <div class="decline-form" id="DeclineBox<?php echo $Id; ?>" style="display: none;">
                    <div class="form-group">
                        <label for="DeclineReason<?php echo $Id; ?>">Reason for Declining</label>
                        <textarea class="form-input" id="DeclineReason<?php echo $Id; ?>" rows="3" placeholder="Write 10 to 200 characters"></textarea>
                        <p class="error" id="DeclineReasonError<?php echo $Id; ?>"></p>
                    </div>
                    <div class="form-actions">
                        <button class="btn btn-inline" type="button" onclick="confirmDecline(<?php echo $Id; ?>)">Confirm Decline</button>
                        <button class="btn btn-inline btn-secondary" type="button" onclick="cancelDecline(<?php echo $Id; ?>)">Cancel</button>
                    </div>
                </div>
<?php } ?>
            </div>
<?php } ?>
        </section>

<?php if (count($Appointments) == 0) { ?>
        <p class="card" id="EmptyAppointments">No appointments match this filter.</p>
<?php } ?>
    <?php
}


// ===== 1. AJAX requests =====
// Each request sends a flag (like checkUser=1 on the Register page) and the current filter.

if (isset($_POST["loadAppointments"]) || isset($_POST["acceptAppointment"]) || isset($_POST["declineAppointment"])) {

    // A logged-out visitor gets a short message instead of the cards
    if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "Donor") {
        echo "<p class='error'>Your session has ended. Please log in again.</p>";
        exit();
    }

    $DonorModel = new DonorModel();
    $DonorId = $_SESSION["donor_id"];
    $Message = "";
    $Error = "";

    // The filter must be one of the four options in the dropdown
    $Filters = ["All", "Pending", "Accepted", "Declined"];
    $Filter = $_POST["status"] ?? "All";
    if (!in_array($Filter, $Filters)) {
        $Filter = "All";
    }

    if (isset($_POST["acceptAppointment"]) || isset($_POST["declineAppointment"])) {

        // The id must be a whole number above 0
        $AppointmentId = filter_var($_POST["id"] ?? "", FILTER_VALIDATE_INT);

        if ($AppointmentId === false || $AppointmentId < 1) {
            $Error = "This invitation could not be found.";
        } else if (isset($_POST["acceptAppointment"])) {
            if ($DonorModel->answerAppointment($AppointmentId, $DonorId, "Accepted", null)) {
                $Message = "Invitation APT-" . (5000 + $AppointmentId) . " accepted.";
            } else {
                $Error = "This invitation can no longer be answered.";
            }
        } else {
            $Reason = trim($_POST["reason"] ?? "");
            $Error = validateDeclineReason($Reason);

            if ($Error == "") {
                if ($DonorModel->answerAppointment($AppointmentId, $DonorId, "Declined", $Reason)) {
                    $Message = "Invitation APT-" . (5000 + $AppointmentId) . " declined.";
                } else {
                    $Error = "This invitation can no longer be answered.";
                }
            }
        }
    }

    // Send back the new appointments area and stop
    showAppointmentArea($DonorModel, $DonorId, $Filter, $Message, $Error);
    exit();
}


// ===== 2. Page guard =====

// Only a logged-in donor may open the Appointments page
requireRole("Donor", "DonorLogin.php");

// Values for the first view of the page
$DonorModel = new DonorModel();
$DonorId = $_SESSION["donor_id"];
?>