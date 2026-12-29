const dayNames = ["Saturday", "Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday"];

function twoDigits(number) {
    if (number < 10) {
        return "0" + number;
    }
    return "" + number;
}

function getDateText(daysAhead) {
    const date = new Date();
    date.setDate(date.getDate() + daysAhead);
    return date.getFullYear() + "-" + twoDigits(date.getMonth() + 1) + "-" + twoDigits(date.getDate());
}

function getStatus() {
    if (document.getElementById("StatusAvailable").checked) {
        return "Available";
    }
    if (document.getElementById("StatusNotAvailable").checked) {
        return "Not Available";
    }
    return "";
}

function getSelectedDays() {
    let days = [];

    for (let i = 0; i < dayNames.length; i++) {
        if (document.getElementById("Day" + dayNames[i]).checked) {
            days.push(dayNames[i]);
        }
    }

    return days;
}

function clearErrors() {
    const errorIds = [
        "StatusError", "DaysError", "TimeSlotError", "CentreError",
        "AvailableFromError", "ReasonError", "UnavailableUntilError", "DuplicateError"
    ];

    for (let i = 0; i < errorIds.length; i++) {
        document.getElementById(errorIds[i]).textContent = "";
    }
}

function showSection() {
    const status = getStatus();
    const availableSection = document.getElementById("AvailableSection");
    const unavailableSection = document.getElementById("UnavailableSection");

    if (status === "Available") {
        availableSection.style.display = "block";
        unavailableSection.style.display = "none";
    } else {
        availableSection.style.display = "none";
        unavailableSection.style.display = "block";
    }

    clearErrors();
    document.getElementById("AvailabilityMessage").style.display = "none";
}

function validateAvailability() {
    const status = getStatus();
    const today = getDateText(0);
    const lastAllowedDay = getDateText(60);

    let isValid = true;

    clearErrors();
    document.getElementById("AvailabilityMessage").style.display = "none";

    if (status === "") {
        document.getElementById("StatusError").textContent = "Please select Available or Not Available.";
        isValid = false;
    }

    if (status === "Available") {
        const days = getSelectedDays();
        const time = document.getElementById("TimeSlot").value;
        const centre = document.getElementById("Centre").value;
        const from = document.getElementById("AvailableFrom").value;

        if (days.length === 0) {
            document.getElementById("DaysError").textContent = "Please select at least one day.";
            isValid = false;
        }

        if (time === "") {
            document.getElementById("TimeSlotError").textContent = "Please select a time slot.";
            isValid = false;
        }

        if (centre === "") {
            document.getElementById("CentreError").textContent = "Please select a donation centre.";
            isValid = false;
        }

        if (from === "") {
            document.getElementById("AvailableFromError").textContent = "Available-from date is required.";
            isValid = false;
        } else if (from < today || from > lastAllowedDay) {
            document.getElementById("AvailableFromError").textContent = "The date must be between today and 60 days from now.";
            isValid = false;
        }
    }

    if (status === "Not Available") {
        const reason = document.getElementById("Reason").value;
        const until = document.getElementById("UnavailableUntil").value;

        if (reason === "") {
            document.getElementById("ReasonError").textContent = "Please select a reason.";
            isValid = false;
        }

        if (until === "") {
            document.getElementById("UnavailableUntilError").textContent = "Unavailable-until date is required.";
            isValid = false;
        } else if (until <= today) {
            document.getElementById("UnavailableUntilError").textContent = "The date must be in the future.";
            isValid = false;
        }
    }

    return isValid;
}