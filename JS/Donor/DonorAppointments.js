// Donor Appointments script (View/Donor/DonorAppointments.php)
// The cards are printed by PHP. This file uses AJAX (XMLHttpRequest) to send the
// filter, Accept and Decline to DonorAppointmentsController.php. PHP sends back the
// new HTML for the appointments area, and it replaces the old area without reloading the page.

// ---------- AJAX ----------

// Sends one request to PHP and puts the answer into the AppointmentArea div
function sendAppointmentRequest(postData) {
    let area = document.getElementById("AppointmentArea");
    let filter = document.getElementById("StatusFilter").value;
    let xhttp = new XMLHttpRequest();

    xhttp.onreadystatechange = function () {
        // readyState 4 = the answer has fully arrived, status 200 = OK
        if (this.readyState == 4 && this.status == 200) {
            area.innerHTML = this.responseText;
        } else if (this.readyState == 4) {
            document.getElementById("AppointmentError").textContent = "Could not reach the server. Please try again.";
        }
    };

    // true = asynchronous: the page keeps responding while the server answers
    xhttp.open("POST", "../../Controller/Donor/DonorAppointmentsController.php", true);
    xhttp.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    xhttp.send(postData + "&status=" + encodeURIComponent(filter));
}

// ---------- Events ----------

// Runs when the filter dropdown changes
function changeFilter() {
    sendAppointmentRequest("loadAppointments=1");
}

// Runs when Accept is clicked
function acceptAppointment(id) {
    sendAppointmentRequest("acceptAppointment=1&id=" + id);
}

// Runs when Decline is clicked: hides the buttons and shows the reason form of that card
function startDecline(id) {
    document.getElementById("Actions" + id).style.display = "none";
    document.getElementById("DeclineBox" + id).style.display = "block";
}

// Runs when Cancel is clicked: hides the reason form and shows the buttons again
function cancelDecline(id) {
    document.getElementById("DeclineBox" + id).style.display = "none";
    document.getElementById("Actions" + id).style.display = "block";
    document.getElementById("DeclineReasonError" + id).textContent = "";
}

// Runs when Confirm Decline is clicked
function confirmDecline(id) {
    let reason = document.getElementById("DeclineReason" + id).value.trim();
    let error = document.getElementById("DeclineReasonError" + id);

    error.textContent = "";

    if (reason.length < 10 || reason.length > 200) {
        error.textContent = "The reason must contain 10 to 200 characters. It has " + reason.length + " now.";
        return;
    }

    // PHP checks the reason again before saving it
    sendAppointmentRequest("declineAppointment=1&id=" + id + "&reason=" + encodeURIComponent(reason));
}