CREATE DATABASE IF NOT EXISTS section_j;
USE section_j;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    username VARCHAR(20) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS donors (
    id VARCHAR(20) PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    blood VARCHAR(3) NOT NULL,
    city VARCHAR(40) NOT NULL,
    available TINYINT(1) NOT NULL DEFAULT 1,
    phone VARCHAR(20) NOT NULL
);

CREATE TABLE IF NOT EXISTS requests (
    id VARCHAR(20) PRIMARY KEY,
    patient VARCHAR(80) NOT NULL,
    blood VARCHAR(3) NOT NULL,
    units INT NOT NULL,
    city VARCHAR(40) NOT NULL,
    hospital VARCHAR(100) NOT NULL,
    needed_date DATE NOT NULL,
    urgency VARCHAR(20) NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'Pending',
    remarks VARCHAR(250) NOT NULL DEFAULT ''
);

CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id VARCHAR(20) NOT NULL,
    request_id VARCHAR(20) NOT NULL,
    centre VARCHAR(40) NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time VARCHAR(5) NOT NULL,
    notes VARCHAR(200) NOT NULL DEFAULT '',
    status VARCHAR(20) NOT NULL DEFAULT 'Planned',
    FOREIGN KEY (donor_id) REFERENCES donors(id),
    FOREIGN KEY (request_id) REFERENCES requests(id)
);

CREATE TABLE IF NOT EXISTS coordinator_tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    coordinator_id INT NOT NULL,
    task_text VARCHAR(80) NOT NULL,
    priority VARCHAR(10) NOT NULL,
    completed TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (coordinator_id) REFERENCES users(id)
);

INSERT IGNORE INTO donors (id, name, blood, city, available, phone) VALUES
('DN-1001', 'Amina Rahman', 'A+', 'Dhaka', 1, '01700000001'),
('DN-1002', 'Rafi Hasan', 'O+', 'Dhaka', 1, '01700000002'),
('DN-1003', 'Nila Islam', 'B+', 'Sylhet', 0, '01700000003'),
('DN-1004', 'Arif Chowdhury', 'AB+', 'Chattogram', 1, '01700000004'),
('DN-1005', 'Sara Akter', 'O-', 'Rajshahi', 1, '01700000005');

INSERT IGNORE INTO requests (id, patient, blood, units, city, hospital, needed_date, urgency, status) VALUES
('REQ-4001', 'Patient A', 'A+', 2, 'Dhaka', 'Demo Hospital', '2026-11-15', 'Urgent', 'Pending'),
('REQ-4002', 'Patient B', 'O+', 1, 'Sylhet', 'Sample Clinic', '2026-11-18', 'Normal', 'Pending'),
('REQ-4003', 'Patient C', 'B+', 3, 'Dhaka', 'City Hospital', '2026-11-12', 'Emergency', 'Under Review'),
('REQ-4004', 'Patient D', 'AB+', 1, 'Chattogram', 'Demo Medical Centre', '2026-11-20', 'Normal', 'Pending');
