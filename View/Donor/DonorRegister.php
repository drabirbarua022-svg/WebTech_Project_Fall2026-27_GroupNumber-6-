<?php
require_once __DIR__ . "/../../Controller/Donor/DonorRegisterController.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Register as a blood donor with DonorConnect.">
    <title>Donor Registration | DonorConnect</title>
    <link rel="stylesheet" href="../../Design/DonorStyle.css">
</head>
<body class="donor-page">

    <header class="site-header">
        <h1 class="site-brand">DonorConnect</h1>
        <a class="site-header-link" href="../../index.html">Back to Home</a>
    </header>

    <main class="register-page">

        <section class="card" id="RegisterCard">

            <nav class="card-tabs">
                <a href="DonorLogin.php">Login</a>
                <a class="active" href="DonorRegister.php">Register</a>
            </nav>

            <div class="drop-circle">
                <div class="drop"></div>
            </div>
            <h2 class="page-title">Become a Blood Donor</h2>
            <p class="card-intro">Register with DonorConnect and help support people in need of blood donation.</p>

            <form id="RegisterForm" method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" onsubmit="return validateRegister()" novalidate>

                <fieldset>
                    <legend>Personal Information</legend>

                    <div class="form-group">
                        <label for="FullName">Full Name</label>
                        <input class="form-input" type="text" id="FullName" name="FullName" placeholder="Enter your full name" value="<?php echo htmlspecialchars($FullName); ?>">
                        <p class="error" id="FullNameError"><?php echo $FullNameError; ?></p>
                    </div>

                    <div class="form-two">
                        <div class="form-group">
                            <label for="DOB">Date of Birth</label>
                            <input class="form-input" type="date" id="DOB" name="DOB" onchange="showAge()" value="<?php echo htmlspecialchars($DOB); ?>">
                            <p class="helper" id="AgeDisplay"></p>
                            <p class="error" id="DOBError"><?php echo $DOBError; ?></p>
                        </div>

                        <div class="form-group">
                            <label for="BloodGroup">Blood Group</label>
                            <select class="form-input" id="BloodGroup" name="BloodGroup">
                                <option value="">Select blood group</option>
                                <?php foreach ($BloodGroups as $Group) { ?>
                                    <option value="<?php echo $Group; ?>" <?php if ($BloodGroup == $Group) { echo "selected"; } ?>><?php echo $Group; ?></option>
                                <?php } ?>
                            </select>
                            <p class="error" id="BloodGroupError"><?php echo $BloodGroupError; ?></p>
                        </div>
                    </div>

                    <div class="form-group">
                        <p class="form-label">Gender</p>
                        <div class="form-options">
                            <input type="radio" id="GenderMale" name="Gender" value="Male" <?php if ($Gender == "Male") { echo "checked"; } ?>>
                            <label for="GenderMale">Male</label>
                            <input type="radio" id="GenderFemale" name="Gender" value="Female" <?php if ($Gender == "Female") { echo "checked"; } ?>>
                            <label for="GenderFemale">Female</label>
                            <input type="radio" id="GenderOther" name="Gender" value="Other" <?php if ($Gender == "Other") { echo "checked"; } ?>>
                            <label for="GenderOther">Other</label>
                        </div>
                        <p class="error" id="GenderError"><?php echo $GenderError; ?></p>
                    </div>
                </fieldset>

                <fieldset>
                    <legend>Contact Information</legend>

                    <div class="form-two">
                        <div class="form-group">
                            <label for="Email">Email</label>
                            <input class="form-input" type="email" id="Email" name="Email" placeholder="name@example.com" value="<?php echo htmlspecialchars($Email); ?>" onchange="CheckEmail()">
                            <p class="helper" id="EmailCheck"></p>
                            <p class="error" id="EmailError"><?php echo $EmailError; ?></p>
                        </div>

                        <div class="form-group">
                            <label for="Phone">Phone Number</label>
                            <input class="form-input" type="text" id="Phone" name="Phone" placeholder="01XXXXXXXXX" value="<?php echo htmlspecialchars($Phone); ?>">
                            <p class="error" id="PhoneError"><?php echo $PhoneError; ?></p>
                        </div>
                    </div>

                    <div class="form-two">
                        <div class="form-group">
                            <label for="City">City</label>
                            <select class="form-input" id="City" name="City">
                                <option value="">Select city</option>
                                <?php foreach ($Cities as $CityName) { ?>
                                    <option value="<?php echo $CityName; ?>" <?php if ($City == $CityName) { echo "selected"; } ?>><?php echo $CityName; ?></option>
                                <?php } ?>
                            </select>
                            <p class="error" id="CityError"><?php echo $CityError; ?></p>
                        </div>

                        <div class="form-group">
                            <label for="LastDonation">Last Donation Date (optional)</label>
                            <input class="form-input" type="date" id="LastDonation" name="LastDonation" value="<?php echo htmlspecialchars($LastDonation); ?>">
                            <p class="error" id="LastDonationError"><?php echo $LastDonationError; ?></p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="Address">Address</label>
                        <textarea class="form-input" id="Address" name="Address" rows="3" placeholder="House, road, area"><?php echo htmlspecialchars($Address); ?></textarea>
                        <p class="error" id="AddressError"><?php echo $AddressError; ?></p>
                    </div>

                    <div class="form-group">
                        <p class="form-label">Preferred Contact Methods</p>
                        <div class="form-options">
                            <input type="checkbox" id="ContactEmail" name="ContactMethod[]" value="Email" <?php if (in_array("Email", $ContactMethods)) { echo "checked"; } ?>>
                            <label for="ContactEmail">Email</label>
                            <input type="checkbox" id="ContactPhone" name="ContactMethod[]" value="Phone Call" <?php if (in_array("Phone Call", $ContactMethods)) { echo "checked"; } ?>>
                            <label for="ContactPhone">Phone Call</label>
                            <input type="checkbox" id="ContactSMS" name="ContactMethod[]" value="SMS" <?php if (in_array("SMS", $ContactMethods)) { echo "checked"; } ?>>
                            <label for="ContactSMS">SMS</label>
                        </div>
                        <p class="error" id="ContactMethodError"><?php echo $ContactMethodError; ?></p>
                    </div>
                </fieldset>

                <fieldset>
                    <legend>Account Information</legend>

                    <div class="form-group">
                        <label for="Username">Username</label>
                        <input class="form-input" type="text" id="Username" name="Username" placeholder="Choose a username" value="<?php echo htmlspecialchars($Username); ?>" oninput="CheckUser()">
                        <p class="helper" id="UsernameCheck"></p>
                        <p class="error" id="UsernameError"><?php echo $UsernameError; ?></p>
                    </div>

                    <div class="form-two">
                        <div class="form-group">
                            <label for="Password">Password</label>
                            <input class="form-input" type="password" id="Password" name="Password" placeholder="At least 8 characters" oninput="checkStrength()">
                            <p class="helper" id="PasswordStrength"></p>
                            <p class="error" id="PasswordError"><?php echo $PasswordError; ?></p>
                        </div>

                        <div class="form-group">
                            <label for="ConfirmPassword">Confirm Password</label>
                            <input class="form-input" type="password" id="ConfirmPassword" name="ConfirmPassword" placeholder="Type the password again" oninput="checkConfirm()">
                            <p class="error" id="ConfirmPasswordError"><?php echo $ConfirmPasswordError; ?></p>
                        </div>
                    </div>

                    <div class="form-check">
                        <input type="checkbox" id="ShowPasswords" onchange="togglePasswords()">
                        <label for="ShowPasswords">Show Passwords</label>
                    </div>

                    <div class="form-check">
                        <input type="checkbox" id="Eligibility" name="Eligibility" value="Yes" <?php if ($Eligibility == "Yes") { echo "checked"; } ?>>
                        <label for="Eligibility">I understand that medical staff determine my eligibility to donate blood.</label>
                    </div>
                    <p class="error" id="EligibilityError"><?php echo $EligibilityError; ?></p>
                </fieldset>

                <p class="error" id="RegisterError"><?php echo $RegisterError; ?></p>

                <input class="btn" type="submit" value="Register as Donor">

            </form>

            <p class="form-note">Already registered? <a href="DonorLogin.php">Login here</a></p>
        </section>

    </main>

    <script src="../../JS/Common.js"></script>
    <script src="../../JS/Donor/DonorRegister.js"></script>
</body>
</html>