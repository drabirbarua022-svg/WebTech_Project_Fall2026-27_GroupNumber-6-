<?php include "../../../Controller/RequesterStatusController.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Status | DonorConnect</title>

    <link rel="stylesheet" href="../../Design/Style.css">
</head>

<body>

    <header class="header">
        <h1>DonorConnect</h1>
        <p>Connecting Blood Donors with Those in Need</p>
    </header>

    <nav class="topnav">
        <a href="../../../index.html">Home</a>
        <a href="RequesterRequest.php">Request Blood</a>
        <a href="RequesterStatus.php">Request Status</a>
        <a href="RequesterFeedback.php">Feedback</a>
        <a href="RequesterLogout.php">Logout</a>
    </nav>

    <main class="container">

        <section class="card">
            <h2>Track Blood Request</h2>
            <p>Enter your request ID to check its current status.</p>

            <form id="trackRequestForm" method="post" action="">

                <fieldset>
                    <legend>Request Tracking</legend>

                    <table>
                        <tr>
                            <td>
                                <label for="trackingId">Request ID:</label>
                            </td>
                            <td>
                                <input type="text"
                                       id="trackingId" name="trackingId"
                                       placeholder="Example: REQ-4001">

                                <p class="error" id="trackingIdError"></p>
                            </td>
                        </tr>
                    </table>

                    <button type="submit" class="btn">
                        Track Request
                    </button>

                    <p class="error"><?php echo htmlspecialchars($Message); ?></p>
                </fieldset>

            </form>

            <?php if ($TrackedRequest) { ?>
            <div id="trackingResult">
                <h3>Request Progress</h3>

                <div id="progressBar">
                    <div id="progressFill" style="width: <?php echo $TrackedRequest["status"] == "Completed" ? "100" : ($TrackedRequest["status"] == "Donor Matched" ? "75" : ($TrackedRequest["status"] == "Under Review" ? "50" : ($TrackedRequest["status"] == "Pending" ? "25" : "0"))); ?>%;"></div>
                </div>

                <p id="progressText">Current status: <?php echo htmlspecialchars($TrackedRequest["status"]); ?></p>
            </div>
            <?php } ?>
        </section>

        <section class="card">
            <h2>My Blood Requests</h2>

            <label for="statusFilter">Filter by Status:</label>

            <select id="statusFilter" onchange="window.location.href='?status='+this.value">
                <option value="All" <?php if ($StatusFilter == "All") echo "selected"; ?>>All Requests</option>
                <option value="Pending" <?php if ($StatusFilter == "Pending") echo "selected"; ?>>Pending</option>
                <option value="Under Review" <?php if ($StatusFilter == "Under Review") echo "selected"; ?>>Under Review</option>
                <option value="Donor Matched" <?php if ($StatusFilter == "Donor Matched") echo "selected"; ?>>Donor Matched</option>
                <option value="Completed" <?php if ($StatusFilter == "Completed") echo "selected"; ?>>Completed</option>
                <option value="Cancelled" <?php if ($StatusFilter == "Cancelled") echo "selected"; ?>>Cancelled</option>
            </select>

            <div id="requestCards">
                <?php foreach ($Requests as $Request) { ?>
                    <div class="card">
                        <h3><?php echo htmlspecialchars($Request["request_code"]); ?></h3>
                        <p>Blood Group: <?php echo htmlspecialchars($Request["blood_group"]); ?> | Units: <?php echo (int)$Request["units"]; ?> | Hospital: <?php echo htmlspecialchars($Request["hospital"]); ?> | City: <?php echo htmlspecialchars($Request["city"]); ?></p>
                        <p>Status: <strong><?php echo htmlspecialchars($Request["status"]); ?></strong></p>
                        <?php if ($Request["status"] == "Pending") { ?><a class="btn" href="?cancel=<?php echo (int)$Request["request_id"]; ?>">Cancel Request</a><?php } ?>
                    </div>
                <?php } ?>
                <?php if (count($Requests) == 0) echo "<p>No requests found.</p>"; ?>
            </div>
        </section>

    </main>

    <footer class="footer">
        <p>&copy; 2026 DonorConnect. All rights reserved.</p>
    </footer>

    

</body>
</html>
