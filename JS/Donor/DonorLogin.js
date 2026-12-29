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

function validateLogin() {
    const username = document.getElementById("Username").value.trim();
    const password = document.getElementById("Password").value;

    const usernameError = document.getElementById("UsernameError");
    const passwordError = document.getElementById("PasswordError");
    const loginError = document.getElementById("LoginError");

    let isValid = true;

    usernameError.textContent = "";
    passwordError.textContent = "";
    loginError.textContent = "";

    if (username === "") {
        usernameError.textContent = "Username is required.";
        isValid = false;
    } else if (isValidUsername(username) === false) {
        usernameError.textContent = "Username must be 4 to 20 characters (letters, numbers, underscore).";
        isValid = false;
    }

    if (password === "") {
        passwordError.textContent = "Password is required.";
        isValid = false;
    } else if (password.length < 8) {
        passwordError.textContent = "Password must contain at least 8 characters.";
        isValid = false;
    }

    return isValid;
}

function togglePassword() {
    const passwordInput = document.getElementById("Password");
    const showBox = document.getElementById("ShowPassword");

    if (showBox.checked) {
        passwordInput.type = "text";
    } else {
        passwordInput.type = "password";
    }
}

function toggleForgot() {
    const note = document.getElementById("ForgotNote");

    if (note.style.display === "block") {
        note.style.display = "none";
    } else {
        note.style.display = "block";
    }

    return false;
}