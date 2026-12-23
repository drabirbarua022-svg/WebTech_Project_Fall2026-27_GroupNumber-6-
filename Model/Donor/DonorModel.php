<?php
// DonorModel.php
// All MySQL queries for the Donor module.
// Every query that uses input is a prepared statement: prepare(), bind_param(), execute().

require_once __DIR__ . "/../db.php";

class DonorModel
{
    private $db;     // the Database object (kept here so the connection stays open)
    private $conn;   // the mysqli connection used by the queries

    public function __construct()
    {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    // True when another account already uses this username
    public function usernameExists($Username)
    {
        $sql = "SELECT id FROM users WHERE username = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $Username);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->num_rows > 0;
    }

    // True when another account already uses this email
    public function emailExists($Email)
    {
        $sql = "SELECT id FROM users WHERE email = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $Email);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->num_rows > 0;
    }

    // Saves a new donor: one row in users, then one row in donors.
    // Returns true when both rows are saved.
    public function registerDonor($FullName, $Email, $Phone, $Username, $Password, $City, $Address,
                                  $DOB, $BloodGroup, $Gender, $LastDonation, $ContactMethods)
    {
        // Never save the real password: only its hash
        $HashedPassword = password_hash($Password, PASSWORD_DEFAULT);
        $Role = "Donor";

        // An empty optional date is saved as NULL
        if ($LastDonation == "") {
            $LastDonation = null;
        }

        try {
            // 1. The account row (shared users table, also used by the Coordinator and Admin modules)
            // created_at is saved as text, the same format the Admin module uses, for example 2026-12-24 10:30:00
            date_default_timezone_set("Asia/Dhaka");
            $CreatedAt = date("Y-m-d H:i:s");
            $sql = "INSERT INTO users (name, email, phone, username, password, role, city, address, blood_group, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("ssssssssss", $FullName, $Email, $Phone, $Username, $HashedPassword, $Role, $City, $Address, $BloodGroup, $CreatedAt);
            $stmt->execute();

            // The id MySQL just created with AUTO_INCREMENT
            $UserId = $this->conn->insert_id;

            // 2. The donor details row, linked to the account by user_id
            $sql = "INSERT INTO donors (user_id, date_of_birth, blood_group, gender, last_donation_date, contact_methods)
                    VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("isssss", $UserId, $DOB, $BloodGroup, $Gender, $LastDonation, $ContactMethods);
            $stmt->execute();

            // 3. The donor code the Admin module shows, for example DN-1007 for donor_id 7
            $DonorCode = "DN-" . (1000 + $this->conn->insert_id);
            $sql = "UPDATE users SET user_code = ? WHERE id = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("si", $DonorCode, $UserId);
            $stmt->execute();

            return true;
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }

    // Finds the donor account for a username. Returns one row as an array, or null.
    // JOIN donors: only accounts that have a donor row can log in on the Donor page.
    // "AS user_id" and "AS full_name" keep the names the Donor controllers and views already use.
    public function findDonorByUsername($Username)
    {
        $sql = "SELECT users.id AS user_id, users.name AS full_name, users.password, users.role, users.is_active, donors.donor_id
                FROM users
                JOIN donors ON donors.user_id = users.id
                WHERE users.username = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $Username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            return $result->fetch_assoc();
        }
        return null;
    }

    // ===== Profile page =====

    // One donor's profile: the users row joined with the donors row. Returns an array, or null.
    public function getDonorProfile($DonorId)
    {
        $sql = "SELECT users.id AS user_id, users.name AS full_name, users.email, users.phone, users.city,
                       donors.donor_id, donors.blood_group, donors.availability_status,
                       donors.last_donation_date
                FROM donors
                JOIN users ON users.id = donors.user_id
                WHERE donors.donor_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $DonorId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            return $result->fetch_assoc();
        }
        return null;
    }

    // The donor's completed donations from the appointments table, newest first.
    // Returns an array of rows (an empty array when there are none).
    public function getDonationHistory($DonorId)
    {
        $sql = "SELECT appointment_date, centre, donation_type, status
                FROM appointments
                WHERE donor_id = ? AND status = 'Completed'
                ORDER BY appointment_date DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $DonorId);
        $stmt->execute();
        $result = $stmt->get_result();

