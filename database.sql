-- Follows the InnovTech ERD. Import as a fresh database named studentclear_erd.
CREATE DATABASE studentclear_erd CHARACTER SET utf8mb4;
USE studentclear_erd;
CREATE TABLE offices (office_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, office_name VARCHAR(100) NOT NULL UNIQUE, description TEXT, is_archived BOOLEAN NOT NULL DEFAULT 0);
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

-- Sample data only: fictional people, demo password Demo12345
INSERT INTO users (user_id,office_id,username,password_hash,full_name,role) VALUES
 (2,1,'library','$2y$10$gaPSTi4ezHqayF418VrEde2wZ.aSWlZ2GgzaZG/VsvXUTJgLryIC6','Sample Library Staff','staff'),
 (3,2,'registrar','$2y$10$gaPSTi4ezHqayF418VrEde2wZ.aSWlZ2GgzaZG/VsvXUTJgLryIC6','Sample Registrar Staff','staff'),
 (4,3,'cashier','$2y$10$gaPSTi4ezHqayF418VrEde2wZ.aSWlZ2GgzaZG/VsvXUTJgLryIC6','Sample Cashier Staff','staff'),
 (5,4,'department','$2y$10$gaPSTi4ezHqayF418VrEde2wZ.aSWlZ2GgzaZG/VsvXUTJgLryIC6','Sample Department Staff','staff'),
 (6,NULL,'2023-0001','$2y$10$gaPSTi4ezHqayF418VrEde2wZ.aSWlZ2GgzaZG/VsvXUTJgLryIC6',NULL,'student'),
 (7,NULL,'2023-0002','$2y$10$gaPSTi4ezHqayF418VrEde2wZ.aSWlZ2GgzaZG/VsvXUTJgLryIC6',NULL,'student'),
 (8,NULL,'2023-0003','$2y$10$gaPSTi4ezHqayF418VrEde2wZ.aSWlZ2GgzaZG/VsvXUTJgLryIC6',NULL,'student');
INSERT INTO students (student_id,user_id,student_number,full_name,course,section) VALUES
 (1,6,'2023-0001','Sample Student One','BSIT','3C'), (2,7,'2023-0002','Sample Student Two','BSIT','3C'), (3,8,'2023-0003','Sample Student Three','BSIT','3C');
INSERT INTO clearances (clearance_id,student_id,school_year,semester,issued_on) VALUES
 (1,1,'2025-2026','2nd Semester','2026-03-01'), (2,1,'2026-2027','1st Semester','2026-12-01'), (3,2,'2026-2027','1st Semester','2026-12-01'), (4,3,'2026-2027','1st Semester','2026-12-01');
INSERT INTO clearance_items (clearance_id,requirement_id,status,remarks) SELECT c.clearance_id, r.requirement_id,
 IF(c.clearance_id IN (1,4),'approved','pending'), IF(c.clearance_id IN (1,4),'','Not yet submitted') FROM clearances c CROSS JOIN requirements r;
UPDATE clearance_items SET status='approved', remarks='' WHERE clearance_id=2 AND requirement_id IN (1,2);
UPDATE clearance_items SET status='rejected', remarks='Unsettled balance' WHERE clearance_id=3 AND requirement_id=3;
INSERT INTO activity_logs (user_id,student_id,action,details,logged_at) VALUES
 (1,1,'created','Issued clearance: 2026-2027, 1st Semester','2026-12-01 09:00:00'),
 (2,1,'updated','Sample Student One (2023-0001), Return borrowed books: pending to approved','2026-12-02 10:15:00'),
 (4,2,'updated','Sample Student Two (2023-0002), Settle account: pending to rejected','2026-12-03 14:30:00');
