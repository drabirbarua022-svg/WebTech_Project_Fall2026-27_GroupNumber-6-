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