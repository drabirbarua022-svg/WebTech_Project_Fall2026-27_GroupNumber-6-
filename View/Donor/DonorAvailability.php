<?php
require_once __DIR__ . "/../../Controller/Donor/DonorAvailabilityController.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Manage your donation availability on DonorConnect.">
    <title>Availability | DonorConnect</title>
    <link rel="stylesheet" href="../../Design/DonorStyle.css">
</head>
<body class="donor-page">

<?php
$ActivePage = "Availability";
include __DIR__ . "/DonorNav.php";
?>

    <main class="dash-page">

        <section class="dash-welcome">
            <h2 class="dash-title">Manage Your Availability</h2>
            <p class="dash-text">Let donation coordinators know when you may be available to donate.</p>
        </section>

        <section class="card">
            <h3 class="card-heading">Current Availability Status</h3>
            <span class="badge badge-large <?php if ($CurrentStatus == "Available") { echo "badge-success"; } else { echo "badge-neutral"; } ?>" id="StatusBadge"><?php echo htmlspecialchars($CurrentStatus); ?></span>
            <p class="helper">This is your own stated availability. Medical staff decide donation eligibility.</p>
        </section>

        <section class="card">
            <form id="AvailabilityForm" method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" onsubmit="return validateAvailability()" novalidate>
                <fieldset>
                    <legend>Update Availability</legend>

                    <div class="form-group">
                        <p class="form-label">Status</p>
                        <div class="form-options">
                            <input type="radio" id="StatusAvailable" name="Status" value="Available" onchange="showSection()" <?php if ($Status == "Available") { echo "checked"; } ?>>
                            <label for="StatusAvailable">Available</label>
                            <input type="radio" id="StatusNotAvailable" name="Status" value="Not Available" onchange="showSection()" <?php if ($Status == "Not Available") { echo "checked"; } ?>>
                            <label for="StatusNotAvailable">Not Available</label>
                        </div>
                        <p class="error" id="StatusError"><?php echo $StatusError; ?></p>
                    </div>

                    <div class="<?php if ($Status != "Available") { echo "hidden"; } ?>" id="AvailableSection">
                        <div class="form-group">
                            <p class="form-label">Preferred Donation Days</p>
                            <div class="form-options">
                                <?php foreach ($DayNames as $DayName) { ?>
                                    <input type="checkbox" id="Day<?php echo $DayName; ?>" name="Days[]" value="<?php echo $DayName; ?>" <?php if (in_array($DayName, $Days)) { echo "checked"; } ?>>
                                    <label for="Day<?php echo $DayName; ?>"><?php echo $DayName; ?></label>
                                <?php } ?>
                            </div>
                            <p class="error" id="DaysError"><?php echo $DaysError; ?></p>
                        </div>

                        <div class="form-two">
                            <div class="form-group">
                                <label for="TimeSlot">Preferred Time Slot</label>
                                <select class="form-input" id="TimeSlot" name="TimeSlot">
                                    <option value="">Select time slot</option>
                                    <?php foreach ($TimeSlots as $Item) { ?>
                                        <option value="<?php echo $Item; ?>" <?php if ($TimeSlot == $Item) { echo "selected"; } ?>><?php echo $Item; ?></option>
                                    <?php } ?>
                                </select>
                                <p class="error" id="TimeSlotError"><?php echo $TimeSlotError; ?></p>
                            </div>

                            <div class="form-group">
                                <label for="Centre">Preferred Donation Centre</label>
                                <select class="form-input" id="Centre" name="Centre">
                                    <option value="">Select donation centre</option>
                                    <?php foreach ($Centres as $Item) { ?>
                                        <option value="<?php echo $Item; ?>" <?php if ($Centre == $Item) { echo "selected"; } ?>><?php echo $Item; ?></option>
                                    <?php } ?>
                                </select>
                                <p class="error" id="CentreError"><?php echo $CentreError; ?></p>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="AvailableFrom">Available From</label>
                            <input class="form-input" type="date" id="AvailableFrom" name="AvailableFrom" value="<?php echo htmlspecialchars($AvailableFrom); ?>">
                            <p class="helper">Choose a date from today up to 60 days ahead.</p>
                            <p class="error" id="AvailableFromError"><?php echo $AvailableFromError; ?></p>
                        </div>
                    </div>

                    <div class="<?php if ($Status != "Not Available") { echo "hidden"; } ?>" id="UnavailableSection">
                        <div class="form-two">
                            <div class="form-group">
                                <label for="Reason">Reason for Unavailability</label>
                                <select class="form-input" id="Reason" name="Reason">
                                    <option value="">Select a reason</option>
                                    <?php foreach ($Reasons as $Item) { ?>
                                        <option value="<?php echo $Item; ?>" <?php if ($Reason == $Item) { echo "selected"; } ?>><?php echo $Item; ?></option>
                                    <?php } ?>
                                </select>
                                <p class="error" id="ReasonError"><?php echo $ReasonError; ?></p>
                            </div>

                            <div class="form-group">
                                <label for="UnavailableUntil">Unavailable Until</label>
                                <input class="form-input" type="date" id="UnavailableUntil" name="UnavailableUntil" value="<?php echo htmlspecialchars($UnavailableUntil); ?>">
                                <p class="error" id="UnavailableUntilError"><?php echo $UnavailableUntilError; ?></p>
                            </div>
                        </div>
                    </div>

                    <p class="error" id="DuplicateError"><?php echo $DuplicateError; ?></p>
<?php if ($AvailabilityMessage != "") { ?>
                    <p class="message message-success" id="AvailabilityMessage"><?php echo $AvailabilityMessage; ?></p>
<?php } else { ?>
                    <p class="message message-success hidden" id="AvailabilityMessage"></p>
<?php } ?>

                    <input class="btn btn-inline" type="submit" name="SaveAvailability" value="Save Availability">
                </fieldset>
            </form>
        </section>

        <section class="card">
            <h3 class="card-heading">Availability Entries</h3>
            <p class="entry-count">Total Entries: <span id="EntryCount"><?php echo count($Entries); ?></span></p>

            <ul class="entry-list" id="EntryList">
                <?php foreach ($Entries as $Entry) { ?>
                    <li><?php echo htmlspecialchars(entryText($Entry)); ?></li>
                <?php } ?>
            </ul>
<?php if (count($Entries) == 0) { ?>
            <p class="dash-text" id="EmptyEntries">No availability entries have been added yet.</p>
<?php } ?>

            <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                <input class="btn btn-inline btn-secondary" type="submit" name="RemoveLast" id="RemoveButton" value="Remove Last Entry" <?php if (count($Entries) == 0) { echo "disabled"; } ?>>
            </form>
        </section>

    </main>

    <footer class="dash-footer">
        <p>DonorConnect. Connecting Donors. Supporting Lives.</p>
    </footer>

    <script src="../../JS/Common.js"></script>
    <script src="../../JS/Donor/DonorAvailability.js"></script>
</body>
</html>