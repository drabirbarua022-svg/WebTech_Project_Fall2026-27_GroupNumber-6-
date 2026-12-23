var USERS_URL = "../../Controller/Admin/AdminUsersController.php";


// ---------- show the user table ----------
function loadUsers() {
  var query = makeQuery({
    search: document.getElementById("searchUser").value,
    role: document.getElementById("roleFilter").value,
    status: document.getElementById("statusFilter").value
  });

  sendRequest("GET", USERS_URL + "?action=showUsers", query, function (result) {
    var rows = document.getElementById("userRows");

    if (!result.success) {
      document.getElementById("userCount").textContent = result.message;
      return;
    }

    document.getElementById("userCount").textContent =
      "Showing " + result.users.length + " of " + result.total + " users";

    if (result.users.length === 0) {
      rows.innerHTML = '<tr><td colspan="7">No matching users found.</td></tr>';
      return;
    }

    var html = "";
    for (var i = 0; i < result.users.length; i++) {
      var u = result.users[i];
      var active = u.is_active == 1;
      html += "<tr>" +
        "<td>" + escapeText(u.user_code) + "</td>" +
        "<td>" + escapeText(u.name) + "</td>" +
        "<td>" + escapeText(u.email) + "</td>" +
        "<td>" + escapeText(u.role) + "</td>" +
        "<td>" + escapeText(u.city) + "</td>" +
        '<td><span class="status ' + (active ? "active" : "inactive") + '">' + (active ? "Active" : "Inactive") + "</span></td>" +
        '<td><button class="btn ' + (active ? "secondary" : "") + '" data-code="' + escapeText(u.user_code) + '">' +
        (active ? "Deactivate" : "Activate") + "</button></td>" +
        "</tr>";
    }
    rows.innerHTML = html;

    // activate / deactivate buttons
    var buttons = rows.getElementsByTagName("button");
    for (var j = 0; j < buttons.length; j++) {
      buttons[j].addEventListener("click", function () {
        changeStatus(this.getAttribute("data-code"));
      });
    }
  });
}

function changeStatus(code) {
  document.getElementById("userActionMessage").textContent = "";
  sendRequest("POST", USERS_URL + "?action=toggleUser", makeQuery({ userCode: code }), function (result) {
    if (!result.success) {
      document.getElementById("userActionMessage").textContent = result.message;
      return;
    }
    loadUsers();
  });
}

document.getElementById("searchUser").addEventListener("input", loadUsers);
document.getElementById("roleFilter").addEventListener("change", loadUsers);
document.getElementById("statusFilter").addEventListener("change", loadUsers);

// ---------- add user ----------
var fieldNames = ["userName", "userEmail", "userRole", "userCity", "userPassword"];

document.getElementById("addUserForm").addEventListener("submit", function (e) {
  e.preventDefault();

  var name = document.getElementById("userName").value.trim();
  var email = document.getElementById("userEmail").value.trim();
  var role = document.getElementById("userRole").value;
  var city = document.getElementById("userCity").value;
  var pass = document.getElementById("userPassword").value;

  // check in the browser first
  var errors = {};
  if (!/^[A-Za-z][A-Za-z .'-]{2,}$/.test(name)) {
    errors.userName = "Enter a name with at least 3 letters.";
  }
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    errors.userEmail = "Enter a valid email that is not already used.";
  }
  if (role === "") {
    errors.userRole = "Choose a role.";
  }
  if (city === "") {
    errors.userCity = "Choose a city.";
  }
  if (pass.length < 8 || !/[A-Z]/.test(pass) || !/[a-z]/.test(pass) || !/\d/.test(pass)) {
    errors.userPassword = "Use at least 8 characters with uppercase, lowercase and a number.";
  }

  if (showFieldErrors(errors, fieldNames) > 0) {
    return;
  }

  var data = makeQuery({
    userName: name,
    userEmail: email,
    userRole: role,
    userCity: city,
    userPassword: pass
  });

  sendRequest("POST", USERS_URL + "?action=addUser", data, function (result) {
    if (!result.success) {
      showFieldErrors(result.errors, fieldNames);
      return;
    }
    document.getElementById("addUserForm").reset();
    document.getElementById("addUserFeedback").textContent = result.message;
    loadUsers();
  });
});

loadUsers();
