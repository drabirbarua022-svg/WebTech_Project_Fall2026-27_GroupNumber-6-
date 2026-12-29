<?php
require_once __DIR__ . "/../db.php";

class DonorModel
{
    private $db;
    private $conn;

    public function __construct()
    {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    public function usernameExists($Username)
    {
        $sql = "SELECT id FROM users WHERE username = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $Username);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->num_rows > 0;
    }

    public function emailExists($Email)
    {
        $sql = "SELECT id FROM users WHERE email = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $Email);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->num_rows > 0;
    }

    public function registerDonor($FullName, $Email, $Phone, $Username, $Password, $City, $Address,
                                  $DOB, $BloodGroup, $Gender, $LastDonation, $ContactMethods)
    {
        $HashedPassword = password_hash($Password, PASSWORD_DEFAULT);
        $Role = "Donor";

        if ($LastDonation == "") {
            $LastDonation = null;
        }

        try {
            date_default_timezone_set("Asia/Dhaka");
            $CreatedAt = date("Y-m-d H:i:s");
            $sql = "INSERT INTO users (name, email, phone, username, password, role, city, address, blood_group, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("ssssssssss", $FullName, $Email, $Phone, $Username, $HashedPassword, $Role, $City, $Address, $BloodGroup, $CreatedAt);
            $stmt->execute();

            $UserId = $this->conn->insert_id;

            $sql = "INSERT INTO donors (user_id, date_of_birth, blood_group, gender, last_donation_date, contact_methods)
                    VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("isssss", $UserId, $DOB, $BloodGroup, $Gender, $LastDonation, $ContactMethods);
            $stmt->execute();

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

    public function emailUsedByOther($Email, $UserId)
    {
        $sql = "SELECT id FROM users WHERE email = ? AND id != ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("si", $Email, $UserId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->num_rows > 0;
    }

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