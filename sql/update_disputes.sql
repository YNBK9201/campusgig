USE campusgig;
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
