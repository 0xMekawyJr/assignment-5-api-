<?php

const DB_HOST = 'localhost';
const DB_NAME = 'store_db';
const DB_USER = 'root';
const DB_PASS = '';

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

function respond(int $code, $data): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    respond(500, ['success' => false, 'message' => 'Database connection failed']);
}

function request_method(): string {
    $m = $_SERVER['REQUEST_METHOD'];
    if ($m === 'POST' && strtoupper($_POST['_method'] ?? '') === 'PUT') return 'PUT';
    return $m;
}


function read_input(): array {
    $type = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($type, 'application/json') !== false) {
        $data = json_decode(file_get_contents('php://input'), true);
        return is_array($data) ? $data : [];
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') return $_POST;
    if (stripos($type, 'multipart/form-data') === false) {
        parse_str(file_get_contents('php://input'), $data);
        return $data;
    }
    return [];
}

function save_image(): ?string {
    if (!isset($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES['image'];
    if ($f['error'] !== UPLOAD_ERR_OK) respond(400, ['success' => false, 'message' => 'Image upload failed']);
    if ($f['size'] > 2 * 1024 * 1024) respond(422, ['success' => false, 'message' => 'Image must be 2MB or less']);
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) || @getimagesize($f['tmp_name']) === false) {
        respond(422, ['success' => false, 'message' => 'Only jpg, png, gif or webp images are allowed']);
    }
    $dir = __DIR__ . '/uploads/';
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . $name)) {
        respond(500, ['success' => false, 'message' => 'Could not save image']);
    }
    return 'uploads/' . $name;
}

function delete_image_file(?string $path): void {
    if ($path && str_starts_with($path, 'uploads/') && is_file(__DIR__ . '/' . $path)) {
        @unlink(__DIR__ . '/' . $path);
    }
}
