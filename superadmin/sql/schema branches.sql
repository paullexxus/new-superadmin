-- Table for managing branches
CREATE TABLE IF NOT EXISTS branches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    location VARCHAR(255) NOT NULL,
    status ENUM('Active', 'Inactive', 'Pending') DEFAULT 'Pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Table for tracking staff assignments to branches
CREATE TABLE IF NOT EXISTS branch_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    branch_id INT NOT NULL,
    user_id INT NOT NULL,
    role VARCHAR(50) NOT NULL,
    status ENUM('Active', 'Inactive') DEFAULT 'Active',
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (branch_id) REFERENCES branches(id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    UNIQUE KEY unique_assignment (branch_id, user_id)
);

-- Table for logging branch activities
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    branch_id INT NOT NULL,
    user_id INT,
    activity_type VARCHAR(50) NOT NULL,
    description TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (branch_id) REFERENCES branches(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Table for managing real-time branch events
CREATE TABLE IF NOT EXISTS branch_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    branch_id INT NOT NULL,
    event_type ENUM('new_branch', 'status_change', 'staff_change', 'property_change') NOT NULL,
    status VARCHAR(50),
    staff_count INT,
    property_count INT,
    processed BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_at TIMESTAMP NULL,
    FOREIGN KEY (branch_id) REFERENCES branches(id)
);

-- Trigger to create events on branch changes
DELIMITER //
CREATE TRIGGER branch_status_change AFTER UPDATE ON branches
FOR EACH ROW
BEGIN
    IF NEW.status != OLD.status THEN
        INSERT INTO branch_events (branch_id, event_type, status)
        VALUES (NEW.id, 'status_change', NEW.status);
    END IF;
END//
DELIMITER ;

-- Trigger to create events on staff assignment changes
DELIMITER //
CREATE TRIGGER branch_staff_change AFTER INSERT ON branch_assignments
FOR EACH ROW
BEGIN
    INSERT INTO branch_events (branch_id, event_type, staff_count)
    SELECT NEW.branch_id, 'staff_change', COUNT(*) 
    FROM branch_assignments 
    WHERE branch_id = NEW.branch_id AND status = 'Active';
END//
DELIMITER ;

-- Trigger to create events on property changes
DELIMITER //
CREATE TRIGGER branch_property_change AFTER INSERT ON properties
FOR EACH ROW
BEGIN
    IF NEW.branch_id IS NOT NULL THEN
        INSERT INTO branch_events (branch_id, event_type, property_count)
        SELECT NEW.branch_id, 'property_change', COUNT(*) 
        FROM properties 
        WHERE branch_id = NEW.branch_id;
    END IF;
END//
DELIMITER ;