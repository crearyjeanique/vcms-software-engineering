-- Run ONCE on the existing develop database; back up before schema changes.
USE vcms_db;
ALTER TABLE users ADD COLUMN employee_key VARCHAR(50) NULL;
ALTER TABLE video_copies ADD COLUMN retired_at DATETIME NULL;
ALTER TABLE rentals MODIFY return_date DATE NULL;
UPDATE rentals SET return_date=NULL WHERE status IN ('RENTED','OVERDUE');
UPDATE video_copies SET is_available=0 WHERE `condition`='DAMAGED';
-- Set the SAME employee_key on both accounts belonging to each staff employee.

CREATE TABLE IF NOT EXISTS rental_approvals (rental_id INT PRIMARY KEY, authorizer_id INT NOT NULL, FOREIGN KEY(rental_id) REFERENCES rentals(rental_id), FOREIGN KEY(authorizer_id) REFERENCES users(user_id)) ENGINE=InnoDB;
