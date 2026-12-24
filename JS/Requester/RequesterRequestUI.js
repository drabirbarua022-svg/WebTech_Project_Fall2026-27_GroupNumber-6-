function changeUrgency() {
    var urgency = document.getElementById("urgency").value;
    var banner = document.getElementById("urgencyBanner");

    if (urgency === "Normal") {
        banner.textContent = "Normal: Your request will be processed normally.";
        banner.className = "message";
    } else if (urgency === "Urgent") {
        banner.textContent = "Urgent: Your request needs attention soon.";
        banner.className = "message warning";
    } else if (urgency === "Emergency") {
        banner.textContent = "Emergency: Your request needs immediate attention.";
        banner.className = "message error";
    } else {
        banner.textContent = "Please select the urgency of your request.";
        banner.className = "message";
    }
}

function updateNotesCounter() {
    var notes = document.getElementById("requestNotes").value;
    var counter = document.getElementById("notesCounter");

    counter.textContent = notes.length + "/200 characters";

    if (notes.length >= 180) {
        counter.className = "error";
    } else {
        counter.className = "";
    }
}
