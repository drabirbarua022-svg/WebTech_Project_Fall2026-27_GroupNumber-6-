CREATE DATABASE IF NOT EXISTS donorconnect;
USE donorconnect;

CREATE TABLE IF NOT EXISTS requesters (
    requester_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL UNIQUE,
    requester_type VARCHAR(30) NOT NULL,
   
    city VARCHAR(50) NOT NULL,
    address VARCHAR(255) NOT NULL,
    username VARCHAR(30) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS blood_requests (
    request_id INT AUTO_INCREMENT PRIMARY KEY,
    request_code VARCHAR(20) UNIQUE,
    requester_id INT NOT NULL,
    patient_name VARCHAR(100) NOT NULL,
    blood_group VARCHAR(3) NOT NULL,
    units INT NOT NULL,
    hospital VARCHAR(150) NOT NULL,
    city VARCHAR(50) NOT NULL,
    date_needed DATE NOT NULL,
    urgency VARCHAR(20) NOT NULL,
    contact_phone VARCHAR(20) NOT NULL,
    notes VARCHAR(200),
    status ENUM('Pending','Under Review','Donor Matched','Completed','Cancelled') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (requester_id) REFERENCES requesters(requester_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS requester_feedback (
    feedback_id INT AUTO_INCREMENT PRIMARY KEY,
    requester_id INT NOT NULL,
    request_id INT NULL,
    rating TINYINT NOT NULL,
    topics VARCHAR(255) NOT NULL,
    comment VARCHAR(300) NOT NULL,
    recommendation ENUM('Yes','No') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (requester_id) REFERENCES requesters(requester_id) ON DELETE CASCADE,
    FOREIGN KEY (request_id) REFERENCES blood_requests(request_id) ON DELETE CASCADE
);

-- Keep request_id optional so logged-in users can submit general feedback.
ALTER TABLE requester_feedback MODIFY request_id INT NULL;
