function CheckUser() {
    const username = document.getElementById("requesterUsername").value.trim();
    const response = document.getElementById("requesterUsernameError");

    if (username === "") {
        response.textContent = "";
        return;
    }

    const xhttp = new XMLHttpRequest();

    xhttp.onreadystatechange = function () {
        if (this.readyState === 4) {
            if (this.status === 200) {
                response.textContent = this.responseText;

                if (this.responseText === "Username available.") {
                    response.style.color = "#237A4B";
                } else {
                    response.style.color = "#B4233B";
                }
            } else {
                response.textContent = "Could not check username.";
                response.style.color = "#B4233B";
            }
        }
    };

    xhttp.open("POST", "../../Controller/RegistrationController.php", true);
    xhttp.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    xhttp.send("checkUser=1&username=" + encodeURIComponent(username));
}

document.addEventListener("DOMContentLoaded", function () {
    const usernameField = document.getElementById("requesterUsername");

    if (usernameField) {
        usernameField.addEventListener("input", CheckUser);
    }
});
