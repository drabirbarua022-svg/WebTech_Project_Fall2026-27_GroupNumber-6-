<?php
require_once __DIR__ . "/../../Controller/Coordinator/CoordinatorController.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Coordinator Dashboard | DonorConnect</title><link rel="stylesheet" href="../../Design/CoordinatorStyle.css">
</head>
<body>
<?php require_once __DIR__ . "/../layout/header.php"; ?>
<nav class="topnav"><a href="CoordinatorDashboard.php">Dashboard</a><a href="CoordinatorSearch.php">Find Donors</a><a href="CoordinatorReview.php">Review Requests</a><a href="CoordinatorSchedule.php">Schedule</a><a href="CoordinatorLogout.php">Logout</a></nav>
<main><h2>Dashboard</h2>
<section class="stats"><div class="stat">Total donors<strong><?php echo $Data["totalDonors"] ?></strong></div><div class="stat">Available donors<strong><?php echo $Data["availableDonors"] ?></strong></div><div class="stat">Pending requests<strong><?php echo $Data["pendingRequests"] ?></strong></div><div class="stat">Emergency requests<strong><?php echo $Data["emergencyRequests"] ?></strong></div></section>
<section class="card"><h3>Recent requests</h3><div class="table-wrap"><table><thead><tr><th>Request</th><th>Blood</th><th>City</th><th>Urgency</th><th>Status</th></tr></thead><tbody>
<?php foreach ($Data["recentRequests"] as $row) { ?><tr><td><?php echo $row["id"] ?></td><td><?php echo $row["blood"] ?></td><td><?php echo $row["city"] ?></td><td><?php echo $row["urgency"] ?></td><td><?php echo $row["status"] ?></td></tr><?php } ?>
</tbody></table></div></section>
<section class="card"><h3>My task list</h3><form method="post" action="CoordinatorDashboard.php">
<label for="taskText">Task</label><input id="taskText" name="taskText" type="text"><p class="error"><?php echo $Errors["taskText"] ?? "" ?></p>
<label for="priority">Priority</label><select id="priority" name="priority"><option value="">Choose priority</option><option>Low</option><option>Normal</option><option>High</option></select><p class="error"><?php echo $Errors["priority"] ?? "" ?></p>
<button type="submit" name="addTask" value="1">Add task</button><p class="message"><?php echo $Message ?></p></form>
<ul><?php foreach ($Data["tasks"] as $task) { ?><li><form method="post" action="CoordinatorDashboard.php"><input type="hidden" name="taskId" value="<?php echo $task["id"] ?>"><label><input type="checkbox" name="completed" value="1" <?php if ($task["completed"]) echo "checked"; ?>> <?php echo $task["task_text"] ?> (<?php echo $task["priority"] ?>)</label><button type="submit" name="updateTask" value="1">Save</button><button type="submit" name="deleteTask" value="1" class="btn secondary">Remove</button></form></li><?php } ?></ul>
</section></main>
<?php require_once __DIR__ . "/../layout/footer.php"; ?>
</body></html>
