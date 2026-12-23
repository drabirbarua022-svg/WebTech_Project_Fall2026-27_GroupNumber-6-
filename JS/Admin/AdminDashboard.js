var DASHBOARD_URL = "../../Controller/Admin/AdminDashboardController.php";


// ---------- numbers and blood chart ----------
function loadStats() {
  sendRequest("GET", DASHBOARD_URL + "?action=stats", "", function (result) {
    if (!result.success) {
      return;
    }

    var stats = document.getElementById("stats");
    stats.innerHTML =
      '<div class="stat-card"><strong>' + result.donors + '</strong><span>Donors</span></div>' +
      '<div class="stat-card"><strong>' + result.requesters + '</strong><span>Requesters</span></div>' +
      '<div class="stat-card"><strong>' + result.coordinators + '</strong><span>Coordinators</span></div>' +
      '<div class="stat-card"><strong>' + result.inactive + '</strong><span>Inactive users</span></div>';

    var biggest = 1;
    for (var group in result.blood) {
      if (result.blood[group] > biggest) {
        biggest = result.blood[group];
      }
    }

    var chart = "";
    for (var name in result.blood) {
      var count = result.blood[name];
      var width = count / biggest * 100;
      chart += '<div class="bar-row"><b>' + escapeText(name) + '</b>' +
               '<div class="bar-track"><div class="bar-fill" style="width:' + width + '%"></div></div>' +
               '<span>' + count + '</span></div>';
    }
    document.getElementById("bloodChart").innerHTML = chart;
  });
}

// ---------- announcement list ----------
function loadAnnouncements() {
  sendRequest("GET", DASHBOARD_URL + "?action=showAnnouncements", "", function (result) {
    var box = document.getElementById("announcementList");
    if (!result.success) {
      box.textContent = result.message;
      return;
    }
    if (result.list.length === 0) {
      box.innerHTML = '<p class="muted">No announcements yet.</p>';
      return;
    }
    var html = "";
    for (var i = 0; i < result.list.length; i++) {
      var a = result.list[i];
      html += '<article class="notice"><b>' + escapeText(a.subject) + '</b> · ' + escapeText(a.priority) +
              '<p>' + escapeText(a.message) + '</p>' +
              '<small>For: ' + escapeText(a.targets) + ' | ' + escapeText(a.date) + '</small></article>';
    }
    box.innerHTML = html;
  });
}

// ---------- new announcement ----------
var messageBox = document.getElementById("announcementMessage");

messageBox.addEventListener("input", function () {
  document.getElementById("messageCount").textContent = messageBox.value.length + " / 300 characters";
});

document.getElementById("announcementForm").addEventListener("submit", function (e) {
  e.preventDefault();

  var boxes = document.getElementsByName("target");
  var targets = [];
  for (var i = 0; i < boxes.length; i++) {
    if (boxes[i].checked) {
      targets.push(boxes[i].value);
    }
  }
  var subject = document.getElementById("subject").value.trim();
  var message = messageBox.value.trim();
  var priority = document.getElementById("priority").value;

  // check in the browser first
  var errors = {};
  if (targets.length === 0) {
    errors.target = "Choose at least one target role.";
  }
  if (subject.length < 5 || subject.length > 60) {
    errors.subject = "Subject must be 5–60 characters.";
  }
  if (message.length < 15 || message.length > 300) {
    errors.announcementMessage = "Message must be 15–300 characters.";
  }
  if (priority === "") {
    errors.priority = "Choose a priority.";
  }

  var names = ["target", "subject", "announcementMessage", "priority"];
  if (showFieldErrors(errors, names) > 0) {
    return;
  }

  var data = makeQuery({
    targets: targets.join(","),
    subject: subject,
    announcementMessage: message,
    priority: priority
  });

  sendRequest("POST", DASHBOARD_URL + "?action=postAnnouncement", data, function (result) {
    if (!result.success) {
      showFieldErrors(result.errors, names);
      if (result.message) {
        document.getElementById("announcementFeedback").textContent = result.message;
      }
      return;
    }
    document.getElementById("announcementForm").reset();
    document.getElementById("messageCount").textContent = "0 / 300 characters";
    document.getElementById("announcementFeedback").textContent = result.message;
    loadAnnouncements();
  });
});

loadStats();
loadAnnouncements();