        $History = [];
        while ($row = $result->fetch_assoc()) {
            $History[] = $row;
        }
        return $History;
    }

    // True when ANOTHER account (not this user) already uses the email
    public function emailUsedByOther($Email, $UserId)
    {
        $sql = "SELECT id FROM users WHERE email = ? AND id != ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("si", $Email, $UserId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->num_rows > 0;
    }

    // Saves the new email, phone and city of one user. Returns true when it worked.
    // WHERE id = ? means only this one account can ever be changed.
    public function updateDonorProfile($UserId, $Email, $Phone, $City)
    {
        try {
            $sql = "UPDATE users SET email = ?, phone = ?, city = ? WHERE id = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("sssi", $Email, $Phone, $City, $UserId);
            $stmt->execute();
            return true;
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }

    // ===== Availability page =====

    // All availability entries of one donor, oldest first. Returns an array of rows.
    public function getAvailabilityEntries($DonorId)
    {
        $sql = "SELECT availability_id, status, available_days, time_slot, centre,
                       available_from, reason, unavailable_until
                FROM availability
                WHERE donor_id = ?
                ORDER BY availability_id ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $DonorId);
        $stmt->execute();
        $result = $stmt->get_result();

        $Entries = [];
        while ($row = $result->fetch_assoc()) {
            $Entries[] = $row;
        }
        return $Entries;
    }

    // Saves one new availability entry. Fields that do not belong to the status are saved as NULL.
    // Returns true when it worked.
    public function addAvailability($DonorId, $Status, $Days, $TimeSlot, $Centre, $AvailableFrom, $Reason, $UnavailableUntil)
    {
        if ($Status == "Available") {
            $Reason = null;
            $UnavailableUntil = null;
        } else {
            $Days = null;
            $TimeSlot = null;
            $Centre = null;
            $AvailableFrom = null;
        }

        try {
            $sql = "INSERT INTO availability (donor_id, status, available_days, time_slot, centre,
                                              available_from, reason, unavailable_until)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("isssssss", $DonorId, $Status, $Days, $TimeSlot, $Centre, $AvailableFrom, $Reason, $UnavailableUntil);
            $stmt->execute();

            $this->updateAvailabilityStatus($DonorId);
            return true;
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }

    // Deletes the donor's newest availability entry. Returns true when an entry was deleted.
    // donor_id = ? in both queries means a donor can only ever delete their own entry.
    public function removeLastAvailability($DonorId)
    {
        $sql = "SELECT availability_id FROM availability
                WHERE donor_id = ?
                ORDER BY availability_id DESC
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $DonorId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 0) {
            return false;
        }
        $row = $result->fetch_assoc();
        $AvailabilityId = $row["availability_id"];

        $sql = "DELETE FROM availability WHERE availability_id = ? AND donor_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $AvailabilityId, $DonorId);
        $stmt->execute();

        $this->updateAvailabilityStatus($DonorId);
        return true;
    }

    // Copies the status of the newest entry into donors.availability_status
    // ("Not Set" when the donor has no entries). The Profile page shows this value.
    public function updateAvailabilityStatus($DonorId)
    {
        $sql = "SELECT status FROM availability
                WHERE donor_id = ?
                ORDER BY availability_id DESC
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $DonorId);
        $stmt->execute();
        $result = $stmt->get_result();

        $NewStatus = "Not Set";
        if ($result->num_rows == 1) {
            $row = $result->fetch_assoc();
            $NewStatus = $row["status"];
        }

        $sql = "UPDATE donors SET availability_status = ? WHERE donor_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("si", $NewStatus, $DonorId);
        $stmt->execute();
    }

    // ===== Appointments page =====

    // One donor's invitations with the blood group and urgency of the request, nearest date first.
    // $Status is "All", "Pending", "Accepted" or "Declined". Completed donations are not
    // invitations, so they stay on the Profile page only.
    public function getAppointments($DonorId, $Status)
    {
        if ($Status == "All") {
            $sql = "SELECT appointments.appointment_id, appointments.centre, appointments.appointment_date,
                           appointments.appointment_time, appointments.donation_type, appointments.notes,
                           appointments.status, appointments.decline_reason,
                           blood_requests.blood_group, blood_requests.urgency
                    FROM appointments
                    JOIN blood_requests ON blood_requests.request_id = appointments.request_id
                    WHERE appointments.donor_id = ?
                      AND appointments.status IN ('Pending', 'Accepted', 'Declined')
                    ORDER BY appointments.appointment_date ASC, appointments.appointment_time ASC";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $DonorId);
        } else {
            $sql = "SELECT appointments.appointment_id, appointments.centre, appointments.appointment_date,
                           appointments.appointment_time, appointments.donation_type, appointments.notes,
                           appointments.status, appointments.decline_reason,
                           blood_requests.blood_group, blood_requests.urgency
                    FROM appointments
                    JOIN blood_requests ON blood_requests.request_id = appointments.request_id
                    WHERE appointments.donor_id = ? AND appointments.status = ?
                    ORDER BY appointments.appointment_date ASC, appointments.appointment_time ASC";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("is", $DonorId, $Status);
        }
        $stmt->execute();
        $result = $stmt->get_result();

        $Appointments = [];
        while ($row = $result->fetch_assoc()) {
            $Appointments[] = $row;
        }
        return $Appointments;
    }

    // How many invitations the donor has with one status
    public function countAppointments($DonorId, $Status)
    {
        $sql = "SELECT COUNT(*) AS total FROM appointments WHERE donor_id = ? AND status = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("is", $DonorId, $Status);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row["total"];
    }

    // Accepts or declines one invitation. Returns true when exactly one row changed.
    // WHERE donor_id = ? means a donor can only answer their own invitations, and
    // status = 'Pending' means an invitation can only be answered once.
    public function answerAppointment($AppointmentId, $DonorId, $NewStatus, $Reason)
    {
        $sql = "UPDATE appointments SET status = ?, decline_reason = ?
                WHERE appointment_id = ? AND donor_id = ? AND status = 'Pending'";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssii", $NewStatus, $Reason, $AppointmentId, $DonorId);
        $stmt->execute();
        return $stmt->affected_rows == 1;
    }
}
?>