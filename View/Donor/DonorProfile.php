<?php
require_once __DIR__ . "/../../Controller/Donor/DonorProfileController.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Your DonorConnect donor profile.">
    <title>My Profile | DonorConnect</title>
    <link rel="stylesheet" href="../../Design/DonorStyle.css">
</head>
<body class="donor-page">

<?php
$ActivePage = "Profile";
include __DIR__ . "/DonorNav.php";
?>

    <main class="dash-page">

        <section class="dash-welcome">
            <h2 class="dash-title">Welcome back, <span id="WelcomeName"><?php echo htmlspecialchars($Profile["full_name"]); ?></span>!</h2>
            <p class="dash-text">Here's an overview of your blood donation journey.</p>
        </section>

        <section class="dash-row">
            <div class="card stat-card">
                <p class="stat-label">Blood Group</p>
                <p class="stat-value" id="StatBloodGroup"><?php echo htmlspecialchars($Profile["blood_group"]); ?></p>
            </div>
            <div class="card stat-card">
                <p class="stat-label">Total Donations</p>
                <p class="stat-value" id="StatDonations"><?php echo $TotalDonations; ?></p>
            </div>
            <div class="card stat-card">
                <p class="stat-label">Availability Preference</p>
                <p class="stat-value">
                    <span class="<?php if ($Profile["availability_status"] == "Available") { echo "badge badge-success"; } else { echo "badge badge-neutral"; } ?>" id="StatAvailability"><?php echo htmlspecialchars($Profile["availability_status"]); ?></span>
                </p>
            </div>
        </section>

        <section class="card">
            <div class="profile-top">
                <div class="initial-badge" id="ProfileInitial"><?php echo htmlspecialchars(substr($Profile["full_name"], 0, 1)); ?></div>
                <h3 class="card-heading">My Donor Profile</h3>
            </div>

            <table class="summary-table">
                <tr><th>Full Name</th><td id="ProfileName"><?php echo htmlspecialchars($Profile["full_name"]); ?></td></tr>
                <tr><th>Donor ID</th><td id="ProfileID"><?php echo $DonorCode; ?></td></tr>
                <tr><th>Blood Group</th><td id="ProfileBloodGroup"><?php echo htmlspecialchars($Profile["blood_group"]); ?></td></tr>
                <tr><th>City</th><td id="ProfileCity"><?php echo htmlspecialchars($Profile["city"]); ?></td></tr>
                <tr><th>Phone</th><td id="ProfilePhone"><?php echo htmlspecialchars($Profile["phone"]); ?></td></tr>
                <tr><th>Email</th><td id="ProfileEmail"><?php echo htmlspecialchars($Profile["email"]); ?></td></tr>
                <tr><th>Total Donations</th><td id="ProfileDonations"><?php echo $TotalDonations; ?></td></tr>
                <tr><th>Last Donation</th><td id="ProfileLastDonation"><?php if ($Profile["last_donation_date"] == null) { echo "Not given"; } else { echo date("d M Y", strtotime($Profile["last_donation_date"])); } ?></td></tr>
            </table>

<?php if ($ProfileMessage != "") { ?>
            <p class="message message-success" id="ProfileMessage"><?php echo $ProfileMessage; ?></p>
<?php } else { ?>
            <p class="message message-success hidden" id="ProfileMessage"></p>
<?php } ?>

            <button class="btn btn-inline <?php if ($ShowEditForm) { echo "hidden"; } ?>" type="button" id="EditButton" onclick="showEditForm()">Edit Profile</button>

            <form class="edit-form <?php if ($ShowEditForm == false) { echo "hidden"; } ?>" id="EditForm" method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" onsubmit="return validateEdit()" novalidate>
                <fieldset>
                    <legend>Edit Profile</legend>

                    <div class="form-two">
                        <div class="form-group">
                            <label for="EditEmail">Email</label>
                            <input class="form-input" type="email" id="EditEmail" name="EditEmail" value="<?php echo htmlspecialchars($EditEmail); ?>">
                            <p class="error" id="EditEmailError"><?php echo $EditEmailError; ?></p>
                        </div>

                        <div class="form-group">
                            <label for="EditPhone">Phone</label>
                            <input class="form-input" type="text" id="EditPhone" name="EditPhone" value="<?php echo htmlspecialchars($EditPhone); ?>">
                            <p class="error" id="EditPhoneError"><?php echo $EditPhoneError; ?></p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="EditCity">City</label>
                        <select class="form-input" id="EditCity" name="EditCity">
                            <option value="">Select city</option>
                            <?php foreach ($Cities as $CityName) { ?>
                                <option value="<?php echo $CityName; ?>" <?php if ($EditCity == $CityName) { echo "selected"; } ?>><?php echo $CityName; ?></option>
                            <?php } ?>
                        </select>
                        <p class="error" id="EditCityError"><?php echo $EditCityError; ?></p>
                    </div>

                    <p class="error" id="EditChangeError"><?php echo $EditChangeError; ?></p>

                    <div class="form-actions">
                        <input class="btn btn-inline" type="submit" value="Save Changes">
                        <button class="btn btn-inline btn-secondary" type="button" onclick="hideEditForm()">Cancel</button>
                    </div>
                </fieldset>
            </form>
        </section>

        <section class="card">
            <h3 class="card-heading">Donation History</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Donation Date</th>
                        <th>Donation Centre</th>
                        <th>Donation Type</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="HistoryBody">
<?php if (count($History) == 0) { ?>
                    <tr><td colspan="4">No donation history is available.</td></tr>
<?php } else { ?>
<?php foreach ($History as $Record) { ?>
                    <tr>
                        <td><?php echo date("d M Y", strtotime($Record["appointment_date"])); ?></td>
                        <td><?php echo htmlspecialchars($Record["centre"]); ?></td>
                        <td><?php echo htmlspecialchars($Record["donation_type"]); ?></td>
                        <td><span class="badge badge-success"><?php echo htmlspecialchars($Record["status"]); ?></span></td>
                    </tr>
<?php } ?>
<?php } ?>
                </tbody>
            </table>
        </section>

        <h2 class="section-heading">Manage Your Donations</h2>

        <section class="dash-row">
            <div class="card action-card">
                <h3 class="card-heading">Manage Availability</h3>
                <p class="dash-text">Update your preferred donation days and availability status.</p>
                <a class="btn" href="DonorAvailability.php">Manage Availability</a>
            </div>
            <div class="card action-card">
                <h3 class="card-heading">Donation Appointments</h3>
                <p class="dash-text">Review and respond to donation invitations.</p>
                <a class="btn" href="DonorAppointments.php">View Appointments</a>
            </div>
        </section>

    </main>

    <footer class="dash-footer">
        <p>DonorConnect. Connecting Donors. Supporting Lives.</p>
    </footer>

    <script src="../../JS/Common.js"></script>
    <script src="../../JS/Donor/DonorProfile.js"></script>
</body>
</html>