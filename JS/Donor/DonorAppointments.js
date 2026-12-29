function sendAppointmentRequest(postData) {
    let area = document.getElementById("AppointmentArea");
    let filter = document.getElementById("StatusFilter").value;
    let xhttp = new XMLHttpRequest();

    xhttp.onreadystatechange = function () {
        if (this.readyState == 4 && this.status == 200) {
            area.innerHTML = this.responseText;
        } else if (this.readyState == 4) {
            document.getElementById("AppointmentError").textContent = "Could not reach the server. Please try again.";
        }
    };

    xhttp.open("POST", "../../Controller/Donor/DonorAppointmentsController.php", true);
    xhttp.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    xhttp.send(postData + "&status=" + encodeURIComponent(filter));
}

function changeFilter() {
    sendAppointmentRequest("loadAppointments=1");
}

function acceptAppointment(id) {
    sendAppointmentRequest("acceptAppointment=1&id=" + id);
}

function startDecline(id) {
    document.getElementById("Actions" + id).style.display = "none";
    document.getElementById("DeclineBox" + id).style.display = "block";
}

function cancelDecline(id) {
    document.getElementById("DeclineBox" + id).style.display = "none";
    document.getElementById("Actions" + id).style.display = "block";
    document.getElementById("DeclineReasonError" + id).textContent = "";
}

function confirmDecline(id) {
    let reason = document.getElementById("DeclineReason" + id).value.trim();
    let error = document.getElementById("DeclineReasonError" + id);

    error.textContent = "";

    if (reason.length < 10 || reason.length > 200) {
        error.textContent = "The reason must contain 10 to 200 characters. It has " + reason.length + " now.";
        return;
    }

    sendAppointmentRequest("declineAppointment=1&id=" + id + "&reason=" + encodeURIComponent(reason));
}