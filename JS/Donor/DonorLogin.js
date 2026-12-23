// Donor Login script (View/Donor/DonorLogin.php)

// True when every character is a letter, a digit or an underscore
// and the length is 4 to 20 (the same rule as PHP)
function isValidUsername(username) {
    if (username.length < 4 || username.length > 20) {
        return false;
    }

    for (let i = 0; i < username.length; i++) {
        const ch = username[i].toLowerCase();
        const isLetter = ch >= "a" && ch <= "z";
        const isDigit = ch >= "0" && ch <= "9";

        if (isLetter === false && isDigit === false && ch !== "_") {
            return false;
        }
    }

    return true;
}

// Runs when the Login button is clicked
function validateLogin() {
    const username = document.getElementById("Username").value.trim();
    const password = document.getElementById("Password").value;

    const usernameError = document.getElementById("UsernameError");
    const passwordError = document.getElementById("PasswordError");
    const loginError = document.getElementById("LoginError");

    let isValid = true;

    // Start again from the normal state
    usernameError.textContent = "";
    passwordError.textContent = "";
    loginError.textContent = "";

    // Step 1: check the username
    if (username === "") {
        usernameError.textContent = "Username is required.";
        isValid = false;
    } else if (isValidUsername(username) === false) {
        usernameError.textContent = "Username must be 4 to 20 characters (letters, numbers, underscore).";
        isValid = false;
    }

    // Step 2: check the password
    if (password === "") {
        passwordError.textContent = "Password is required.";
        isValid = false;
    } else if (password.length < 8) {
        passwordError.textContent = "Password must contain at least 8 characters.";
        isValid = false;
    }

    // true sends the form to PHP, false keeps it on the page.
    // PHP checks both fields again on the server.
    return isValid;
}

// Runs when the Show Password checkbox changes
function togglePassword() {
    const passwordInput = document.getElementById("Password");
    const showBox = document.getElementById("ShowPassword");

    if (showBox.checked) {
        passwordInput.type = "text";
    } else {
        passwordInput.type = "password";
    }
}

// Runs when the Forgot Password link is clicked
function toggleForgot() {
    const note = document.getElementById("ForgotNote");

    if (note.style.display === "block") {
        note.style.display = "none";
    } else {
        note.style.display = "block";
    }

    // false stops the link from jumping to the top of the page
    return false;
}