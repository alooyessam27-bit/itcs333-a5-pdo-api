<?php
declare(strict_types=1);

/**
 * ITCS333 A5 starter — implement the products CRUD API per README contract.
 * Use db() from src/db.php and PREPARED STATEMENTS for all queries.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

// TODO: implement GET (list + ?id=), POST, PUT ?id=, DELETE ?id=
// Return the correct HTTP status codes and JSON per the contract.

function respond($status, $body)
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}

function findProduct($pdo, $id)
{
    $stmt = $pdo->prepare(
        "SELECT id, name, price, stock FROM products WHERE id = ?"
    );

    $stmt->execute([$id]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

$id = null;

if (isset($_GET['id'])) {
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);

    if ($id === false || $id <= 0) {
        respond(404, ['error' => 'not found']);
    }
}


// GET
if ($method === 'GET') {

    if ($id !== null) {

        $product = findProduct($pdo, $id);

        if (!$product) {
            respond(404, ['error' => 'not found']);
        }

        respond(200, $product);
    }

    $stmt = $pdo->prepare(
        "SELECT id, name, price, stock FROM products ORDER BY id"
    );

    $stmt->execute();

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    respond(200, $products);
}


if ($method === 'POST' || $method === 'PUT') {

    if ($method === 'PUT') {
        if ($id === null || !findProduct($pdo, $id)) {
            respond(404, ['error' => 'not found']);
        }
    }

    $data = json_decode(file_get_contents('php://input'), true);

    if (!is_array($data)) {
        $data = [];
    }

    $name = $data['name'] ?? '';
    $price = $data['price'] ?? null;
    $stock = $data['stock'] ?? 0;

    $errors = [];

    if (!is_string($name)) {
        $errors['name'] = 'Invalid name';
    } else {
        $name = trim($name);

        if (strlen($name) < 1 || strlen($name) > 100) {
            $errors['name'] = 'Invalid name';
        }
    }

    if (!is_numeric($price) || $price < 0) {
        $errors['price'] = 'Invalid price';
    }

    if (!is_int($stock) || $stock < 0) {
        $errors['stock'] = 'Invalid stock';
    }

    if (!empty($errors)) {
        respond(422, [
            'error' => 'validation',
            'fields' => $errors
        ]);
    }
}

if ($method === 'POST') {

    $stmt = $pdo->prepare(
        "INSERT INTO products (name, price, stock)
         VALUES (?, ?, ?)"
    );

    $stmt->execute([$name, $price, $stock]);

    $newId = $pdo->lastInsertId();

    $product = findProduct($pdo, $newId);

    respond(201, $product);
}

if ($method === 'PUT') {

    $stmt = $pdo->prepare(
        "UPDATE products
         SET name = ?, price = ?, stock = ?
         WHERE id = ?"
    );

    $stmt->execute([$name, $price, $stock, $id]);

    $product = findProduct($pdo, $id);

    respond(200, $product);
}

if ($method === 'DELETE') {

    if ($id === null || !findProduct($pdo, $id)) {
        respond(404, ['error' => 'not found']);
    }

    $stmt = $pdo->prepare(
        "DELETE FROM products WHERE id = ?"
    );

    $stmt->execute([$id]);

    respond(200, ['deleted' => true]);
}

respond(405, ['error' => 'method not allowed']);
