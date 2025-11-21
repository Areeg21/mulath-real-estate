
-- Create database (uncomment if needed)
-- CREATE DATABASE aqari CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE aqari;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('seeker','owner','advisor') NOT NULL DEFAULT 'seeker',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS properties (
  id INT AUTO_INCREMENT PRIMARY KEY,
  owner_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT,
  price DECIMAL(12,2) NOT NULL,
  city VARCHAR(80),
  rooms INT DEFAULT 1,
  area INT DEFAULT 0, -- square meters
  tour_url VARCHAR(255), -- embed/YouTube/iframe src
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS property_photos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  property_id INT NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS seeker_preferences (
  id INT AUTO_INCREMENT PRIMARY KEY,
  seeker_id INT NOT NULL,
  city VARCHAR(80),
  min_price DECIMAL(12,2),
  max_price DECIMAL(12,2),
  min_rooms INT,
  min_area INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (seeker_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS advisor_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  seeker_id INT NOT NULL,
  advisor_id INT NOT NULL,
  subject VARCHAR(200),
  message TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (seeker_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (advisor_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed one advisor and one owner (password: 12345678)
INSERT IGNORE INTO users (id, name, email, password_hash, role) VALUES
  (1, 'Default Owner', 'owner@aqari.local', '$2y$10$wqJgqv3T2lDqUO0J4m7y7u3m7vD0b9v8jBq8dQyJcYxF3i5wq7v2W', 'owner'),
  (2, 'Default Advisor', 'advisor@aqari.local', '$2y$10$wqJgqv3T2lDqUO0J4m7y7u3m7vD0b9v8jBq8dQyJcYxF3i5wq7v2W', 'advisor');
-- The above hash is bcrypt for 12345678 (example only).
