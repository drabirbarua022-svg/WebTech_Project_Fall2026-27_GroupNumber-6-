function CheckUser()
{
    var username = document.getElementById("requesterUsername").value;
    var response = document.getElementById("requesterUsernameError");
    var xhttp = new XMLHttpRequest();

    if (username == "") {
        response.innerHTML = "";
        return;
    }

    xhttp.onreadystatechange = function () {
        if (this.readyState == 4 && this.status == 200) {
            response.innerHTML = this.responseText;
        } else if (this.readyState == 4) {
            response.innerHTML = "Error" + this.responseText;
        }
    };

    xhttp.open("POST", "../../../../Controller/Requester/RegistrationController.php", false);
    xhttp.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    xhttp.send("checkUser=1&username=" + encodeURIComponent(username));
}

window.onload = function () {
    var usernameField = document.getElementById("requesterUsername");
    if (usernameField) {
        usernameField.onkeyup = CheckUser;
    }
};
