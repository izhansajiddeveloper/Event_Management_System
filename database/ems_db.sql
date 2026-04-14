-- =====================================
-- 1. CREATE DATABASE
-- =====================================
CREATE DATABASE IF NOT EXISTS ems_db;
USE ems_db;

-- =====================================
-- 2. ROLES TABLE
-- =====================================
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================
-- 3. USERS TABLE
-- =====================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE,
    password VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE SET NULL
);

-- =====================================
-- 4. EVENTS TABLE
-- =====================================
CREATE TABLE events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    title VARCHAR(255),
    description TEXT,
    event_date DATETIME,
    location VARCHAR(255),
    status ENUM('pending','approved') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================
-- 5. TICKETS TABLE
-- =====================================
CREATE TABLE tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT,
    name VARCHAR(100),
    price DECIMAL(10,2),
    quantity INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
);

-- =====================================
-- 6. BOOKINGS TABLE
-- =====================================
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    event_id INT,
    total_amount DECIMAL(10,2),
    status ENUM('confirmed','cancelled') DEFAULT 'confirmed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (event_id) REFERENCES events(id)
);

-- =====================================
-- 7. BOOKING DETAILS TABLE
-- =====================================
CREATE TABLE booking_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT,
    ticket_id INT,
    quantity INT,
    price DECIMAL(10,2),

    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE
);

-- =====================================
-- 8. INSERT DEFAULT ROLES
-- =====================================
INSERT INTO roles (name) VALUES 
('admin'),
('organizer');

-- =====================================
-- 9. INSERT DEFAULT USERS (PLAIN PASSWORD)
-- =====================================
INSERT INTO users (role_id, name, email, password) VALUES
(1, 'Admin User', 'admin@gmail.com', '123456'),
(2, 'Organizer User', 'organizer@gmail.com', '123456');