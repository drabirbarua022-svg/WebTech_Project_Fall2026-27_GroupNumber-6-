<?php
require_once __DIR__ . "/../../Controller/Donor/DonorLoginController.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Log in to your DonorConnect donor account.">
    <title>Donor Login | DonorConnect</title>
    <link rel="stylesheet" href="../../Design/DonorStyle.css">
</head>
<body class="donor-page">

    <main class="login-page">

        <section class="login-intro">
            <h1 class="login-brand">DonorConnect</h1>
            <p class="login-tagline">Connecting Donors. Supporting Lives.</p>
            <a class="login-home-link" href="../../index.html">Back to Home</a>
        </section>

        <section class="card">

            <nav class="card-tabs">
                <a class="active" href="DonorLogin.php">Login</a>
                <a href="DonorRegister.php">Register</a>
            </nav>

<?php if ($RegisteredMessage != "") { ?>
            <p class="message message-success"><?php echo $RegisteredMessage; ?></p>
<?php } ?>

            <form id="LoginForm" method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" onsubmit="return validateLogin()" novalidate>
                <fieldset>
                    <legend>Donor Login</legend>
                    <p class="card-intro">Welcome back to DonorConnect</p>

                    <div class="form-group">
                        <label for="Username">Username</label>
                        <input class="form-input" type="text" id="Username" name="Username" placeholder="Enter your username" value="<?php echo htmlspecialchars($Username); ?>">
                        <p class="error" id="UsernameError"><?php echo $UsernameError; ?></p>
                    </div>

                    <div class="form-group">
                        <label for="Password">Password</label>
                        <input class="form-input" type="password" id="Password" name="Password" placeholder="Enter your password">
                        <p class="error" id="PasswordError"><?php echo $PasswordError; ?></p>
                    </div>

                    <div class="form-row">
                        <div class="form-check">
                            <input type="checkbox" id="ShowPassword" onchange="togglePassword()">
                            <label for="ShowPassword">Show Password</label>
                        </div>
                        <a href="#" id="ForgotLink" onclick="return toggleForgot()">Forgot Password?</a>
                    </div>

                    <p class="message hidden" id="ForgotNote">Password recovery is not available in this demonstration.</p>

                    <div class="form-check">
                        <input type="checkbox" id="Remember" name="Remember" value="Yes" <?php if ($Remember) { echo "checked"; } ?>>
                        <label for="Remember">Remember my username</label>
                    </div>

                    <p class="error" id="LoginError"><?php echo $LoginError; ?></p>

                    <input class="btn" type="submit" id="LoginButton" value="Login">
                </fieldset>
            </form>

            <p class="form-note">New to DonorConnect? <a href="DonorRegister.php">Register here</a></p>
        </section>

    </main>

    <script src="../../JS/Common.js"></script>
    <script src="../../JS/Donor/DonorLogin.js"></script>
</body>
</html>