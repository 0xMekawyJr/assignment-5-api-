<?php
require_once 'config.php';

$method = request_method();
$input  = read_input();
$id     = isset($_GET['id']) ? (int)$_GET['id'] : (int)($input['id'] ?? 0);

try {
    switch ($method) {


        case 'GET':
            if ($id) {
                $st = $pdo->prepare('SELECT * FROM suppliers WHERE id = ?');
                $st->execute([$id]);
                $row = $st->fetch();
                if (!$row) respond(404, ['success' => false, 'message' => 'Supplier not found']);
                respond(200, ['success' => true, 'data' => $row]);
            }
            $rows = $pdo->query('SELECT * FROM suppliers ORDER BY id')->fetchAll();
            respond(200, ['success' => true, 'count' => count($rows), 'data' => $rows]);


        case 'POST':
            $name = trim($input['name'] ?? '');
            if ($name === '') respond(422, ['success' => false, 'message' => 'name is required']);
            if (!empty($input['email']) && !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
                respond(422, ['success' => false, 'message' => 'email is invalid']);
            }
            $st = $pdo->prepare('INSERT INTO suppliers (name, email, phone, address) VALUES (?,?,?,?)');
            $st->execute([$name, $input['email'] ?? null, $input['phone'] ?? null, $input['address'] ?? null]);
            $newId = (int)$pdo->lastInsertId();
            $row = $pdo->query("SELECT * FROM suppliers WHERE id = $newId")->fetch();
            respond(201, ['success' => true, 'message' => 'Supplier created', 'data' => $row]);

      
        case 'PUT':
            if (!$id) respond(400, ['success' => false, 'message' => 'id is required']);
            $st = $pdo->prepare('SELECT * FROM suppliers WHERE id = ?');
            $st->execute([$id]);
            $old = $st->fetch();
            if (!$old) respond(404, ['success' => false, 'message' => 'Supplier not found']);

            $name = array_key_exists('name', $input) ? trim($input['name']) : $old['name'];
            if ($name === '') respond(422, ['success' => false, 'message' => 'name cannot be empty']);
            $email = $input['email'] ?? $old['email'];
            if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                respond(422, ['success' => false, 'message' => 'email is invalid']);
            }
            $st = $pdo->prepare('UPDATE suppliers SET name=?, email=?, phone=?, address=? WHERE id=?');
            $st->execute([$name, $email, $input['phone'] ?? $old['phone'], $input['address'] ?? $old['address'], $id]);
            $row = $pdo->query("SELECT * FROM suppliers WHERE id = $id")->fetch();
            respond(200, ['success' => true, 'message' => 'Supplier updated', 'data' => $row]);


        case 'DELETE':
            if (!$id) respond(400, ['success' => false, 'message' => 'id is required']);
            $st = $pdo->prepare('DELETE FROM suppliers WHERE id = ?');
            $st->execute([$id]);
            if ($st->rowCount() === 0) respond(404, ['success' => false, 'message' => 'Supplier not found']);
            respond(200, ['success' => true, 'message' => 'Supplier deleted']);

        default:
            respond(405, ['success' => false, 'message' => 'Method not allowed']);
    }
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        respond(409, ['success' => false, 'message' => 'Supplier still has products; delete or reassign them first']);
    }
    respond(500, ['success' => false, 'message' => 'Server error']);
}
