<?php
//controlador frontal de la api
require_once __DIR__ . '/../rest_simple/db.php';
//entrada
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true)??[];
$endpoint = $_GET['endpoint'] ?? '';
//nombre del recurso
$id = $_GET['id'] ?? null;
//id opcional 
//solo atendemos los productos
if ($endpoint !== 'productos') {
    http_response_code(404);
    echo json_encode(['error' => 'Recurso no encontrado']);
    exit;
}
//funciones CRUD
function listar ($pdo) {
    $stmt = $pdo->query("SELECT * FROM productos");
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($productos);
}
function ver ($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE id = ?");
    $stmt->execute([$id]);
    $producto = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($producto) {
        echo json_encode($producto);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Producto no encontrado']);
    }
}
function crear ($pdo, $input) {
    if (empty($input['nombre']) || !isset($input['precio'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Faltan campos (nombre, precio)']);
        return;
    }
    $stmt = $pdo->prepare("INSERT INTO productos (nombre, precio) VALUES (?, ?)");
    $stmt->execute([$input['nombre'], $input['precio']]);
    $newId = (int)$pdo->lastInsertId();
    http_response_code(201);
    $location = ($_SERVER['SCRIPT_NAME'] === '/' ? '' : rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\')) . '/productos/' . $newId;
    header('Location: ' . $location);
    echo json_encode(['id' => $newId]);
}
switch
($method) {
    case 'GET':
        if ($id === null) {
            listar($pdo);
        } else {
            ver($pdo, (int)$id);
        }
        break;
    case 'POST':
        crear($pdo, $input);
        break;
    case 'PUT':
        if ($id === null) {
            http_response_code(400);
            echo json_encode(['error' => 'ID requerido en la URL']);
            break;
        }
        $stmt = $pdo->prepare("UPDATE productos SET nombre = ?, precio = ? WHERE id = ?");
        if (empty($input['nombre']) || !isset($input['precio'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Faltan campos (nombre, precio)']);
            break;
        }
        $stmt->execute([$input['nombre'], $input['precio'], (int)$id]);
        echo json_encode(['mensaje' => 'Producto actualizado']);
        break;
    case 'DELETE':
        if ($id === null) {
            http_response_code(400);
            echo json_encode(['error' => 'ID requerido en la URL']);
            break;
        }
}