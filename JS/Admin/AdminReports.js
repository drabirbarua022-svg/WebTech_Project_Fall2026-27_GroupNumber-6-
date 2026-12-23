var REPORTS_URL = "../../Controller/Admin/AdminReportsController.php";

var reportNames = ["reportType", "fromDate", "toDate"];

document.getElementById("reportForm").addEventListener("submit", function (e) {
  e.preventDefault();

  var type = document.getElementById("reportType").value;
  var from = document.getElementById("fromDate").value;
  var to = document.getElementById("toDate").value;

  // check in the browser first
  var errors = {};
  if (type === "") {
    errors.reportType = "Choose a report type.";
  }
  if (from === "") {
    errors.fromDate = "Choose a start date.";
  }
  if (to === "") {
    errors.toDate = "Choose an end date.";
  }
  if (from !== "" && to !== "") {
    if (from > to) {
      errors.fromDate = "From date cannot be after To date.";
    } else if (to > todayString()) {
      errors.toDate = "To date cannot be in the future.";
    }
  }

  if (showFieldErrors(errors, reportNames) > 0) {
    return;
  }

  var query = makeQuery({ reportType: type, fromDate: from, toDate: to });

  sendRequest("GET", REPORTS_URL + "?action=generateReport", query, function (result) {
    if (!result.success) {
      showFieldErrors(result.errors, reportNames);
      if (result.message) {
        document.getElementById("reportOutput").innerHTML = '<p class="error">' + escapeText(result.message) + "</p>";
      }
      return;
    }

    document.getElementById("reportTitle").textContent = result.title;

    var biggest = 1;
    for (var i = 0; i < result.rows.length; i++) {
      if (Number(result.rows[i][1]) > biggest) {
        biggest = Number(result.rows[i][1]);
      }
    }

    var tableRows = "";
    var bars = "";
    for (var j = 0; j < result.rows.length; j++) {
      var label = escapeText(result.rows[j][0]);
      var value = result.rows[j][1];
      var width = Number(value) / biggest * 100;
      tableRows += "<tr><td>" + label + "</td><td>" + value + "</td></tr>";
      bars += '<div class="bar-row"><b>' + label + '</b><div class="bar-track"><div class="bar-fill" style="width:' + width + '%"></div></div><span>' + value + "</span></div>";
    }

    document.getElementById("reportOutput").innerHTML =
      "<p><b>Date range:</b> " + escapeText(result.from) + " to " + escapeText(result.to) + "</p>" +
      '<div class="table-wrap"><table><thead><tr><th>Category</th><th>Count / Value</th></tr></thead><tbody>' + tableRows + "</tbody></table></div>" +
      "<h4>Visual summary</h4>" + bars;
  });
});

document.getElementById("printReport").addEventListener("click", function () {
  window.print();
});
