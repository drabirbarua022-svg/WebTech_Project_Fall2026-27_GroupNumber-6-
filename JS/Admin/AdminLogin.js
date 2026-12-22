var form = document.getElementById("loginForm");
var adminId = document.getElementById("adminId");
var password = document.getElementById("password");
var loginButton = document.getElementById("loginButton");

document.getElementById("togglePassword").addEventListener("click", function () {
  if (password.type === "password") {
    password.type = "text";
    this.textContent = "Hide";
  } else {
    password.type = "password";
    this.textContent = "Show";
  }
});

form.addEventListener("submit", function (e) {
  e.preventDefault();

  // 1. check in the browser first
  var idOk = /^ADM-\d{4}$/.test(adminId.value.trim());
  var pass = password.value;
  var passOk = pass.length >= 8 && /[A-Z]/.test(pass) && /[a-z]/.test(pass) && /\d/.test(pass);

  document.getElementById("adminIdError").textContent = idOk ? "" : "Enter an ID in the format ADM-1001.";
  document.getElementById("passwordError").textContent = passOk ? "" : "Use at least 8 characters with uppercase, lowercase and a number.";

  if (!idOk || !passOk) {
    document.getElementById("loginMessage").textContent = "Please correct the highlighted fields.";
    return;
  }

  // 2. send to the server with AJAX
  var data = makeQuery({
    adminId: adminId.value.trim(),
    password: pass,
    remember: document.getElementById("remember").checked ? "1" : "0"
  });

  loginButton.disabled = true;
  document.getElementById("loginMessage").textContent = "Please wait...";

  sendRequest("POST", LOGIN_URL + "?action=adminLogin", data, function (result) {
    loginButton.disabled = false;

    if (result.success) {
      window.location.href = result.redirect;
      return;
    }

    showFieldErrors(result.errors, ["adminId", "password"]);
    document.getElementById("loginMessage").textContent = result.message;

    var lockedBox = document.getElementById("locked");
    if (result.locked) {
      lockedBox.textContent = result.message;
      lockedBox.className = "alert";
    } else {
      lockedBox.className = "alert hidden";
    }

    if (result.attempts_left !== undefined) {
      var word = result.attempts_left === 1 ? " attempt" : " attempts";
      document.getElementById("attempts").textContent = result.attempts_left + word + " left.";
    }
  });
});
