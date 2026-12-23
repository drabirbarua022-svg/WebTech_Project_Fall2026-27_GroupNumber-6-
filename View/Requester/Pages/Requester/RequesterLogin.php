<?php include "../../../../Controller/Requester/LoginController.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Requester Login | DonorConnect</title>

    <link rel="stylesheet" href="../../Design/Style.css">
</head>

<body>

    <header class="header">
        <h1>DonorConnect</h1>
        <p>Connecting Blood Donors with Those in Need</p>
    </header>

    <nav class="topnav">
        <a href="../../../../index.html">Home</a>
        <a href="RequesterRegister.php">Register</a>
        <a href="RequesterLogin.php">Login</a>
    </nav>

    <main class="container">

        <section class="card">
            <h2>Requester Login</h2>
            <p>Login to access your blood request account.</p>

            <form id="requesterLoginForm" method="post" action="">

                <fieldset>
                    <legend>Login Information</legend>

                    <table>
                        <tr>
                            <td>
                                <label>Login Method:</label>
                            </td>
                            <td>
                                <label>
                                    <input type="radio"
                                           name="loginMethod"
                                           value="email"
                                           <?php if ($LoginMethod == "email") echo "checked"; ?>
                                           onchange="changeLoginMethod()">
                                    Email
                                </label>

                                <label>
                                    <input type="radio"
                                           name="loginMethod"
                                           value="phone"
                                           <?php if ($LoginMethod == "phone") echo "checked"; ?>
                                           onchange="changeLoginMethod()">
                                    Phone
                                </label>

                                <p class="error" id="loginMethodError"></p>
                            </td>
                        </tr>

                        <tr>
                            <td>
                                <label id="loginInputLabel" for="loginInput">
                                    Email Address:
                                </label>
                            </td>
                            <td>
                                <input type="text"
                                       id="loginInput"
                                       name="loginInput" value="<?php echo htmlspecialchars($LoginInput); ?>"
                                       placeholder="example@example.com">

                                <p class="error" id="loginInputError"></p>
                            </td>
                        </tr>

                        <tr>
                            <td>
                                <label for="loginPassword">Password:</label>
                            </td>
                            <td>
                                <input type="password"
                                       id="loginPassword"
                                       name="loginPassword"
                                       placeholder="Enter your password">

                                <p class="error" id="loginPasswordError"></p>
                            </td>
                        </tr>
                    </table>

                    <button type="submit" class="btn">
                        Login
                    </button>

                    <label><input type="checkbox" name="remember" value="1" <?php if ($Remember) echo "checked"; ?>> Remember Me</label>

                    <p class="error"><?php echo htmlspecialchars($Message); ?></p>
                    <?php if (isset($_GET["registered"])) echo "<p class=message>Registration successful. Please log in.</p>"; ?>

                </fieldset>

            </form>
        </section>

    </main>

    <footer class="footer">
        <p>&copy; 2026 DonorConnect. All rights reserved.</p>
    </footer>

    

<script>
function changeLoginMethod() {
    var method = document.querySelector('input[name="loginMethod"]:checked').value;
    document.getElementById("loginInputLabel").textContent = method === "email" ? "Email Address:" : "Phone Number:";
    document.getElementById("loginInput").placeholder = method === "email" ? "example@example.com" : "01XXXXXXXXX";
}
</script>
</body>
</html>
