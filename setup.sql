CREATE DATABASE IF NOT EXISTS rfid_access;
USE rfid_access;

CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(100),
    rfid_uid    VARCHAR(50) NOT NULL UNIQUE,
    role        ENUM('admin','user') DEFAULT 'user',
    photo       VARCHAR(255) DEFAULT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS rfid_scans (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    uid         VARCHAR(50) NOT NULL,
    user_id     INT DEFAULT NULL,
    status      ENUM('granted','denied') NOT NULL,
    ip_address  VARCHAR(45),
    scanned_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS sessions (
    token       VARCHAR(64) PRIMARY KEY,
    user_id     INT NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at  TIMESTAMP NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Sample users (replace rfid_uid with your actual card UIDs)
-- Insert your admin user after setup (replace with your actual card UID)
-- INSERT INTO users (name, email, rfid_uid, role) VALUES
-- ('Admin User', 'admin@example.com', 'XX XX XX XX', 'admin');
