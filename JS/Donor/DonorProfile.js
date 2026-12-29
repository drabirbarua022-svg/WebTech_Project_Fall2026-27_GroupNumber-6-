function countDigits(text) {
    let count = 0;
    for (let i = 0; i < text.length; i++) {
        if (text[i] >= "0" && text[i] <= "9") {
            count++;
        }
    }
    return count;
}

function isValidEmail(email) {
    const atPosition = email.indexOf("@");
    const dotPosition = email.lastIndexOf(".");

    if (email.indexOf(" ") !== -1) {
        return false;
    }
    if (atPosition < 1) {
        return false;
    }
    if (dotPosition < atPosition + 2) {
        return false;
    }
    if (dotPosition === email.length - 1) {
        return false;
    }
    return true;
}

function isValidPhone(phone) {
    if (phone.length !== 11) {
        return false;
    }
    if (phone.slice(0, 2) !== "01") {
        return false;
    }
    if (phone[2] < "3" || phone[2] > "9") {
        return false;
    }
    if (countDigits(phone) !== 11) {
        return false;
    }
    return true;
}

function getCurrentEmail() {
    return document.getElementById("ProfileEmail").textContent;
}

function getCurrentPhone() {
    return document.getElementById("ProfilePhone").textContent;
}

function getCurrentCity() {
    return document.getElementById("ProfileCity").textContent;
}

function clearEditErrors() {
    document.getElementById("EditEmailError").textContent = "";
    document.getElementById("EditPhoneError").textContent = "";
    document.getElementById("EditCityError").textContent = "";
    document.getElementById("EditChangeError").textContent = "";
}

function showEditForm() {
    document.getElementById("EditEmail").value = getCurrentEmail();
    document.getElementById("EditPhone").value = getCurrentPhone();
    document.getElementById("EditCity").value = getCurrentCity();

    clearEditErrors();

    document.getElementById("ProfileMessage").style.display = "none";
    document.getElementById("EditButton").style.display = "none";
    document.getElementById("EditForm").style.display = "block";
}

function hideEditForm() {
    document.getElementById("EditForm").style.display = "none";
    document.getElementById("EditButton").style.display = "inline-block";
}

function validateEdit() {
    const email = document.getElementById("EditEmail").value;
    const phone = document.getElementById("EditPhone").value;
    const city = document.getElementById("EditCity").value;

    let isValid = true;

    clearEditErrors();

    if (email === "") {
        document.getElementById("EditEmailError").textContent = "Email is required.";
        isValid = false;
    } else if (isValidEmail(email) === false) {
        document.getElementById("EditEmailError").textContent = "Please enter a valid email, such as name@example.com.";
        isValid = false;
    }

    if (phone === "") {
        document.getElementById("EditPhoneError").textContent = "Phone number is required.";
        isValid = false;
    } else if (isValidPhone(phone) === false) {
        document.getElementById("EditPhoneError").textContent = "Phone number must be 11 digits and start with 013 to 019.";
        isValid = false;
    }

    if (city === "") {
        document.getElementById("EditCityError").textContent = "Please select a city.";
        isValid = false;
    }

    if (email === getCurrentEmail() && phone === getCurrentPhone() && city === getCurrentCity()) {
        document.getElementById("EditChangeError").textContent = "Please change at least one field before saving.";
        isValid = false;
    }

    return isValid;
}