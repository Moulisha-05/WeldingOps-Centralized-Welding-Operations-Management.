-- Centralized Welding Operations Management System
-- Database Schema for MySQL
-- Created for XAMPP Environment

-- Drop database if exists and create new
DROP DATABASE IF EXISTS welding_db;
CREATE DATABASE welding_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE welding_db;

-- ============================================
-- TABLE: users
-- Stores all user accounts (Admin, Supervisor, Worker)
-- ============================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'supervisor', 'worker') NOT NULL DEFAULT 'worker',
    phone VARCHAR(20),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- TABLE: workers
-- Extended profile data for workers
-- ============================================
CREATE TABLE workers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    employee_id VARCHAR(20) UNIQUE,
    skills TEXT,
    experience_years INT DEFAULT 0,
    specialization VARCHAR(100),
    certification VARCHAR(255),
    hourly_rate DECIMAL(10,2),
    availability ENUM('available', 'busy', 'off_duty') DEFAULT 'available',
    join_date DATE,
    address TEXT,
    emergency_contact VARCHAR(100),
    performance_score DECIMAL(5,2) DEFAULT 0.00,
    total_jobs_completed INT DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- TABLE: machines
-- Welding machine inventory and details
-- ============================================
CREATE TABLE machines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    machine_code VARCHAR(50) NOT NULL UNIQUE,
    machine_name VARCHAR(100) NOT NULL,
    machine_type VARCHAR(50) NOT NULL,
    manufacturer VARCHAR(100),
    model_number VARCHAR(50),
    serial_number VARCHAR(50),
    purchase_date DATE,
    status ENUM('available', 'in_use', 'maintenance', 'out_of_order') DEFAULT 'available',
    last_maintenance_date DATE,
    next_maintenance_date DATE,
    location VARCHAR(100),
    specifications TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- TABLE: jobs
