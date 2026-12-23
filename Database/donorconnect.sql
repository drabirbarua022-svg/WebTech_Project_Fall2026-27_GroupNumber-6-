-- DonorConnect combined database (Donor + Requester + Coordinator + Admin)
-- Import this into an EMPTY database named donorconnect_test in phpMyAdmin.
-- It has no CREATE DATABASE and no DROP statements, so it cannot overwrite another database.
-- Sample passwords:  admin ADM-1001 = Admin123   tasnim_01 = donor1234   karim_req = request1234
--                    coordinators CO-2001 to CO-2003 = Demo@1234   every other sample account = Demo1234

SET FOREIGN_KEY_CHECKS = 0;

-- =========================================================
-- 1. users: one account table for Donor, Coordinator and Admin
--    (Admin's structure, plus username and address for the Donor and Coordinator logins)
-- =========================================================
CREATE TABLE users (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_code       VARCHAR(20)  NOT NULL DEFAULT '',
    name            VARCHAR(100) NOT NULL,
    email           VARCHAR(100) NULL DEFAULT NULL,
    phone           VARCHAR(15)  NOT NULL DEFAULT '',
    username        VARCHAR(30)  NULL DEFAULT NULL,
    password        VARCHAR(255) NOT NULL,
    role            VARCHAR(20)  NOT NULL,
    city            VARCHAR(50)  NOT NULL DEFAULT '',
    address         VARCHAR(255) NULL DEFAULT NULL,
    blood_group     VARCHAR(3)   NOT NULL DEFAULT '',
    start_date      VARCHAR(10)  NOT NULL DEFAULT '',
    is_active       INT          NOT NULL DEFAULT 1,
    suspend_reason  VARCHAR(50)  NOT NULL DEFAULT '',
    suspend_details VARCHAR(300) NOT NULL DEFAULT '',
    failed_attempts INT          NOT NULL DEFAULT 0,
    locked_until    VARCHAR(19)  NOT NULL DEFAULT '',
    remember_token  VARCHAR(255) NOT NULL DEFAULT '',
    created_at      VARCHAR(19)  NOT NULL DEFAULT '',
    UNIQUE KEY unique_email (email),
    UNIQUE KEY unique_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =========================================================
-- 2. donors: donor details, one row per Donor account (Donor module)
-- =========================================================
CREATE TABLE donors (
    donor_id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id             INT NOT NULL,
    date_of_birth       DATE NOT NULL,
    blood_group         VARCHAR(3) NOT NULL,
    gender              VARCHAR(10) NOT NULL,
    last_donation_date  DATE DEFAULT NULL,
    contact_methods     VARCHAR(50) NOT NULL,
    availability_status VARCHAR(20) NOT NULL DEFAULT 'Not Set',
    UNIQUE KEY unique_user (user_id),
    CONSTRAINT fk_donors_user FOREIGN KEY (user_id) REFERENCES users (id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =========================================================
-- 3. availability: a donor's availability entries (Donor module)
-- =========================================================
CREATE TABLE availability (
    availability_id   INT AUTO_INCREMENT PRIMARY KEY,
    donor_id          INT NOT NULL,
    status            VARCHAR(20) NOT NULL,
    available_days    VARCHAR(100) DEFAULT NULL,
    time_slot         VARCHAR(20) DEFAULT NULL,
    centre            VARCHAR(100) DEFAULT NULL,
    available_from    DATE DEFAULT NULL,
    reason            VARCHAR(50) DEFAULT NULL,
    unavailable_until DATE DEFAULT NULL,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_availability_donor FOREIGN KEY (donor_id) REFERENCES donors (donor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =========================================================
-- 4. requesters: Requester accounts with their own login (Requester module)
--    is_active is new: lets the Admin suspend a requester
-- =========================================================
CREATE TABLE requesters (
    requester_id   INT AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(100) NOT NULL,
    email          VARCHAR(120) NOT NULL UNIQUE,
    phone          VARCHAR(20)  NOT NULL UNIQUE,
    requester_type VARCHAR(30)  NOT NULL,
    city           VARCHAR(50)  NOT NULL,
    address        VARCHAR(255) NOT NULL,
    username       VARCHAR(30)  NOT NULL UNIQUE,
    password       VARCHAR(255) NOT NULL,
    is_active      INT          NOT NULL DEFAULT 1,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =========================================================
-- 5. blood_requests: requests made by requesters (Requester module)
--    status is VARCHAR so the Coordinator's review values also fit
--    coordinator_remarks is new: the Coordinator's review note
-- =========================================================
CREATE TABLE blood_requests (
    request_id          INT AUTO_INCREMENT PRIMARY KEY,
    request_code        VARCHAR(20) UNIQUE,
    requester_id        INT NOT NULL,
    patient_name        VARCHAR(100) NOT NULL,
    blood_group         VARCHAR(3) NOT NULL,
    units               INT NOT NULL,
    hospital            VARCHAR(150) NOT NULL,
    city                VARCHAR(50) NOT NULL,
    date_needed         DATE NOT NULL,
    urgency             VARCHAR(20) NOT NULL,
    contact_phone       VARCHAR(20) NOT NULL,
    notes               VARCHAR(200),
    status              VARCHAR(30) NOT NULL DEFAULT 'Pending',
    coordinator_remarks VARCHAR(250) NOT NULL DEFAULT '',
    created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_requests_requester FOREIGN KEY (requester_id) REFERENCES requesters (requester_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =========================================================
-- 6. requester_feedback: feedback from requesters (Requester module, also read by Admin reports)
-- =========================================================
CREATE TABLE requester_feedback (
    feedback_id    INT AUTO_INCREMENT PRIMARY KEY,
    requester_id   INT NOT NULL,
    request_id     INT NULL,
    rating         TINYINT NOT NULL,
    topics         VARCHAR(255) NOT NULL,
    comment        VARCHAR(300) NOT NULL,
    recommendation ENUM('Yes','No') NOT NULL,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_feedback_requester FOREIGN KEY (requester_id) REFERENCES requesters (requester_id) ON DELETE CASCADE,
    CONSTRAINT fk_feedback_request FOREIGN KEY (request_id) REFERENCES blood_requests (request_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =========================================================
-- 7. appointments: a coordinator invites a donor for a request (Donor + Coordinator modules)
-- =========================================================
CREATE TABLE appointments (
    appointment_id   INT AUTO_INCREMENT PRIMARY KEY,
    request_id       INT NOT NULL,
    donor_id         INT NOT NULL,
    coordinator_id   INT NOT NULL,
    centre           VARCHAR(100) NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    donation_type    VARCHAR(20) NOT NULL DEFAULT 'Whole Blood',
    notes            VARCHAR(200) DEFAULT NULL,
    status           VARCHAR(20) NOT NULL DEFAULT 'Pending',
    decline_reason   VARCHAR(200) DEFAULT NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_appointments_request FOREIGN KEY (request_id) REFERENCES blood_requests (request_id) ON UPDATE CASCADE,
    CONSTRAINT fk_appointments_donor FOREIGN KEY (donor_id) REFERENCES donors (donor_id) ON UPDATE CASCADE,
    CONSTRAINT fk_appointments_coordinator FOREIGN KEY (coordinator_id) REFERENCES users (id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =========================================================
-- 8. announcements (Admin module)
-- =========================================================
CREATE TABLE announcements (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    subject    VARCHAR(60)  NOT NULL,
    message    VARCHAR(300) NOT NULL,
    targets    VARCHAR(100) NOT NULL,
    priority   VARCHAR(10)  NOT NULL,
    posted_by  INT          NOT NULL,
    created_at VARCHAR(19)  NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =========================================================
-- 9. coordinator_tasks (Coordinator module)
-- =========================================================
CREATE TABLE coordinator_tasks (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    coordinator_id INT NOT NULL,
    task_text      VARCHAR(80) NOT NULL,
    priority       VARCHAR(10) NOT NULL,
    completed      TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_tasks_coordinator FOREIGN KEY (coordinator_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET FOREIGN_KEY_CHECKS = 1;


-- =========================================================
-- Sample data (fictional people only)
-- =========================================================

-- Admin and coordinators (from Admin's sample data); coordinators log in with their staff ID as username
INSERT INTO users (id, user_code, name, email, phone, username, password, role, city, start_date, is_active, suspend_reason, suspend_details, created_at) VALUES
(1, 'ADM-1001', 'System Admin',  'admin@example.com',  '',            NULL,      '$2y$12$zjrtSQe1k15sPxuZHJs.7upGdSmvbsKil8Y/2rVNVPzVekS1qIgwC', 'Administrator', 'Dhaka',  '',           1, '', '', '2026-01-05 10:00:00'),
(2, 'CO-2001',  'Farhan Kabir',  'farhan@example.com', '01700000011', 'CO-2001', '$2y$10$tPrbPp9nUpnOI9aQ99AWkeOqyCACiDPVx.oXGeMMWyBvHOrER.pqy', 'Coordinator',   'Dhaka',  '2026-01-10', 1, '', '', '2026-01-10 09:00:00'),
(3, 'CO-2002',  'Tania Noor',    'tania@example.com',  '01700000012', 'CO-2002', '$2y$10$tPrbPp9nUpnOI9aQ99AWkeOqyCACiDPVx.oXGeMMWyBvHOrER.pqy', 'Coordinator',   'Sylhet', '2026-02-15', 1, '', '', '2026-02-15 09:00:00'),
(4, 'CO-2003',  'Imran Hossain', 'imran@example.com',  '01700000013', 'CO-2003', '$2y$10$tPrbPp9nUpnOI9aQ99AWkeOqyCACiDPVx.oXGeMMWyBvHOrER.pqy', 'Coordinator',   'Khulna', '2026-03-20', 0, 'Inactive account', 'Not active for a long time.', '2026-03-20 09:00:00');

-- Donor accounts: Tasnim (Donor module) and Admin's sample donors, now with real donor rows so they can log in
INSERT INTO users (id, user_code, name, email, phone, username, password, role, city, address, blood_group, is_active, created_at) VALUES
(5,  'DN-1001', 'Tasnim Rahman', 'tasnim@example.com', '01712345678', 'tasnim_01', '$2y$10$zlykWC.9AFxIuHs2DpcWKuGoSTccX8nNG93JuFZBgg/voeBI4aKUC', 'Donor', 'Dhaka',    'House 5, Road 2, Mirpur', 'AB+', 1, '2026-12-14 22:26:04'),
(6,  'DN-1002', 'Amina Rahman',  'amina@example.com',  '01700000001', 'amina_d',   '$2y$12$F7SFa5FQNWm1Cvf2wTnhR.KWmbEZhC2CJ6Fj8/ZtwaPxIh9YqGDUa', 'Donor', 'Dhaka',    'Road 3, Banani',          'A+',  1, '2026-10-02 09:00:00'),
(7,  'DN-1003', 'Rafi Hasan',    'rafi@example.com',   '01700000002', 'rafi_d',    '$2y$12$F7SFa5FQNWm1Cvf2wTnhR.KWmbEZhC2CJ6Fj8/ZtwaPxIh9YqGDUa', 'Donor', 'Sylhet',   'Zindabazar, Sylhet',      'O+',  1, '2026-10-05 11:30:00'),
(8,  'DN-1004', 'Nadia Islam',   'nadia@example.com',  '01700000003', 'nadia_d',   '$2y$12$F7SFa5FQNWm1Cvf2wTnhR.KWmbEZhC2CJ6Fj8/ZtwaPxIh9YqGDUa', 'Donor', 'Khulna',   'Sonadanga, Khulna',       'B+',  0, '2026-10-11 14:20:00'),
(9,  'DN-1005', 'Sami Ahmed',    'sami@example.com',   '01700000004', 'sami_d',    '$2y$12$F7SFa5FQNWm1Cvf2wTnhR.KWmbEZhC2CJ6Fj8/ZtwaPxIh9YqGDUa', 'Donor', 'Dhaka',    'Road 9, Uttara',          'O-',  1, '2026-11-01 16:45:00'),
(10, 'DN-1006', 'Mira Akter',    'mira@example.com',   '01700000005', 'mira_d',    '$2y$12$F7SFa5FQNWm1Cvf2wTnhR.KWmbEZhC2CJ6Fj8/ZtwaPxIh9YqGDUa', 'Donor', 'Rajshahi', 'Shaheb Bazar, Rajshahi',  'A-',  1, '2026-11-09 08:10:00');

INSERT INTO donors (donor_id, user_id, date_of_birth, blood_group, gender, last_donation_date, contact_methods, availability_status) VALUES
(1, 5,  '2003-05-20', 'AB+', 'Female', NULL,         'Email,SMS',  'Available'),
(2, 6,  '2000-03-14', 'A+',  'Female', '2026-06-10', 'Phone Call', 'Available'),
(3, 7,  '1998-11-02', 'O+',  'Male',   NULL,         'SMS',        'Available'),
(4, 8,  '2001-07-25', 'B+',  'Female', NULL,         'Email',      'Not Available'),
(5, 9,  '1999-01-30', 'O-',  'Male',   '2026-08-01', 'Phone Call', 'Available'),
(6, 10, '2002-09-18', 'A-',  'Female', NULL,         'Email,SMS',  'Not Set');

INSERT INTO availability (availability_id, donor_id, status, available_days, time_slot, centre, available_from, reason, unavailable_until) VALUES
(1, 1, 'Available',     'Sunday, Monday', 'Morning', 'Dhaka Central Blood Centre',    '2026-12-31', NULL, NULL),
(2, 2, 'Available',     'Saturday',       'Evening', 'Mirpur Community Blood Centre', '2027-01-02', NULL, NULL),
(3, 4, 'Not Available', NULL, NULL, NULL, NULL, 'Travel', '2027-02-01');

-- Requesters: Karim (Donor module test account) and Admin's two sample requesters
INSERT INTO requesters (requester_id, name, email, phone, requester_type, city, address, username, password, is_active) VALUES
(1, 'Karim Hossain', 'karim@example.com',  '01922222222', 'Individual',     'Dhaka',  'Road 7, Dhanmondi',  'karim_req',  '$2y$10$HlHjd3dB3ZNXEmwSqk44m.zVZ34DSCAx99c7MelqKmz8HxYf0z8J2', 1),
(2, 'Sadia Karim',   'sadia@example.com',  '01700000006', 'Individual',     'Dhaka',  'Road 2, Mohammadpur', 'sadia_req', '$2y$12$F7SFa5FQNWm1Cvf2wTnhR.KWmbEZhC2CJ6Fj8/ZtwaPxIh9YqGDUa', 1),
(3, 'Sample Family', 'family@example.com', '01700000007', 'Hospital staff', 'Sylhet', 'Amberkhana, Sylhet',  'family_req', '$2y$12$F7SFa5FQNWm1Cvf2wTnhR.KWmbEZhC2CJ6Fj8/ZtwaPxIh9YqGDUa', 0);

-- Blood requests: Admin's 12 samples (given to Sadia and Sample Family) and the Donor module's 2 (Karim)
INSERT INTO blood_requests (request_id, request_code, requester_id, patient_name, blood_group, units, hospital, city, date_needed, urgency, contact_phone, notes, status, created_at) VALUES
(1,  'REQ-0001', 2, 'Patient A',   'A+',  2, 'Demo Hospital',                  'Dhaka',      '2026-11-15', 'Urgent',    '01700000006', NULL, 'Pending',       '2026-11-10 10:00:00'),
(2,  'REQ-0002', 3, 'Patient B',   'O+',  1, 'Sample Clinic',                  'Sylhet',     '2026-11-18', 'Normal',    '01700000007', NULL, 'Pending',       '2026-11-11 12:00:00'),
(3,  'REQ-0003', 2, 'Patient C',   'B+',  3, 'City Hospital',                  'Dhaka',      '2026-11-12', 'Emergency', '01700000006', NULL, 'Under Review',  '2026-11-09 08:30:00'),
(4,  'REQ-0004', 2, 'Patient D',   'AB+', 1, 'Demo Medical Centre',            'Chattogram', '2026-11-20', 'Normal',    '01700000006', NULL, 'Pending',       '2026-11-12 15:00:00'),
(5,  'REQ-0005', 2, 'Patient E',   'O-',  2, 'City Hospital',                  'Dhaka',      '2026-11-22', 'Urgent',    '01700000006', NULL, 'Donor Matched', '2026-11-13 09:40:00'),
(6,  'REQ-0006', 3, 'Patient F',   'A+',  1, 'Sample Clinic',                  'Rajshahi',   '2026-11-25', 'Normal',    '01700000007', NULL, 'Completed',     '2026-11-14 11:20:00'),
(7,  'REQ-0007', 3, 'Patient G',   'O+',  2, 'Demo Hospital',                  'Khulna',     '2026-11-28', 'Urgent',    '01700000007', NULL, 'Completed',     '2026-11-16 14:10:00'),
(8,  'REQ-0008', 2, 'Patient H',   'B-',  1, 'City Hospital',                  'Dhaka',      '2026-12-01', 'Normal',    '01700000006', NULL, 'Cancelled',     '2026-11-20 16:00:00'),
(9,  'REQ-0009', 3, 'Patient I',   'A-',  2, 'Sample Clinic',                  'Sylhet',     '2026-12-03', 'Emergency', '01700000007', NULL, 'Under Review',  '2026-11-25 07:50:00'),
(10, 'REQ-0010', 2, 'Patient J',   'O+',  1, 'Demo Hospital',                  'Dhaka',      '2026-12-05', 'Normal',    '01700000006', NULL, 'Completed',     '2026-11-28 13:30:00'),
(11, 'REQ-0011', 3, 'Patient K',   'AB-', 1, 'Demo Medical Centre',            'Barishal',   '2026-12-08', 'Urgent',    '01700000007', NULL, 'Under Review',  '2026-12-02 10:15:00'),
(12, 'REQ-0012', 2, 'Patient L',   'B+',  2, 'City Hospital',                  'Dhaka',      '2026-12-12', 'Normal',    '01700000006', NULL, 'Pending',       '2026-12-06 18:00:00'),
(13, 'REQ-0013', 1, 'Rahim Uddin', 'AB+', 2, 'Dhaka Medical College Hospital', 'Dhaka',      '2026-12-24', 'Urgent',    '01922222222', NULL, 'Donor Matched', '2026-12-19 01:05:41'),
(14, 'REQ-0014', 1, 'Ayesha Khan', 'AB+', 1, 'Square Hospital',                'Dhaka',      '2027-01-03', 'Normal',    '01922222222', NULL, 'Donor Matched', '2026-12-19 01:05:41');

-- Appointments for Tasnim (Donor module samples), scheduled by coordinator Farhan (users.id 2)
INSERT INTO appointments (appointment_id, request_id, donor_id, coordinator_id, centre, appointment_date, appointment_time, donation_type, notes, status, decline_reason) VALUES
(1, 13, 1, 2, 'Dhaka Central Blood Centre',    '2026-12-24', '10:00:00', 'Whole Blood', 'Please bring your NID card.',            'Accepted',  NULL),
(2, 14, 1, 2, 'Mirpur Community Blood Centre', '2026-12-28', '14:00:00', 'Whole Blood', NULL,                                     'Accepted',  NULL),
(3, 13, 1, 2, 'Uttara Donation Centre',        '2027-01-03', '11:30:00', 'Platelets',   NULL,                                     'Declined',  'I will be travelling that week.'),
(4, 14, 1, 2, 'Dhaka Central Blood Centre',    '2026-07-18', '10:00:00', 'Whole Blood', NULL,                                     'Completed', NULL),
(5, 13, 1, 2, 'Mirpur Community Blood Centre', '2026-03-02', '11:00:00', 'Whole Blood', NULL,                                     'Completed', NULL),
(6, 13, 1, 2, 'Uttara Donation Centre',        '2027-01-08', '09:30:00', 'Whole Blood', 'Please eat a light meal before coming.', 'Pending',   NULL),
(7, 14, 1, 2, 'Dhaka Central Blood Centre',    '2027-01-12', '15:00:00', 'Platelets',   NULL,                                     'Pending',   NULL);

-- Feedback (Admin's 6 samples, now saved where the Requester module writes feedback)
INSERT INTO requester_feedback (requester_id, request_id, rating, topics, comment, recommendation, created_at) VALUES
(3, 7,    5, 'Response Time',      'Found a donor very fast.', 'Yes', '2026-11-17 10:00:00'),
(3, 6,    4, 'Overall Service',    'Good service.',            'Yes', '2026-11-26 12:30:00'),
(2, 10,   5, 'Communication',      'Coordinator was helpful.', 'Yes', '2026-11-29 09:15:00'),
(2, NULL, 3, 'Response Time',      'Took some time.',          'No',  '2026-12-01 15:45:00'),
(2, NULL, 4, 'Website Experience', '',                         'Yes', '2026-12-07 11:00:00'),
(3, NULL, 5, 'Overall Service',    'Thank you.',               'Yes', '2026-12-10 17:20:00');
