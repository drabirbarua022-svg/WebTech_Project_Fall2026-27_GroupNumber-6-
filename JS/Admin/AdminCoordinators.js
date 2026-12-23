var COORDINATORS_URL = "../../Controller/Admin/AdminCoordinatorsController.php";


// ---------- show coordinator table ----------
function loadCoordinators() {
  sendRequest("GET", COORDINATORS_URL + "?action=showCoordinators", "", function (result) {
    if (!result.success) {
      document.getElementById("coordinatorMessage").textContent = result.message;
      return;
    }

    document.getElementById("coordinatorStats").innerHTML =
      '<div class="stat-card"><strong>' + result.active + '</strong><span>Active</span></div>' +
      '<div class="stat-card"><strong>' + result.suspended + '</strong><span>Suspended</span></div>';

    var rows = "";
    var options = '<option value="">Choose active coordinator</option>';
    for (var i = 0; i < result.coordinators.length; i++) {
      var c = result.coordinators[i];
      var active = c.is_active == 1;
      rows += "<tr>" +
        "<td>" + escapeText(c.user_code) + "</td>" +
        "<td>" + escapeText(c.name) + "</td>" +
        "<td>" + escapeText(c.email) + "</td>" +
        "<td>" + escapeText(c.city) + "</td>" +
        '<td><span class="status ' + (active ? "active" : "suspended") + '">' + (active ? "Active" : "Suspended") + "</span></td>" +
        '<td><button class="btn ' + (active ? "secondary" : "") + '" data-id="' + escapeText(c.user_code) + '">' +
        (active ? "Suspend" : "Reactivate") + "</button></td>" +
        "</tr>";
      if (active) {
        options += '<option value="' + escapeText(c.user_code) + '">' + escapeText(c.user_code) + " — " + escapeText(c.name) + "</option>";
      }
    }
    document.getElementById("coordinatorRows").innerHTML = rows;

    var select = document.getElementById("suspendId");
    var oldValue = select.value;
    select.innerHTML = options;
    select.value = oldValue;

    var buttons = document.getElementById("coordinatorRows").getElementsByTagName("button");
    for (var j = 0; j < buttons.length; j++) {
      buttons[j].addEventListener("click", function () {
        changeCoordinatorStatus(this.getAttribute("data-id"));
      });
    }
  });
}

function changeCoordinatorStatus(id) {
  document.getElementById("coordinatorMessage").textContent = "";
  sendRequest("POST", COORDINATORS_URL + "?action=toggleCoordinator", makeQuery({ staffId: id }), function (result) {
    if (!result.success) {
      document.getElementById("coordinatorMessage").textContent = result.message;
      return;
    }
    loadCoordinators();
  });
}

// ---------- suspend form ----------
var suspendNames = ["suspendId", "suspendReason", "suspendDetails"];

document.getElementById("suspendForm").addEventListener("submit", function (e) {
  e.preventDefault();

  var id = document.getElementById("suspendId").value;
  var reason = document.getElementById("suspendReason").value;
  var details = document.getElementById("suspendDetails").value.trim();

  var errors = {};
  if (id === "") {
    errors.suspendId = "Choose a coordinator.";
  }
  if (reason === "") {
    errors.suspendReason = "Choose a reason.";
  }
  if (details.length < 10) {
    errors.suspendDetails = "Provide at least 10 characters of details.";
  }

  if (showFieldErrors(errors, suspendNames) > 0) {
    return;
  }

  var data = makeQuery({ suspendId: id, suspendReason: reason, suspendDetails: details });

  sendRequest("POST", COORDINATORS_URL + "?action=suspendCoordinator", data, function (result) {
    if (!result.success) {
      showFieldErrors(result.errors, suspendNames);
      return;
    }
    document.getElementById("suspendForm").reset();
    document.getElementById("suspendFeedback").textContent = result.message;
    loadCoordinators();
  });
});

// ---------- create form ----------
var createNames = ["coordName", "staffId", "coordEmail", "coordPhone", "centre", "startDate", "coordPassword"];

document.getElementById("createCoordinatorForm").addEventListener("submit", function (e) {
  e.preventDefault();

  var name = document.getElementById("coordName").value.trim();
  var id = document.getElementById("staffId").value.trim();
  var email = document.getElementById("coordEmail").value.trim();
  var phone = document.getElementById("coordPhone").value.trim();
  var centre = document.getElementById("centre").value;
  var date = document.getElementById("startDate").value;
  var pass = document.getElementById("coordPassword").value;

  // start date must be from today to 30 days ahead
  var today = new Date();
  today.setHours(0, 0, 0, 0);
  var lastDay = new Date(today);
  lastDay.setDate(lastDay.getDate() + 30);
  var start = date ? new Date(date + "T00:00:00") : null;

  var errors = {};
  if (!/^[A-Za-z][A-Za-z .'-]{2,}$/.test(name)) {
    errors.coordName = "Enter a valid name (at least 3 letters).";
  }
  if (!/^CO-\d{4}$/.test(id)) {
    errors.staffId = "Use a new staff ID such as CO-2007.";
  }
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    errors.coordEmail = "Enter a valid email.";
  }
  if (!/^01\d{9}$/.test(phone)) {
    errors.coordPhone = "Enter an 11-digit Bangladeshi mobile number.";
  }
  if (centre === "") {
    errors.centre = "Choose a centre.";
  }
  if (!start || start < today || start > lastDay) {
    errors.startDate = "Choose a date from today to 30 days ahead.";
  }
  if (pass.length < 8 || !/[A-Z]/.test(pass) || !/[a-z]/.test(pass) || !/\d/.test(pass)) {
    errors.coordPassword = "Use at least 8 characters with uppercase, lowercase and a number.";
  }

  if (showFieldErrors(errors, createNames) > 0) {
    return;
  }

  var data = makeQuery({
    coordName: name,
    staffId: id,
    coordEmail: email,
    coordPhone: phone,
    centre: centre,
    startDate: date,
    coordPassword: pass
  });

  sendRequest("POST", COORDINATORS_URL + "?action=createCoordinator", data, function (result) {
    if (!result.success) {
      showFieldErrors(result.errors, createNames);
      return;
    }
    document.getElementById("createCoordinatorForm").reset();
    document.getElementById("createFeedback").textContent = result.message;
    loadCoordinators();
  });
});

loadCoordinators();
