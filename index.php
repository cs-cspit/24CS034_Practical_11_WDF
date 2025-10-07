<?php
/*
Student Management API (index.php)
- Uses PDO with prepared statements (MySQL)
- Supports: list (with optional search), add (insert), delete
- Place this file in your XAMPP htdocs folder: c:/xampp/htdocs/Practical 11/index.php

Database schema (create and import in phpMyAdmin or mysql CLI):

CREATE DATABASE IF NOT EXISTS practical11;
USE practical11;

CREATE TABLE IF NOT EXISTS students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  roll VARCHAR(50) NOT NULL UNIQUE,
  name VARCHAR(255) NOT NULL,
  email VARCHAR(255) DEFAULT NULL,
  department VARCHAR(100) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sample data
INSERT INTO students (roll, name, email, department) VALUES
('R001','Alice Smith','alice@example.com','Computer Science'),
('R002','Bob Jones','bob@example.com','Mathematics'),
('R003','Carol Lee','carol@example.com','Physics');

Notes:
- Update DB credentials below to match your XAMPP MySQL settings (default user: root, no password).
- File acts as an API. The frontend (index.html) can call it via fetch.
*/

// Configuration - adjust if your MySQL has a password or different host
$dbHost = '127.0.0.1';
$dbName = 'practical11';
$dbUser = 'root';
$dbPass = ''; // XAMPP default is empty password for root

// PDO connection
try {
    $dsn = "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'DB connection failed: ' . $e->getMessage()]);
    exit;
}

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
// If using a subfolder, adapt. We expect direct calls to index.php with ?action=...

$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : 'list';

if ($method === 'GET') {
    if ($action === 'list') {
        // Optional search by name parameter: q
        $q = isset($_GET['q']) ? trim($_GET['q']) : '';
        if ($q === '') {
            $stmt = $pdo->query('SELECT id, roll, name, email, department, created_at FROM students ORDER BY id DESC');
            $rows = $stmt->fetchAll();
        } else {
            $stmt = $pdo->prepare('SELECT id, roll, name, email, department, created_at FROM students WHERE name LIKE :q OR roll LIKE :q ORDER BY id DESC');
            $like = "%" . $q . "%";
            $stmt->execute([':q' => $like]);
            $rows = $stmt->fetchAll();
        }
        echo json_encode(['success' => true, 'data' => $rows]);
        exit;
    } elseif ($action === 'get') {
        // Get single student by id
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid id']);
            exit;
        }
        $stmt = $pdo->prepare('SELECT id, roll, name, email, department, created_at FROM students WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if ($row) {
            echo json_encode(['success' => true, 'data' => $row]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Not found']);
        }
        exit;
    }
}

if ($method === 'POST') {
    // Determine desired operation via action
    if ($action === 'add') {
        // Expect JSON payload or form-encoded
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $input = $_POST;
        }
        $roll = isset($input['roll']) ? trim($input['roll']) : '';
        $name = isset($input['name']) ? trim($input['name']) : '';
        $email = isset($input['email']) ? trim($input['email']) : null;
        $department = isset($input['department']) ? trim($input['department']) : null;

        // Basic validation
        if ($roll === '' || $name === '') {
            echo json_encode(['success' => false, 'error' => 'roll and name are required']);
            exit;
        }

        try {
            $stmt = $pdo->prepare('INSERT INTO students (roll, name, email, department) VALUES (:roll, :name, :email, :department)');
            $stmt->execute([
                ':roll' => $roll,
                ':name' => $name,
                ':email' => $email,
                ':department' => $department,
            ]);
            $id = (int)$pdo->lastInsertId();
            echo json_encode(['success' => true, 'id' => $id]);
        } catch (Exception $e) {
            // Unique constraint on roll might fail
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
    } elseif ($action === 'delete') {
        // Expect id in POST or JSON
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $input = $_POST;
        }
        $id = isset($input['id']) ? (int)$input['id'] : 0;
        if ($id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid id']);
            exit;
        }
        $stmt = $pdo->prepare('DELETE FROM students WHERE id = :id');
        $stmt->execute([':id' => $id]);
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'No row deleted']);
        }
        exit;
    }
}

// If we reach here, return method not allowed
http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
