-- CampusGig database 
CREATE DATABASE IF NOT EXISTS campusgig CHARACTER SET utf8mb4;
USE campusgig;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  skills VARCHAR(255) DEFAULT '',          -- comma separated, used for skill match
  role ENUM('Student','Admin') DEFAULT 'Student'
);

CREATE TABLE tasks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  title VARCHAR(100) NOT NULL,
  description TEXT NOT NULL,
  category VARCHAR(50) NOT NULL,
  mode ENUM('Cash','SkillBarter') NOT NULL,
  amount DECIMAL(10,2) DEFAULT NULL,
  skill_wanted VARCHAR(60) DEFAULT NULL,
  deadline DATE NOT NULL,
  location VARCHAR(100) NOT NULL,
  status ENUM('Open','Assigned','Submitted','Completed','Cancelled') DEFAULT 'Open',
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE checklist_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  task_id INT NOT NULL,
  description VARCHAR(80) NOT NULL,
  FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE
);

CREATE TABLE applications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  task_id INT NOT NULL,
  user_id INT NOT NULL,
  note VARCHAR(255) DEFAULT '',
  status ENUM('Applied','Assigned','Submitted','Completed','Rejected','Cancelled') DEFAULT 'Applied',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  submission_note VARCHAR(500) DEFAULT NULL,   -- what the applicant says they finished
  submitted_at TIMESTAMP NULL DEFAULT NULL,
  reject_reason VARCHAR(255) DEFAULT NULL,     -- why the poster sent the work back
  UNIQUE (task_id, user_id),                -- one application per person per task
  FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE ratings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  application_id INT NOT NULL,
  rater_id INT NOT NULL,                    -- who gave the rating
  rated_id INT NOT NULL,                    -- who got it
  score TINYINT NOT NULL,                   -- 1 to 5
  comment VARCHAR(255) DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (application_id, rater_id),        -- one rating per person for each completed task
  FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
  FOREIGN KEY (rater_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (rated_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE          -- the admin adds, renames and deletes these
);

INSERT INTO categories (name) VALUES ('Tutoring'), ('Design'), ('Errands'), ('Event help'), ('Proof-reading');

CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,                      -- who gets the message
  message VARCHAR(255) NOT NULL,
  link VARCHAR(100) NULL,                    -- page to open when the message is clicked
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE disputes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  application_id INT NOT NULL,
  raised_by INT NOT NULL,                    -- the poster or the applicant
  reason VARCHAR(255) NOT NULL,
  status ENUM('Open','Resolved') NOT NULL DEFAULT 'Open',
  decision ENUM('Completed','Cancelled','NoChange') NULL,   -- what the admin decided
  admin_note VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  resolved_at TIMESTAMP NULL,
  FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
  FOREIGN KEY (raised_by) REFERENCES users(id) ON DELETE CASCADE
);