-- Job assignments and tracking
-- ============================================
CREATE TABLE jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_code VARCHAR(50) NOT NULL UNIQUE,
    job_title VARCHAR(200) NOT NULL,
    description TEXT,
    material_type VARCHAR(100),
    material_thickness VARCHAR(50),
    welding_type VARCHAR(50),
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    status ENUM('pending', 'assigned', 'in_progress', 'completed', 'cancelled') DEFAULT 'pending',
    worker_id INT,
    machine_id INT,
    assigned_by INT,
    estimated_hours DECIMAL(8,2),
    actual_hours DECIMAL(8,2),
    deadline DATE,
    started_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    quality_rating INT CHECK (quality_rating BETWEEN 1 AND 5),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE SET NULL,
    FOREIGN KEY (machine_id) REFERENCES machines(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- TABLE: job_status_history
-- Track all status changes for jobs
-- ============================================
CREATE TABLE job_status_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL,
    old_status VARCHAR(50),
    new_status VARCHAR(50) NOT NULL,
    changed_by INT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- TABLE: performance_scores
-- Worker performance metrics and scoring
-- ============================================
CREATE TABLE performance_scores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    worker_id INT NOT NULL,
    job_id INT,
    efficiency_score DECIMAL(5,2),
    quality_score DECIMAL(5,2),
    timeliness_score DECIMAL(5,2),
    overall_score DECIMAL(5,2),
    calculated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    calculated_by INT,
    notes TEXT,
    FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE CASCADE,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE SET NULL,
    FOREIGN KEY (calculated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- TABLE: notifications
-- System notifications for users
-- ============================================
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
    related_type VARCHAR(50),
    related_id INT,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- TABLE: maintenance_logs
-- Machine maintenance records
-- ============================================
CREATE TABLE maintenance_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    machine_id INT NOT NULL,
    maintenance_type VARCHAR(50) NOT NULL,
    description TEXT,
    cost DECIMAL(10,2),
    performed_by VARCHAR(100),
    maintenance_date DATE NOT NULL,
    next_due_date DATE,
    status ENUM('scheduled', 'in_progress', 'completed', 'cancelled') DEFAULT 'scheduled',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (machine_id) REFERENCES machines(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- INDEXES for better performance
-- ============================================
CREATE INDEX idx_jobs_worker ON jobs(worker_id);
CREATE INDEX idx_jobs_machine ON jobs(machine_id);
CREATE INDEX idx_jobs_status ON jobs(status);
CREATE INDEX idx_jobs_priority ON jobs(priority);
CREATE INDEX idx_jobs_deadline ON jobs(deadline);
CREATE INDEX idx_notifications_user ON notifications(user_id);
CREATE INDEX idx_notifications_read ON notifications(is_read);
CREATE INDEX idx_performance_worker ON performance_scores(worker_id);
CREATE INDEX idx_machines_status ON machines(status);

-- ============================================
-- SAMPLE DATA
-- ============================================

-- Insert Admin User (password: admin123)
INSERT INTO users (username, email, password, full_name, role, phone, status) VALUES
('admin', 'admin@weldingops.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin', '9876543210', 'active');

-- Insert Sample Supervisors (password: supervisor123)
INSERT INTO users (username, email, password, full_name, role, phone, status) VALUES
('supervisor1', 'supervisor1@weldingops.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Smith', 'supervisor', '9876543211', 'active'),
('supervisor2', 'supervisor2@weldingops.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sarah Johnson', 'supervisor', '9876543212', 'active');

-- Insert Sample Workers (password: worker123)
INSERT INTO users (username, email, password, full_name, role, phone, status) VALUES
('worker1', 'worker1@weldingops.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mike Wilson', 'worker', '9876543213', 'active'),
('worker2', 'worker2@weldingops.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'David Brown', 'worker', '9876543214', 'active'),
('worker3', 'worker3@weldingops.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Robert Lee', 'worker', '9876543215', 'active'),
('worker4', 'worker4@weldingops.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'James Taylor', 'worker', '9876543216', 'active');

-- Insert Worker Profiles
INSERT INTO workers (user_id, employee_id, skills, experience_years, specialization, certification, hourly_rate, availability, join_date, address, emergency_contact, performance_score, total_jobs_completed) VALUES
(4, 'EMP001', 'MIG Welding, TIG Welding, Arc Welding', 5, 'Structural Welding', 'AWS Certified Welder', 25.00, 'available', '2019-03-15', '123 Main St, Industrial Area', 'Jane Wilson: 9876543217', 85.50, 45),
(5, 'EMP002', 'TIG Welding, Aluminum Welding', 3, 'Precision Welding', 'AWS D1.1 Certification', 22.00, 'available', '2020-06-20', '456 Oak Ave, Factory District', 'Mary Brown: 9876543218', 78.25, 32),
(6, 'EMP003', 'MIG Welding, Flux Core, Stick Welding', 7, 'Heavy Fabrication', 'AWS Certified Advanced', 28.00, 'busy', '2017-11-10', '789 Pine Rd, Manufacturing Zone', 'Lisa Lee: 9876543219', 92.00, 68),
(7, 'EMP004', 'TIG Welding, Stainless Steel', 4, 'Pipe Welding', 'ASME Section IX', 24.00, 'available', '2019-08-05', '321 Elm St, Welders Colony', 'Tom Taylor: 9876543220', 81.75, 38);

-- Insert Sample Machines
INSERT INTO machines (machine_code, machine_name, machine_type, manufacturer, model_number, serial_number, purchase_date, status, last_maintenance_date, next_maintenance_date, location, specifications) VALUES
('MCH001', 'Lincoln Electric Power MIG 256', 'MIG Welder', 'Lincoln Electric', 'K3068-1', 'SN123456789', '2020-01-15', 'available', '2023-11-01', '2024-02-01', 'Bay A - Station 1', 'Input: 230V/460V, Output: 30-300A, Duty Cycle: 40% @ 250A'),
('MCH002', 'Miller Dynasty 280 DX', 'TIG Welder', 'Miller Electric', '907514', 'SN987654321', '2021-03-20', 'in_use', '2023-10-15', '2024-01-15', 'Bay A - Station 2', 'Input: 208-575V, Output: 1-280A, AC/DC TIG, Pulsing'),
('MCH003', 'ESAB Rebel EMP 285ic', 'Multi-Process', 'ESAB', '0558102540', 'SN456789123', '2022-06-10', 'available', '2023-12-01', '2024-03-01', 'Bay B - Station 1', 'MIG/Flux/TIG/Stick, Input: 230V, Output: 285A'),
('MCH004', 'Lincoln Electric Invertec V350-Pro', 'Stick Welder', 'Lincoln Electric', 'K1729-9', 'SN789123456', '2019-09-05', 'maintenance', '2023-08-20', '2023-11-20', 'Maintenance Bay', 'Input: 380-575V, Output: 5-425A, CC/CV'),
('MCH005', 'Miller Millermatic 252', 'MIG Welder', 'Miller Electric', '907321', 'SN321654987', '2021-11-15', 'available', '2023-11-10', '2024-02-10', 'Bay B - Station 2', 'Input: 208-240V, Output: 30-300A, Wire Feed');

-- Insert Sample Jobs
INSERT INTO jobs (job_code, job_title, description, material_type, material_thickness, welding_type, priority, status, worker_id, machine_id, assigned_by, estimated_hours, actual_hours, deadline, started_at, completed_at, quality_rating, notes) VALUES
('JOB001', 'Steel Frame Assembly', 'Weld structural steel frames for warehouse construction', 'Carbon Steel', '10mm', 'MIG Welding', 'high', 'completed', 1, 1, 2, 40.00, 38.50, '2023-12-15', '2023-12-01 08:00:00', '2023-12-14 16:30:00', 5, 'Completed ahead of schedule with excellent quality'),
('JOB002', 'Aluminum Tank Fabrication', 'Fabricate and weld aluminum storage tanks', 'Aluminum 6061', '6mm', 'TIG Welding', 'urgent', 'in_progress', 2, 2, 2, 60.00, 35.00, '2024-01-20', '2024-01-05 09:00:00', NULL, NULL, 'Precision welding required, using pulse settings'),
('JOB003', 'Pipeline Repair', 'Repair corroded sections of industrial pipeline', 'Carbon Steel', '12mm', 'Stick Welding', 'high', 'assigned', 3, 4, 3, 24.00, NULL, '2024-01-25', NULL, NULL, NULL, 'Waiting for machine maintenance completion'),
('JOB004', 'Stainless Steel Railing', 'Fabricate decorative stainless steel railings', 'Stainless Steel 304', '3mm', 'TIG Welding', 'medium', 'pending', NULL, NULL, 2, 20.00, NULL, '2024-02-10', NULL, NULL, NULL, 'Architectural project, aesthetic finish required'),
('JOB005', 'Heavy Equipment Repair', 'Repair bucket and arm welds on excavator', 'Hardox Steel', '15mm', 'Flux Core', 'high', 'completed', 1, 3, 3, 16.00, 14.00, '2023-12-20', '2023-12-18 08:00:00', '2023-12-19 18:00:00', 4, 'Used flux core for better penetration'),
('JOB006', 'Pressure Vessel Welding', 'Weld seams on ASME pressure vessel', 'Carbon Steel', '20mm', 'Submerged Arc', 'urgent', 'assigned', 3, 1, 2, 80.00, NULL, '2024-02-05', NULL, NULL, NULL, 'X-ray inspection required after completion'),
('JOB007', 'Custom Metal Artwork', 'Create custom metal sculpture for client', 'Mild Steel', '5mm', 'MIG/TIG', 'low', 'pending', NULL, NULL, 2, 30.00, NULL, '2024-03-01', NULL, NULL, NULL, 'Creative project, flexible timeline'),
('JOB008', 'Truck Bed Fabrication', 'Fabricate custom flatbed for pickup truck', 'Aluminum', '4mm', 'MIG Welding', 'medium', 'completed', 4, 5, 3, 25.00, 26.50, '2023-12-30', '2023-12-20 08:00:00', '2023-12-29 17:00:00', 4, 'Slight delay due to material delivery');

-- Insert Job Status History
INSERT INTO job_status_history (job_id, old_status, new_status, changed_by, notes, created_at) VALUES
(1, 'pending', 'assigned', 2, 'Assigned to Mike Wilson', '2023-11-28 10:00:00'),
(1, 'assigned', 'in_progress', 4, 'Started work on steel frames', '2023-12-01 08:00:00'),
(1, 'in_progress', 'completed', 4, 'All frames completed and inspected', '2023-12-14 16:30:00'),
(2, 'pending', 'assigned', 2, 'Assigned to David Brown - urgent priority', '2024-01-03 14:00:00'),
(2, 'assigned', 'in_progress', 5, 'Started aluminum tank fabrication', '2024-01-05 09:00:00'),
(3, 'pending', 'assigned', 3, 'Assigned to Robert Lee', '2024-01-10 11:00:00'),
(5, 'pending', 'assigned', 3, 'Assigned to Mike Wilson', '2023-12-17 09:00:00'),
(5, 'assigned', 'in_progress', 4, 'Started excavator repair', '2023-12-18 08:00:00'),
(5, 'in_progress', 'completed', 4, 'Repair completed and tested', '2023-12-19 18:00:00'),
(6, 'pending', 'assigned', 2, 'Assigned to Robert Lee - high priority vessel', '2024-01-12 10:00:00'),
(8, 'pending', 'assigned', 3, 'Assigned to James Taylor', '2023-12-19 09:00:00'),
(8, 'assigned', 'in_progress', 7, 'Started flatbed fabrication', '2023-12-20 08:00:00'),
(8, 'in_progress', 'completed', 7, 'Flatbed completed and delivered', '2023-12-29 17:00:00');

-- Insert Performance Scores
INSERT INTO performance_scores (worker_id, job_id, efficiency_score, quality_score, timeliness_score, overall_score, calculated_at, calculated_by, notes) VALUES
(1, 1, 96.25, 100.00, 100.00, 98.75, '2023-12-15 09:00:00', 2, 'Excellent performance on steel frame project'),
(1, 5, 87.50, 80.00, 100.00, 89.17, '2023-12-20 10:00:00', 3, 'Good work on heavy equipment repair'),
(2, 2, 58.33, NULL, NULL, 58.33, '2024-01-15 14:00:00', 2, 'Currently in progress'),
(3, 3, NULL, NULL, NULL, NULL, '2024-01-12 10:00:00', 2, 'Not started yet'),
(4, 8, 94.34, 80.00, 100.00, 91.45, '2023-12-30 09:00:00', 3, 'Good work on custom flatbed');

-- Insert Notifications
INSERT INTO notifications (user_id, title, message, type, related_type, related_id, is_read, created_at, read_at) VALUES
(4, 'New Job Assigned', 'You have been assigned to job JOB001: Steel Frame Assembly', 'info', 'job', 1, 1, '2023-11-28 10:00:00', '2023-11-28 10:05:00'),
(5, 'New Job Assigned', 'You have been assigned to job JOB002: Aluminum Tank Fabrication (URGENT)', 'warning', 'job', 2, 1, '2024-01-03 14:00:00', '2024-01-03 14:10:00'),
(6, 'New Job Assigned', 'You have been assigned to job JOB003: Pipeline Repair', 'info', 'job', 3, 0, '2024-01-10 11:00:00', NULL),
(4, 'Job Completed', 'Job JOB001 has been marked as completed. Great work!', 'success', 'job', 1, 1, '2023-12-14 16:30:00', '2023-12-14 17:00:00'),
(4, 'New Job Assigned', 'You have been assigned to job JOB005: Heavy Equipment Repair', 'info', 'job', 5, 1, '2023-12-17 09:00:00', '2023-12-17 09:15:00'),
(7, 'New Job Assigned', 'You have been assigned to job JOB008: Truck Bed Fabrication', 'info', 'job', 8, 1, '2023-12-19 09:00:00', '2023-12-19 09:30:00'),
(6, 'New Job Assigned', 'You have been assigned to job JOB006: Pressure Vessel Welding (URGENT)', 'warning', 'job', 6, 0, '2024-01-12 10:00:00', NULL),
(2, 'Job Status Update', 'Job JOB002 status changed to In Progress', 'info', 'job', 2, 0, '2024-01-05 09:00:00', NULL),
(3, 'Machine Maintenance', 'Machine MCH004 is scheduled for maintenance', 'warning', 'machine', 4, 0, '2023-11-15 08:00:00', NULL);

-- Insert Maintenance Logs
INSERT INTO maintenance_logs (machine_id, maintenance_type, description, cost, performed_by, maintenance_date, next_due_date, status, created_by, created_at) VALUES
(4, 'Preventive', 'Regular preventive maintenance - replace consumables, check connections', 150.00, 'Tech Services Inc.', '2023-08-20', '2023-11-20', 'completed', 1, '2023-08-20 10:00:00'),
(1, 'Preventive', 'Clean and calibrate wire feed system', 75.00, 'In-house Technician', '2023-11-01', '2024-02-01', 'completed', 1, '2023-11-01 14:00:00'),
(2, 'Preventive', 'Coolant system flush and torch inspection', 120.00, 'Miller Service Center', '2023-10-15', '2024-01-15', 'completed', 1, '2023-10-15 09:00:00'),
(3, 'Preventive', 'Software update and parameter check', 0.00, 'In-house Technician', '2023-12-01', '2024-03-01', 'completed', 1, '2023-12-01 11:00:00'),
(5, 'Preventive', 'Drive roll inspection and liner replacement', 85.00, 'In-house Technician', '2023-11-10', '2024-02-10', 'completed', 1, '2023-11-10 15:00:00'),
(4, 'Repair', 'Replace faulty power module and circuit board', 450.00, 'Lincoln Electric Service', '2023-11-20', '2024-02-20', 'in_progress', 1, '2023-11-20 08:00:00');

-- ============================================
-- VIEWS for common queries
-- ============================================

-- View: Worker Performance Summary
CREATE VIEW view_worker_performance AS
SELECT 
    w.id AS worker_id,
    u.full_name AS worker_name,
    w.employee_id,
    w.specialization,
    w.performance_score,
    w.total_jobs_completed,
    COUNT(j.id) AS active_jobs,
    AVG(ps.overall_score) AS avg_performance_score
FROM workers w
JOIN users u ON w.user_id = u.id
LEFT JOIN jobs j ON w.id = j.worker_id AND j.status IN ('assigned', 'in_progress')
LEFT JOIN performance_scores ps ON w.id = ps.worker_id
WHERE u.status = 'active'
GROUP BY w.id, u.full_name, w.employee_id, w.specialization, w.performance_score, w.total_jobs_completed;

-- View: Machine Utilization
CREATE VIEW view_machine_utilization AS
SELECT 
    m.id AS machine_id,
    m.machine_code,
    m.machine_name,
    m.machine_type,
    m.status,
    COUNT(j.id) AS total_jobs,
    SUM(CASE WHEN j.status = 'completed' THEN 1 ELSE 0 END) AS completed_jobs,
    SUM(CASE WHEN j.status = 'in_progress' THEN 1 ELSE 0 END) AS active_jobs,
    SUM(j.actual_hours) AS total_hours_used,
    m.last_maintenance_date,
    m.next_maintenance_date
FROM machines m
LEFT JOIN jobs j ON m.id = j.machine_id
GROUP BY m.id, m.machine_code, m.machine_name, m.machine_type, m.status, m.last_maintenance_date, m.next_maintenance_date;

-- View: Job Summary
CREATE VIEW view_job_summary AS
SELECT 
    j.id AS job_id,
    j.job_code,
    j.job_title,
    j.priority,
    j.status,
    j.deadline,
    wu.full_name AS worker_name,
    m.machine_name,
    su.full_name AS assigned_by_name,
    j.estimated_hours,
    j.actual_hours,
    j.quality_rating,
    DATEDIFF(j.deadline, CURDATE()) AS days_until_deadline
FROM jobs j
LEFT JOIN workers w ON j.worker_id = w.id
LEFT JOIN users wu ON w.user_id = wu.id
LEFT JOIN machines m ON j.machine_id = m.id
LEFT JOIN users su ON j.assigned_by = su.id;

-- ============================================
-- STORED PROCEDURES
-- ============================================

DELIMITER //

-- Procedure: Calculate Worker Performance Score
CREATE PROCEDURE sp_calculate_worker_performance(IN p_worker_id INT)
BEGIN
    DECLARE v_total_jobs INT;
    DECLARE v_avg_efficiency DECIMAL(5,2);
    DECLARE v_avg_quality DECIMAL(5,2);
    DECLARE v_new_score DECIMAL(5,2);
    
    SELECT 
        COUNT(*),
        AVG(efficiency_score),
        AVG(quality_score)
    INTO 
        v_total_jobs,
        v_avg_efficiency,
        v_avg_quality
    FROM performance_scores
    WHERE worker_id = p_worker_id;
    
    SET v_new_score = ((v_avg_efficiency * 0.4) + (v_avg_quality * 0.6));
    
    UPDATE workers 
    SET performance_score = v_new_score,
        total_jobs_completed = v_total_jobs
    WHERE id = p_worker_id;
END //

-- Procedure: Update Job Status
CREATE PROCEDURE sp_update_job_status(
    IN p_job_id INT,
    IN p_new_status VARCHAR(50),
    IN p_changed_by INT,
    IN p_notes TEXT
)
BEGIN
    DECLARE v_old_status VARCHAR(50);
    
    SELECT status INTO v_old_status FROM jobs WHERE id = p_job_id;
    
    UPDATE jobs 
    SET status = p_new_status,
        updated_at = NOW()
    WHERE id = p_job_id;
    
    INSERT INTO job_status_history (job_id, old_status, new_status, changed_by, notes, created_at)
    VALUES (p_job_id, v_old_status, p_new_status, p_changed_by, p_notes, NOW());
    
    IF p_new_status = 'in_progress' AND v_old_status != 'in_progress' THEN
        UPDATE jobs SET started_at = NOW() WHERE id = p_job_id;
    END IF;
    
    IF p_new_status = 'completed' AND v_old_status != 'completed' THEN
        UPDATE jobs SET completed_at = NOW() WHERE id = p_job_id;
    END IF;
END //

-- Procedure: Create Notification
CREATE PROCEDURE sp_create_notification(
    IN p_user_id INT,
    IN p_title VARCHAR(200),
    IN p_message TEXT,
    IN p_type VARCHAR(20),
    IN p_related_type VARCHAR(50),
    IN p_related_id INT
)
BEGIN
    INSERT INTO notifications (user_id, title, message, type, related_type, related_id, is_read, created_at)
    VALUES (p_user_id, p_title, p_message, p_type, p_related_type, p_related_id, 0, NOW());
END //

DELIMITER ;

-- ============================================
-- TRIGGERS
-- ============================================

DELIMITER //

-- Trigger: After Job Assignment - Create Notification
CREATE TRIGGER trg_after_job_assignment
AFTER UPDATE ON jobs
FOR EACH ROW
BEGIN
    IF OLD.worker_id IS NULL AND NEW.worker_id IS NOT NULL THEN
        INSERT INTO notifications (user_id, title, message, type, related_type, related_id)
        SELECT 
            w.user_id,
            'New Job Assigned',
            CONCAT('You have been assigned to job ', NEW.job_code, ': ', NEW.job_title),
            CASE WHEN NEW.priority = 'urgent' THEN 'warning' ELSE 'info' END,
            'job',
            NEW.id
        FROM workers w
        WHERE w.id = NEW.worker_id;
    END IF;
END //

DELIMITER ;

-- ============================================
-- END OF SCHEMA
-- ============================================
