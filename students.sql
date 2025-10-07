-- SQL dump for Practical 11 - students table
CREATE DATABASE IF NOT EXISTS practical11;
USE practical11;

DROP TABLE IF EXISTS students;
CREATE TABLE students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  roll VARCHAR(50) NOT NULL UNIQUE,
  name VARCHAR(255) NOT NULL,
  email VARCHAR(255) DEFAULT NULL,
  department VARCHAR(100) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample data
INSERT INTO students (roll, name, email, department) VALUES
('R001','Alice Smith','alice@example.com','Computer Science'),
('R002','Bob Jones','bob@example.com','Mathematics'),
('R003','Carol Lee','carol@example.com','Physics');
