<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With, X-API-KEY");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../config/database.php';
$db = Database::getPDO();
$method = $_SERVER['REQUEST_METHOD'];

// Helper to send JSON responses
function sendResponse($status, $data) {
    http_response_code($status);
    echo json_encode($data);
    exit();
}

// ----------------------------------------------------
// Method: POST (Register / Login)
// ----------------------------------------------------
if ($method === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);
    if (!$input) {
        // Fallback for form-data
        $input = $_POST;
    }

    $action = $input['action'] ?? '';

    if ($action === 'register') {
        $name = trim($input['name'] ?? '');
        $email = trim($input['email'] ?? '');
        $password = trim($input['password'] ?? '');

        if (empty($name) || empty($email) || empty($password)) {
            sendResponse(400, ["message" => "Name, email, and password are required."]);
        }

        try {
            // Check email uniqueness
            $checkStmt = $db->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
            $checkStmt->execute([$email]);
            if ($checkStmt->fetchColumn() > 0) {
                sendResponse(409, ["message" => "Email address already registered."]);
            }

            // Generate Customer User
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $apiKey = 'api_key_' . bin2hex(random_bytes(16));

            $stmt = $db->prepare("INSERT INTO users (name, email, password, role, api_key) VALUES (?, ?, ?, 'customer', ?)");
            $stmt->execute([$name, $email, $hashedPassword, $apiKey]);

            sendResponse(201, [
                "message" => "Registration successful.",
                "user" => [
                    "name" => $name,
                    "email" => $email,
                    "role" => "customer",
                    "api_key" => $apiKey
                ]
            ]);
        } catch (PDOException $e) {
            sendResponse(500, ["message" => "Database error: " . $e->getMessage()]);
        }
    } 
    
    elseif ($action === 'login') {
        $email = trim($input['email'] ?? '');
        $password = trim($input['password'] ?? '');

        if (empty($email) || empty($password)) {
            sendResponse(400, ["message" => "Email and password are required."]);
        }

        try {
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Ensure customer has API Key (generate if missing)
                $apiKey = $user['api_key'];
                if (empty($apiKey) && $user['role'] === 'customer') {
                    $apiKey = 'api_key_' . bin2hex(random_bytes(16));
                    $upd = $db->prepare("UPDATE users SET api_key = ? WHERE id = ?");
                    $upd->execute([$apiKey, $user['id']]);
                }

                sendResponse(200, [
                    "message" => "Login successful.",
                    "user" => [
                        "id" => $user['id'],
                        "name" => $user['name'],
                        "email" => $user['email'],
                        "role" => $user['role'],
                        "api_key" => $apiKey
                    ]
                ]);
            } else {
                sendResponse(401, ["message" => "Invalid email or password."]);
            }
        } catch (PDOException $e) {
            sendResponse(500, ["message" => "Database error: " . $e->getMessage()]);
        }
    } 
    
    else {
        sendResponse(400, ["message" => "Invalid auth action. Must be 'register' or 'login'."]);
    }
}

// ----------------------------------------------------
// Method: GET (Get User Profile via API Key)
// ----------------------------------------------------
elseif ($method === 'GET') {
    // Get API Key from Header or Query Param
    $apiKey = $_SERVER['HTTP_X_API_KEY'] ?? $_GET['api_key'] ?? '';

    if (empty($apiKey)) {
        sendResponse(401, ["message" => "Unauthorized. X-API-KEY header is missing."]);
    }

    try {
        $stmt = $db->prepare("SELECT id, name, email, role, api_key, created_at FROM users WHERE api_key = ? LIMIT 1");
        $stmt->execute([$apiKey]);
        $user = $stmt->fetch();

        if ($user) {
            sendResponse(200, ["user" => $user]);
        } else {
            sendResponse(403, ["message" => "Invalid API Key."]);
        }
    } catch (PDOException $e) {
        sendResponse(500, ["message" => "Database error: " . $e->getMessage()]);
    }
}

// Any other method is not allowed
else {
    sendResponse(405, ["message" => "Method not allowed."]);
}
?>
