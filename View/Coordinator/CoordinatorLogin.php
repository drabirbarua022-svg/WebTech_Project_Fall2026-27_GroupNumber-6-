<?php
require_once __DIR__ . "/../../Controller/Coordinator/CoordinatorController.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Coordinator Login | DonorConnect</title>
  <link rel="stylesheet" href="../../Design/CoordinatorStyle.css">
</head>
<body>
  <?php require_once __DIR__ . "/../layout/header.php"; ?>
  <nav class="topnav"><a href="../../index.html">Home Page</a></nav>
  <main><section class="card">
    <h2>Coordinator Login</h2>
    <form method="post" action="CoordinatorLogin.php" novalidate>
      <label for="staffId">Staff ID</label>
      <input id="staffId" name="staffId" type="text" value="<?php echo $UserName ?>" placeholder="CO-2001">
      <p class="error"><?php echo $Errors["staffId"] ?? "" ?></p>
      <label for="password">Password</label>
      <input id="password" name="password" type="password" placeholder="At least 8 characters">
      <p class="error"><?php echo $Errors["password"] ?? "" ?></p>
      <label for="centre">Centre</label>
      <select id="centre" name="centre"><option value="">Choose a centre</option>
        <?php foreach (array("Dhaka", "Chattogram", "Sylhet", "Rajshahi") as $centreOption) { ?>
        <option value="<?php echo $centreOption ?>"><?php echo $centreOption ?></option>
        <?php } ?>
      </select><p class="error"><?php echo $Errors["centre"] ?? "" ?></p>
      <label for="mathAnswer"><?php echo $_SESSION["math_question"] ?></label>
      <input id="mathAnswer" name="mathAnswer" type="number">
      <p class="error"><?php echo $Errors["mathAnswer"] ?? "" ?></p>
      <button type="submit" name="newQuestion" value="1" class="btn secondary">New question</button>
      <button type="submit">Check details</button>
      <p><label><input type="checkbox" name="remember" <?php if ($Remember) echo "checked"; ?>> Remember me</label></p>
      <p id="loginMessage" class="message"><?php echo $Message ?></p>
          <p>Need an account? <a href="CoordinatorRegister.php">Create coordinator account</a></p>
    </form>
  </section></main>
<?php require_once __DIR__ . "/../layout/footer.php"; ?>
</body>
</html>
