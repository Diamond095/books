<?php
header('Content-Type: application/json; charset=utf-8');


header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: X-API-Key, Content-Type');


if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}


require_once 'config/Database.php';
require_once 'config/Auth.php';
require_once 'models/BookModel.php';


$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$bookModel = new BookModel($db);


$method = $_SERVER['REQUEST_METHOD'];


$request_uri = $_SERVER['REQUEST_URI'];
$script_name = $_SERVER['SCRIPT_NAME'];

if (strpos($request_uri, $script_name) === 0) {
    $request_uri = substr($request_uri, strlen($script_name));
}


$path = parse_url($request_uri, PHP_URL_PATH);
$path = trim($path, '/');

error_log("Method: $method, Path: $path, Request URI: $request_uri, Script: $script_name");


$path_parts = explode('/', $path);


if (isset($path_parts[0]) && $path_parts[0] === 'api') {
    array_shift($path_parts); 
}

$entity = $path_parts[0] ?? '';
$id = $path_parts[1] ?? null;


function sendResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function sendError($message, $statusCode = 400) {
    sendResponse([
        'status' => 'error',
        'message' => $message,
        'code' => $statusCode
    ], $statusCode);
}

function sendSuccess($data = null, $message = null, $statusCode = 200) {
    $response = ['status' => 'success'];
    if ($message) $response['message'] = $message;
    if ($data !== null) $response['data'] = $data;
    sendResponse($response, $statusCode);
}

// Main routing logic
try {
    if ($entity === 'books') {
        // Authenticate request
        $auth_data = $auth->authenticate();
        
        switch ($method) {
            case 'GET':
                if ($id) {
                    $stmt = $bookModel->getById($id);
                    if ($stmt->rowCount() > 0) {
                        $book = $stmt->fetch();
                        sendSuccess($book);
                    } else {
                        sendError('Book not found', 404);
                    }
                } else {
                    $stmt = $bookModel->getAll();
                    $books = $stmt->fetchAll();
                    sendSuccess($books);
                }
                break;

            case 'POST':
                $input = json_decode(file_get_contents('php://input'), true);
                if (!$input) sendError('Invalid JSON data', 400);
                
                $errors = $bookModel->validateBookData($input);
                if (!empty($errors)) sendError(['errors' => $errors], 400);
                
                $new_book_id = $bookModel->create($input);
                if ($new_book_id) {
                    $stmt = $bookModel->getById($new_book_id);
                    $new_book = $stmt->fetch();
                    sendSuccess($new_book, 'Book created successfully', 201);
                } else {
                    sendError('Unable to create book', 500);
                }
                break;

            case 'PUT':
                if (!$id) sendError('Book ID is required', 400);
                if (!$bookModel->exists($id)) sendError('Book not found', 404);
                
                $input = json_decode(file_get_contents('php://input'), true);
                if (!$input) sendError('Invalid JSON data', 400);
                
                $errors = $bookModel->validateBookData($input, true);
                if (!empty($errors)) sendError(['errors' => $errors], 400);
                
                if ($bookModel->update($id, $input)) {
                    $stmt = $bookModel->getById($id);
                    $updated_book = $stmt->fetch();
                    sendSuccess($updated_book, 'Book updated successfully');
                } else {
                    sendError('Unable to update book', 500);
                }
                break;

            case 'DELETE':
                if (!$id) sendError('Book ID is required', 400);
                if (!$bookModel->exists($id)) sendError('Book not found', 404);
                
                if ($bookModel->delete($id)) {
                    sendSuccess(null, 'Book deleted successfully');
                } else {
                    sendError('Unable to delete book', 500);
                }
                break;

            default:
                sendError('Method not allowed', 405);
                break;
        }
    } else {
        sendError('Endpoint not found. Available: /api/books', 404);
    }

} catch (Exception $e) {
    error_log("API Error: " . $e->getMessage());
    sendError('Internal server error', 500);
}
?>