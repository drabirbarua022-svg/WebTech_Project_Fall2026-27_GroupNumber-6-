-- DonorConnect database (Admin module needs these tables)
-- How to use: open phpMyAdmin > Import > choose this file > Go
-- If you already imported an older donorconnect database, delete it first in phpMyAdmin.

CREATE DATABASE donorconnect;
USE donorconnect;

-- One table for all roles (Donor, Requester, Coordinator, Administrator)
-- Dates are saved as text like 2026-12-21 10:30:00
-- An empty value is saved as ''
CREATE TABLE users (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_code       VARCHAR(20)  NOT NULL,
    name            VARCHAR(100) NOT NULL,
    email           VARCHAR(100) NOT NULL,
    phone           VARCHAR(15)  NOT NULL,
    password        VARCHAR(255) NOT NULL,
    role            VARCHAR(20)  NOT NULL,
    city            VARCHAR(50)  NOT NULL,
    blood_group     VARCHAR(3)   NOT NULL,
    start_date      VARCHAR(10)  NOT NULL,
    is_active       INT          NOT NULL,
    suspend_reason  VARCHAR(50)  NOT NULL,
    suspend_details VARCHAR(300) NOT NULL,
    failed_attempts INT          NOT NULL,
    locked_until    VARCHAR(19)  NOT NULL,
    remember_token  VARCHAR(255) NOT NULL,
    created_at      VARCHAR(19)  NOT NULL
);

CREATE TABLE announcements (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    subject    VARCHAR(60)  NOT NULL,
    message    VARCHAR(300) NOT NULL,
    targets    VARCHAR(100) NOT NULL,
    priority   VARCHAR(10)  NOT NULL,
    posted_by  INT          NOT NULL,
    created_at VARCHAR(19)  NOT NULL
);

-- The Requester module will save blood requests here
CREATE TABLE blood_requests (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    request_code VARCHAR(20)  NOT NULL,
    patient_name VARCHAR(100) NOT NULL,
    blood_group  VARCHAR(3)   NOT NULL,
    units        INT          NOT NULL,
    city         VARCHAR(50)  NOT NULL,
    hospital     VARCHAR(100) NOT NULL,
    needed_date  VARCHAR(10)  NOT NULL,
    urgency      VARCHAR(10)  NOT NULL,
    status       VARCHAR(20)  NOT NULL,
    created_at   VARCHAR(19)  NOT NULL
);

-- The Requester feedback page will save feedback here
CREATE TABLE feedback (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    rating          INT          NOT NULL,
    would_recommend INT          NOT NULL,
    comment         VARCHAR(300) NOT NULL,
    created_at      VARCHAR(19)  NOT NULL
);

