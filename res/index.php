<?php
//front controller
require_once __DIR__ . '/../dao/Producto_DAO.php';

try {
    $pdo = new PDO('mysql:host=localhost;dbname=res;charset=utf8mb4', 'root', '12345678');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'DB connection failed', 'details' => $e->getMessage()]);
    exit;
}

$dao = new Producto_DAO($pdo);

// CORS y content-type
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Responder preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Normalizar ruta, soporta estar en subdirectorio
$method = $_SERVER['REQUEST_METHOD'];
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($scriptDir !== '' && strpos($path, $scriptDir) === 0) {
    $path = substr($path, strlen($scriptDir));
}

$path = trim($path, '/');
$partes = array_values(array_filter(explode('/', $path)));
$recurso = $partes[0] ?? '';
$id = isset($partes[1]) && is_numeric($partes[1]) ? (int)$partes[1] : null;

try {
    if ($recurso !== 'productos') {
        http_response_code(404);
        echo json_encode(['error' => 'Recurso no encontrado']);
        exit;
    }

    switch ($method) {
        case 'GET':
            if ($id === null) {
                $productos = $dao->todos();
                echo json_encode($productos);
            } else {
                $producto = $dao->porId($id);
                if ($producto) {
                    echo json_encode($producto);
                } else {
                    http_response_code(404);
                    echo json_encode(['error' => 'Producto no encontrado']);
                }
            }
            break;

        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                http_response_code(400);
                echo json_encode(['error' => 'JSON inválido']);
                break;
            }
            if (empty($input['nombre']) || !isset($input['precio'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Faltan campos (nombre, precio)']);
                break;
            }
            $newId = $dao->insertar($input);
            http_response_code(201);
            // Location relativo
            $location = ($scriptDir === '' ? '' : $scriptDir) . '/productos/' . $newId;
            header('Location: ' . $location);
            echo json_encode(['id' => $newId]);
            break;

        case 'PUT':
            if ($id === null) {
                http_response_code(400);
                echo json_encode(['error' => 'ID requerido en la URL']);
                break;
            }
            $input = json_decode(file_get_contents('php://input'), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                http_response_code(400);
                echo json_encode(['error' => 'JSON inválido']);
                break;
            }
            if (!isset($input['nombre']) || !isset($input['precio'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Faltan campos (nombre, precio)']);
                break;
            }
            $updated = $dao->actualizar($id, (string)$input['nombre'], (float)$input['precio']);
            if ($updated) {
                echo json_encode(['ok' => true]);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Producto no encontrado o no modificado']);
            }
            break;

        case 'DELETE':
            if ($id === null) {
                http_response_code(400);
                echo json_encode(['error' => 'ID requerido en la URL']);
                break;
            }
            $deleted = $dao->eliminar($id);
            if ($deleted) {
                http_response_code(204);
                // no body for 204
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Producto no encontrado']);
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(['error' => 'Método no permitido']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error', 'details' => $e->getMessage()]);
}

