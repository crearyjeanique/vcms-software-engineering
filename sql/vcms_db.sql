CREATE DATABASE IF NOT EXISTS vcms_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE vcms_db;

CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM ('Club Member', 'Staff Personal', 'Staff On-Duty', 'System Administrator') NOT NULL DEFAULT 'Club Member',
    member_type VARCHAR(20) DEFAULT 'Standard',
    employee_key VARCHAR(50) NULL,
    date_of_birth DATE NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS videos (
    video_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(50) NOT NULL,
    certificate ENUM ('G', 'PG', 'PG13', 'GA') NOT NULL DEFAULT 'G',
    min_age INT NOT NULL DEFAULT 0,
    price_band VARCHAR(20) NOT NULL DEFAULT 'Standard',
    daily_rate DECIMAL (5,2) NOT NULL DEFAULT 1.50
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS video_copies (
    copy_id INT AUTO_INCREMENT PRIMARY KEY,
    video_id INT NOT NULL,
    retired_at DATETIME NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    `condition` ENUM ('EXCELLENT', 'GOOD', 'DAMAGED', 'GA') NOT NULL DEFAULT 'EXCELLENT',
    FOREIGN KEY (video_id) REFERENCES videos(video_id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rentals (
    rental_id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    copy_id INT NOT NULL,
    staff_id INT NOT NULL,
    checkout_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE NULL,
    status ENUM ('RENTED', 'RETURNED', 'OVERDUE') NOT NULL DEFAULT 'RENTED',
    FOREIGN KEY (member_id) REFERENCES users(user_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (copy_id) REFERENCES video_copies(copy_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (staff_id) REFERENCES users(user_id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS fees (
    fee_id INT AUTO_INCREMENT PRIMARY KEY,
    rental_id INT NOT NULL,
    amount DECIMAL (5,2) NOT NULL DEFAULT 0.00,
    type ENUM ('LATE_FEE', 'DAMAGE_PENALTY') NOT NULL,
    date DATE NOT NULL,
    FOREIGN KEY (rental_id) REFERENCES rentals(rental_id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS rental_approvals (rental_id INT PRIMARY KEY, authorizer_id INT NOT NULL, FOREIGN KEY(rental_id) REFERENCES rentals(rental_id), FOREIGN KEY(authorizer_id) REFERENCES users(user_id)) ENGINE=InnoDB;
