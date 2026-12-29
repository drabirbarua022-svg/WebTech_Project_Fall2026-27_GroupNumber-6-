<?php
require_once __DIR__ . "/../AuthCheck.php";
require_once __DIR__ . "/../../Model/Donor/DonorModel.php";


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
                <div class="form-actions appointment-actions" id="Actions<?php echo $Id; ?>">
                    <button class="btn btn-inline" type="button" onclick="acceptAppointment(<?php echo $Id; ?>)">Accept</button>
                    <button class="btn btn-inline btn-secondary" type="button" onclick="startDecline(<?php echo $Id; ?>)">Decline</button>
                </div>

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


if (isset($_POST["loadAppointments"]) || isset($_POST["acceptAppointment"]) || isset($_POST["declineAppointment"])) {

    if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "Donor") {
        echo "<p class='error'>Your session has ended. Please log in again.</p>";
        exit();
    }

    $DonorModel = new DonorModel();
    $DonorId = $_SESSION["donor_id"];
    $Message = "";
    $Error = "";

    $Filters = ["All", "Pending", "Accepted", "Declined"];
    $Filter = $_POST["status"] ?? "All";
    if (!in_array($Filter, $Filters)) {
        $Filter = "All";
    }

    if (isset($_POST["acceptAppointment"]) || isset($_POST["declineAppointment"])) {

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

    showAppointmentArea($DonorModel, $DonorId, $Filter, $Message, $Error);
    exit();
}


requireRole("Donor", "DonorLogin.php");

$DonorModel = new DonorModel();
$DonorId = $_SESSION["donor_id"];
?>