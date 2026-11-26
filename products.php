<?php
require_once 'config.php';

$method = request_method();
$input  = read_input();
$id     = isset($_GET['id']) ? (int)$_GET['id'] : (int)($input['id'] ?? 0);

const SELECT_SQL = 'SELECT p.*, s.name AS supplier_name
                    FROM products p LEFT JOIN suppliers s ON s.id = p.supplier_id';

function validate_numbers(array $d): void {
    if (isset($d['price']) && (!is_numeric($d['price']) || $d['price'] < 0))
        respond(422, ['success' => false, 'message' => 'price must be a number >= 0']);
    if (isset($d['quantity']) && (filter_var($d['quantity'], FILTER_VALIDATE_INT) === false || $d['quantity'] < 0))
        respond(422, ['success' => false, 'message' => 'quantity must be an integer >= 0']);
}

function supplier_exists(PDO $pdo, $sid): bool {
    $st = $pdo->prepare('SELECT 1 FROM suppliers WHERE id = ?');
    $st->execute([$sid]);
    return (bool)$st->fetchColumn();
}

try {
    switch ($method) {


        case 'GET':
            if ($id) {
                $st = $pdo->prepare(SELECT_SQL . ' WHERE p.id = ?');
                $st->execute([$id]);
                $row = $st->fetch();
                if (!$row) respond(404, ['success' => false, 'message' => 'Product not found']);
                respond(200, ['success' => true, 'data' => $row]);
            }
            $rows = $pdo->query(SELECT_SQL . ' ORDER BY p.id')->fetchAll();
            respond(200, ['success' => true, 'count' => count($rows), 'data' => $rows]);

       
        case 'POST':
            $name = trim($input['name'] ?? '');
            if ($name === '') respond(422, ['success' => false, 'message' => 'name is required']);
            validate_numbers($input);
            $sid = $input['supplier_id'] ?? null;
            if ($sid !== null && $sid !== '' && !supplier_exists($pdo, $sid))
                respond(422, ['success' => false, 'message' => 'supplier_id does not exist']);
            $sid = ($sid === '' ? null : $sid);

            $image = save_image();
            $st = $pdo->prepare('INSERT INTO products (name, description, price, quantity, supplier_id, image)
                                 VALUES (?,?,?,?,?,?)');
            $st->execute([$name, $input['description'] ?? null, $input['price'] ?? 0,
                          $input['quantity'] ?? 0, $sid, $image]);
            $newId = (int)$pdo->lastInsertId();
            $row = $pdo->query(SELECT_SQL . " WHERE p.id = $newId")->fetch();
            respond(201, ['success' => true, 'message' => 'Product created', 'data' => $row]);

        
        case 'PUT':
            if (!$id) respond(400, ['success' => false, 'message' => 'id is required']);
            $st = $pdo->prepare('SELECT * FROM products WHERE id = ?');
            $st->execute([$id]);
            $old = $st->fetch();
            if (!$old) respond(404, ['success' => false, 'message' => 'Product not found']);

            validate_numbers($input);
            $name = array_key_exists('name', $input) ? trim($input['name']) : $old['name'];
            if ($name === '') respond(422, ['success' => false, 'message' => 'name cannot be empty']);
            $sid = array_key_exists('supplier_id', $input) ? ($input['supplier_id'] === '' ? null : $input['supplier_id']) : $old['supplier_id'];
            if ($sid !== null && !supplier_exists($pdo, $sid))
                respond(422, ['success' => false, 'message' => 'supplier_id does not exist']);

            $image = $old['image'];
            $newImage = save_image();
            if ($newImage) { delete_image_file($old['image']); $image = $newImage; }

            $st = $pdo->prepare('UPDATE products SET name=?, description=?, price=?, quantity=?, supplier_id=?, image=? WHERE id=?');
            $st->execute([$name, $input['description'] ?? $old['description'], $input['price'] ?? $old['price'],
                          $input['quantity'] ?? $old['quantity'], $sid, $image, $id]);
            $row = $pdo->query(SELECT_SQL . " WHERE p.id = $id")->fetch();
            respond(200, ['success' => true, 'message' => 'Product updated', 'data' => $row]);


        case 'DELETE':
            if (!$id) respond(400, ['success' => false, 'message' => 'id is required']);
            $st = $pdo->prepare('SELECT image FROM products WHERE id = ?');
            $st->execute([$id]);
            $old = $st->fetch();
            if (!$old) respond(404, ['success' => false, 'message' => 'Product not found']);
            $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
            delete_image_file($old['image']);
            respond(200, ['success' => true, 'message' => 'Product deleted']);

        default:
            respond(405, ['success' => false, 'message' => 'Method not allowed']);
    }
} catch (PDOException $e) {
    respond(500, ['success' => false, 'message' => 'Server error']);
}
