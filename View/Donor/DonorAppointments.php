<?php
require_once __DIR__ . "/../../Controller/Donor/DonorAppointmentsController.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Review your donation invitations on DonorConnect.">
    <title>Appointments | DonorConnect</title>
    <link rel="stylesheet" href="../../Design/DonorStyle.css">
</head>
<body class="donor-page">

<?php
$ActivePage = "Appointments";
include __DIR__ . "/DonorNav.php";
?>

    <main class="dash-page">

        <section class="dash-welcome">
            <h2 class="dash-title">Donation Appointments</h2>
            <p class="dash-text">Review and respond to your donation invitations.</p>
        </section>

        <div id="AppointmentArea">
<?php showAppointmentArea($DonorModel, $DonorId, "All", "", ""); ?>
        </div>

    </main>

    <footer class="dash-footer">
        <p>DonorConnect. Connecting Donors. Supporting Lives.</p>
    </footer>

    <script src="../../JS/Donor/DonorAppointments.js"></script>
</body>
</html>