<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With, X-API-KEY");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../config/database.php';
$db = Database::getPDO();
$method = $_SERVER['REQUEST_METHOD'];

function sendResponse($status, $data) {
    http_response_code($status);
    echo json_encode($data);
    exit();
}

// ----------------------------------------------------
// Authenticate User via API Key (Required for all operations)
// ----------------------------------------------------
$apiKey = $_SERVER['HTTP_X_API_KEY'] ?? $_GET['api_key'] ?? '';
if (empty($apiKey)) {
    sendResponse(401, ["message" => "Unauthorized. X-API-KEY header is missing."]);
}

try {
    $stmtUser = $db->prepare("SELECT id, role, name FROM users WHERE api_key = ? LIMIT 1");
    $stmtUser->execute([$apiKey]);
    $currentUser = $stmtUser->fetch();

    if (!$currentUser) {
        sendResponse(403, ["message" => "Forbidden. Invalid API Key."]);
    }
} catch (PDOException $e) {
    sendResponse(500, ["message" => "Auth database error: " . $e->getMessage()]);
}

$currentUserId = $currentUser['id'];

// ----------------------------------------------------
// Method: GET (Retrieve user bookings list)
// ----------------------------------------------------
if ($method === 'GET') {
    try {
        $stmt = $db->prepare("
            SELECT b.*, s.name as service_name, s.duration as service_duration, s.image_url as service_image
            FROM bookings b
            JOIN services s ON b.service_id = s.id
            WHERE b.customer_id = ?
            ORDER BY b.booking_date DESC, b.booking_time DESC
        ");
        $stmt->execute([$currentUserId]);
        $bookings = $stmt->fetchAll();
        sendResponse(200, ["bookings" => $bookings]);
    } catch (PDOException $e) {
        sendResponse(500, ["message" => "Database error: " . $e->getMessage()]);
    }
}

// ----------------------------------------------------
// Method: POST (Create a booking)
// ----------------------------------------------------
elseif ($method === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);
    if (!$input) {
        $input = $_POST;
    }

    $service_id = intval($input['service_id'] ?? 0);
    $booking_date = trim($input['booking_date'] ?? '');
    $booking_time = trim($input['booking_time'] ?? '');
    $address = trim($input['address'] ?? '');
    $notes = trim($input['notes'] ?? '');

    if ($service_id <= 0 || empty($booking_date) || empty($booking_time) || empty($address)) {
        sendResponse(400, ["message" => "Service ID, booking date, booking time, and address are required."]);
    }

    try {
        // Fetch service price
        $stmtSrv = $db->prepare("SELECT price FROM services WHERE id = ? LIMIT 1");
        $stmtSrv->execute([$service_id]);
        $price = $stmtSrv->fetchColumn();

        if (!$price) {
            sendResponse(404, ["message" => "Service package not found."]);
        }

        // Insert booking record
        $stmtInsert = $db->prepare("
            INSERT INTO bookings (customer_id, service_id, booking_date, booking_time, address, notes, status, total_price)
            VALUES (?, ?, ?, ?, ?, ?, 'pending', ?)
        ");
        $stmtInsert->execute([$currentUserId, $service_id, $booking_date, $booking_time, $address, $notes, $price]);

        $bookingId = $db->lastInsertId();
        sendResponse(201, [
            "message" => "Booking created successfully.",
            "booking_id" => $bookingId
        ]);

    } catch (PDOException $e) {
        sendResponse(500, ["message" => "Database error: " . $e->getMessage()]);
    }
}

// ----------------------------------------------------
// Method: PUT (Cancel booking status)
// ----------------------------------------------------
elseif ($method === 'PUT') {
    $input = json_decode(file_get_contents("php://input"), true);
    if (!$input) {
        $input = $_POST;
    }

    $booking_id = intval($input['booking_id'] ?? 0);
    $newStatus = trim($input['status'] ?? '');

    if ($booking_id <= 0 || empty($newStatus)) {
        sendResponse(400, ["message" => "Booking ID and status are required."]);
    }

    // Customer can only cancel bookings
    if ($newStatus !== 'cancelled') {
        sendResponse(400, ["message" => "Only cancellation is allowed via customer PUT request."]);
    }

    try {
        // Verify booking ownership
        $stmtCheck = $db->prepare("SELECT customer_id, status FROM bookings WHERE id = ? LIMIT 1");
        $stmtCheck->execute([$booking_id]);
        $booking = $stmtCheck->fetch();

        if (!$booking) {
            sendResponse(404, ["message" => "Booking record not found."]);
        }

        if ($booking['customer_id'] != $currentUserId) {
            sendResponse(403, ["message" => "Forbidden. You do not own this booking."]);
        }

        if ($booking['status'] === 'completed') {
            sendResponse(400, ["message" => "Completed bookings cannot be cancelled."]);
        }

        // Update status
        $stmtUpdate = $db->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
        $stmtUpdate->execute([$booking_id]);

        sendResponse(200, ["message" => "Booking cancelled successfully."]);

    } catch (PDOException $e) {
        sendResponse(500, ["message" => "Database error: " . $e->getMessage()]);
    }
}

// ----------------------------------------------------
// Method: DELETE (Delete booking history)
// ----------------------------------------------------
elseif ($method === 'DELETE') {
    $input = json_decode(file_get_contents("php://input"), true);
    if (!$input) {
        // Support URL parameters if request payload is empty
        $booking_id = intval($_GET['booking_id'] ?? 0);
    } else {
        $booking_id = intval($input['booking_id'] ?? 0);
    }

    if ($booking_id <= 0) {
        sendResponse(400, ["message" => "Booking ID is required."]);
    }

    try {
        // Verify ownership and check status
        $stmtCheck = $db->prepare("SELECT customer_id, status FROM bookings WHERE id = ? LIMIT 1");
        $stmtCheck->execute([$booking_id]);
        $booking = $stmtCheck->fetch();

        if (!$booking) {
            sendResponse(404, ["message" => "Booking record not found."]);
        }

        if ($booking['customer_id'] != $currentUserId) {
            sendResponse(403, ["message" => "Forbidden. You do not own this booking."]);
        }

        // Customers can delete cancelled or completed bookings to clear their history,
        // but not active pending or confirmed bookings without cancelling first.
        if ($booking['status'] === 'pending' || $booking['status'] === 'confirmed') {
            sendResponse(400, ["message" => "Cannot delete active bookings. Please cancel them first."]);
        }

        $stmtDelete = $db->prepare("DELETE FROM bookings WHERE id = ?");
        $stmtDelete->execute([$booking_id]);

        sendResponse(200, ["message" => "Booking record deleted from history."]);

    } catch (PDOException $e) {
        sendResponse(500, ["message" => "Database error: " . $e->getMessage()]);
    }
}

else {
    sendResponse(405, ["message" => "Method not allowed."]);
}
?>
