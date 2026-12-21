// Small helper functions used by all admin pages

// the two controllers that answer the AJAX requests
var AUTH_URL = "../../Controller/AuthController.php";
var ADMIN_URL = "../../Controller/AdminController.php";

// secret token of the session (PHP puts it in the page)
function getCsrfToken() {
  var meta = document.getElementById("csrfToken");
  if (meta) {
    return meta.getAttribute("content");
  }
  return "";
}

// {a: 1, b: "x y"}  ->  "a=1&b=x%20y"
function makeQuery(data) {
  var parts = [];
  for (var key in data) {
    parts.push(encodeURIComponent(key) + "=" + encodeURIComponent(data[key]));
  }
  return parts.join("&");
}

// AJAX. method = "GET" or "POST", url = controller + action, data = text from makeQuery
function sendRequest(method, url, data, callback) {
  var xhttp = new XMLHttpRequest();
  var body = null;

  if (method === "GET") {
    if (data !== "") {
      url = url + "&" + data;
    }
  } else {
    body = data;
    if (body !== "") {
      body = body + "&";
    }
    body = body + "csrf_token=" + encodeURIComponent(getCsrfToken());
  }

  xhttp.onreadystatechange = function () {
    if (this.readyState == 4) {
      var result;
      try {
        result = JSON.parse(this.responseText);
      } catch (error) {
        result = { success: false, message: "Server did not answer correctly." };
      }
      // session finished, go to the login page
      if (result.login_needed) {
        window.location.href = "AdminLogin.php";
        return;
      }
      callback(result);
    }
  };

  xhttp.open(method, url, true);
  if (method === "POST") {
    xhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
  }
  xhttp.send(body);
}

// Show or clear the red error line of each field.
// names = ["userName", "userEmail"]  ->  ids userNameError, userEmailError
// Returns how many errors were shown (0 means the form is fine).
function showFieldErrors(errors, names) {
  var count = 0;
  for (var i = 0; i < names.length; i++) {
    var box = document.getElementById(names[i] + "Error");
    if (errors && errors[names[i]]) {
      count = count + 1;
      if (box) {
        box.textContent = errors[names[i]];
      }
    } else if (box) {
      box.textContent = "";
    }
  }
  return count;
}

// Logout link in the menu
var logoutLink = document.getElementById("logoutLink");
if (logoutLink) {
  logoutLink.addEventListener("click", function (e) {
    e.preventDefault();
    sendRequest("POST", AUTH_URL + "?action=adminLogout", "", function (result) {
      window.location.href = "AdminLogin.php";
    });
  });
}