-- Sample data
-- Admin password: Admin123      Other users password: Demo1234
INSERT INTO users (user_code, name, email, phone, password, role, city, blood_group, start_date, is_active, suspend_reason, suspend_details, failed_attempts, locked_until, remember_token, created_at) VALUES
('ADM-1001','System Admin','admin@example.com','','$2y$12$zjrtSQe1k15sPxuZHJs.7upGdSmvbsKil8Y/2rVNVPzVekS1qIgwC','Administrator','Dhaka','','',1,'','',0,'','','2026-01-05 10:00:00'),
('DN-1001','Amina Rahman','amina@example.com','01700000001','$2y$12$F7SFa5FQNWm1Cvf2wTnhR.KWmbEZhC2CJ6Fj8/ZtwaPxIh9YqGDUa','Donor','Dhaka','A+','',1,'','',0,'','','2026-10-02 09:00:00'),
('DN-1002','Rafi Hasan','rafi@example.com','01700000002','$2y$12$F7SFa5FQNWm1Cvf2wTnhR.KWmbEZhC2CJ6Fj8/ZtwaPxIh9YqGDUa','Donor','Sylhet','O+','',1,'','',0,'','','2026-10-05 11:30:00'),
('DN-1003','Nadia Islam','nadia@example.com','01700000003','$2y$12$F7SFa5FQNWm1Cvf2wTnhR.KWmbEZhC2CJ6Fj8/ZtwaPxIh9YqGDUa','Donor','Khulna','B+','',0,'','',0,'','','2026-10-11 14:20:00'),
('DN-1004','Sami Ahmed','sami@example.com','01700000004','$2y$12$F7SFa5FQNWm1Cvf2wTnhR.KWmbEZhC2CJ6Fj8/ZtwaPxIh9YqGDUa','Donor','Dhaka','O-','',1,'','',0,'','','2026-11-01 16:45:00'),
('DN-1005','Mira Akter','mira@example.com','01700000005','$2y$12$F7SFa5FQNWm1Cvf2wTnhR.KWmbEZhC2CJ6Fj8/ZtwaPxIh9YqGDUa','Donor','Rajshahi','A-','',1,'','',0,'','','2026-11-09 08:10:00'),
('REQ-4001','Sadia Karim','sadia@example.com','01700000006','$2y$12$F7SFa5FQNWm1Cvf2wTnhR.KWmbEZhC2CJ6Fj8/ZtwaPxIh9YqGDUa','Requester','Dhaka','','',1,'','',0,'','','2026-10-20 13:00:00'),
('REQ-4002','Sample Family','family@example.com','01700000007','$2y$12$F7SFa5FQNWm1Cvf2wTnhR.KWmbEZhC2CJ6Fj8/ZtwaPxIh9YqGDUa','Requester','Sylhet','','',0,'','',0,'','','2026-10-25 17:15:00'),
('CO-2001','Farhan Kabir','farhan@example.com','01700000011','$2y$12$F7SFa5FQNWm1Cvf2wTnhR.KWmbEZhC2CJ6Fj8/ZtwaPxIh9YqGDUa','Coordinator','Dhaka','','2026-01-10',1,'','',0,'','','2026-01-10 09:00:00'),
('CO-2002','Tania Noor','tania@example.com','01700000012','$2y$12$F7SFa5FQNWm1Cvf2wTnhR.KWmbEZhC2CJ6Fj8/ZtwaPxIh9YqGDUa','Coordinator','Sylhet','','2026-02-15',1,'','',0,'','','2026-02-15 09:00:00'),
('CO-2003','Imran Hossain','imran@example.com','01700000013','$2y$12$F7SFa5FQNWm1Cvf2wTnhR.KWmbEZhC2CJ6Fj8/ZtwaPxIh9YqGDUa','Coordinator','Khulna','','2026-03-20',0,'Inactive account','Not active for a long time.',0,'','','2026-03-20 09:00:00');

INSERT INTO blood_requests (request_code, patient_name, blood_group, units, city, hospital, needed_date, urgency, status, created_at) VALUES
('REQ-5001','Patient A','A+',2,'Dhaka','Demo Hospital','2026-11-15','Urgent','Pending','2026-11-10 10:00:00'),
('REQ-5002','Patient B','O+',1,'Sylhet','Sample Clinic','2026-11-18','Normal','Pending','2026-11-11 12:00:00'),
('REQ-5003','Patient C','B+',3,'Dhaka','City Hospital','2026-11-12','Emergency','Under Review','2026-11-09 08:30:00'),
('REQ-5004','Patient D','AB+',1,'Chattogram','Demo Medical Centre','2026-11-20','Normal','Pending','2026-11-12 15:00:00'),
('REQ-5005','Patient E','O-',2,'Dhaka','City Hospital','2026-11-22','Urgent','Donor Matched','2026-11-13 09:40:00'),
('REQ-5006','Patient F','A+',1,'Rajshahi','Sample Clinic','2026-11-25','Normal','Completed','2026-11-14 11:20:00'),
('REQ-5007','Patient G','O+',2,'Khulna','Demo Hospital','2026-11-28','Urgent','Completed','2026-11-16 14:10:00'),
('REQ-5008','Patient H','B-',1,'Dhaka','City Hospital','2026-12-01','Normal','Cancelled','2026-11-20 16:00:00'),
('REQ-5009','Patient I','A-',2,'Sylhet','Sample Clinic','2026-12-03','Emergency','Under Review','2026-11-25 07:50:00'),
('REQ-5010','Patient J','O+',1,'Dhaka','Demo Hospital','2026-12-05','Normal','Completed','2026-11-28 13:30:00'),
('REQ-5011','Patient K','AB-',1,'Barishal','Demo Medical Centre','2026-12-08','Urgent','Under Review','2026-12-02 10:15:00'),
('REQ-5012','Patient L','B+',2,'Dhaka','City Hospital','2026-12-12','Normal','Pending','2026-12-06 18:00:00');

INSERT INTO feedback (rating, would_recommend, comment, created_at) VALUES
(5,1,'Found a donor very fast.','2026-11-17 10:00:00'),
(4,1,'Good service.','2026-11-26 12:30:00'),
(5,1,'Coordinator was helpful.','2026-11-29 09:15:00'),
(3,0,'Took some time.','2026-12-01 15:45:00'),
(4,1,'','2026-12-07 11:00:00'),
(5,1,'Thank you.','2026-12-10 17:20:00');
