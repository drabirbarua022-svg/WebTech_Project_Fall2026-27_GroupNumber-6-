<?php
// DonorNav.php
// The header shared by the three Donor dashboard pages (Profile, Availability, Appointments).
// The page that includes this file sets $ActivePage first, so the right link is highlighted.
?>
    <header class="dash-header">
        <h1 class="dash-brand">DonorConnect</h1>
        <nav class="dash-nav">
            <a href="../../index.html">Home</a>
            <a class="<?php if ($ActivePage == "Profile") { echo "active"; } ?>" href="DonorProfile.php">My Profile</a>
            <a class="<?php if ($ActivePage == "Availability") { echo "active"; } ?>" href="DonorAvailability.php">Availability</a>
            <a class="<?php if ($ActivePage == "Appointments") { echo "active"; } ?>" href="DonorAppointments.php">Appointments</a>
            <a href="../../Controller/Logout.php">Logout</a>
        </nav>
    </header>