<?php
require_once __DIR__ . "/../../Controller/Coordinator/CoordinatorController.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Create Coordinator Account | DonorConnect</title>
  <link rel="stylesheet" href="../../Design/CoordinatorStyle.css">
</head>
<body>
  <?php require_once __DIR__ . "/../layout/header.php"; ?>
  <nav class="topnav"><a href="CoordinatorLogin.php">Login</a></nav>
  <main><section class="card">
    <h2>Create Coordinator Account</h2>
    <form method="post" action="CoordinatorRegister.php" novalidate>
      <label for="name">Name</label><input id="name" name="name" type="text" value="<?php echo $Name ?>">
      <p class="error"><?php echo $Errors["name"] ?? "" ?></p>
      <label for="staffId">Staff ID</label><input id="staffId" name="staffId" type="text" value="<?php echo $UserName ?>" placeholder="CO-2001" onkeyup="CheckStaffId()">
      <p id="staffIdResponse" class="error"><?php echo $Errors["staffId"] ?? "" ?></p>
      <label for="password">Password</label><input id="password" name="password" type="password">
      <p class="error"><?php echo $Errors["password"] ?? "" ?></p>
      <label for="confirmPassword">Confirm password</label><input id="confirmPassword" name="confirmPassword" type="password">
      <p class="error"><?php echo $Errors["confirmPassword"] ?? "" ?></p>
      <button type="submit">Create account</button><p class="message"><?php echo $Message ?></p>
    </form>
    <p>Already registered? <a href="CoordinatorLogin.php">Log in</a></p>
  </section></main>
<?php require_once __DIR__ . "/../layout/footer.php"; ?>
<script src="../../JS/Coordinator/CoordinatorRegister.js"></script>
</body>
</html>
