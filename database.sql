-- Follows the InnovTech ERD. Import as a fresh database named studentclear_erd.
CREATE DATABASE studentclear_erd CHARACTER SET utf8mb4;
USE studentclear_erd;
CREATE TABLE offices (office_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, office_name VARCHAR(100) NOT NULL UNIQUE, description TEXT);
CREATE TABLE users (user_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, office_id BIGINT UNSIGNED, username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL, full_name VARCHAR(100), role ENUM('student','staff','administrator') NOT NULL,
  is_active BOOLEAN NOT NULL DEFAULT 1, FOREIGN KEY (office_id) REFERENCES offices(office_id));
CREATE TABLE students (student_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL UNIQUE,
  student_number VARCHAR(20) NOT NULL UNIQUE, full_name VARCHAR(100) NOT NULL, course VARCHAR(100) NOT NULL, section VARCHAR(50) NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(user_id));
CREATE TABLE requirements (requirement_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, office_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL, description TEXT, FOREIGN KEY (office_id) REFERENCES offices(office_id));
CREATE TABLE clearances (clearance_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, student_id BIGINT UNSIGNED NOT NULL,
  school_year VARCHAR(9) NOT NULL, semester VARCHAR(20) NOT NULL, issued_on DATE NOT NULL,
  UNIQUE (student_id, school_year, semester), FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE);
CREATE TABLE clearance_items (clearance_item_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, clearance_id BIGINT UNSIGNED NOT NULL,
  requirement_id BIGINT UNSIGNED NOT NULL, status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  remarks TEXT, updated_at DATETIME, UNIQUE (clearance_id, requirement_id),
  FOREIGN KEY (clearance_id) REFERENCES clearances(clearance_id) ON DELETE CASCADE,
  FOREIGN KEY (requirement_id) REFERENCES requirements(requirement_id));
CREATE TABLE activity_logs (activity_log_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
  student_id BIGINT UNSIGNED, clearance_item_id BIGINT UNSIGNED, action ENUM('created','updated','deleted') NOT NULL,
  details TEXT NOT NULL, logged_at DATETIME NOT NULL, FOREIGN KEY (user_id) REFERENCES users(user_id),
  FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE SET NULL,
  FOREIGN KEY (clearance_item_id) REFERENCES clearance_items(clearance_item_id) ON DELETE SET NULL);
INSERT INTO offices (office_name) VALUES ('Library'),('Registrar'),('Cashier'),('Department');
INSERT INTO requirements (office_id,title) VALUES (1,'Return borrowed books'),(2,'Submit missing records'),(3,'Settle account'),(4,'Submit course requirements');
INSERT INTO users (username,password_hash,full_name,role) VALUES ('admin','$2y$10$HEkVPW5xT0kZuNsl.uOsQe0uvlYLcud0wb./fhRahNR/ww3xRT83O','Administrator','administrator');
