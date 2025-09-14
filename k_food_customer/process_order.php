<?php
session_start();
include 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Please login to place an order'
    ]);
    exit();
}

// Set proper headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

try {
    // Get the raw POST data
    $jsonData = file_get_contents('php://input');
    $data = json_decode($jsonData, true);

    // Validate required fields
    $requiredFields = ['customerName', 'email', 'phone', 'address', 'cartItems', 'paymentMethod', 'totalAmount'];
    foreach ($requiredFields as $field) {
        if (!isset($data[$field]) || empty($data[$field])) {
            throw new Exception("Missing required field: $field");
        }
    }

    // Validate email format
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        throw new Exception("Invalid email format");
    }

    // Validate phone number (basic validation)
    if (!preg_match("/^[0-9+\-\s()]*$/", $data['phone'])) {
        throw new Exception("Invalid phone number format");
    }

    // Validate cartItems
    if (!is_array($data['cartItems']) || empty($data['cartItems'])) {
        throw new Exception("Cart is empty");
    }

    // Start transaction
    $conn->begin_transaction();

    try {
        // Generate unique order number with timestamp and microseconds
        $maxAttempts = 10;
        $attempt = 0;
        $orderNumber = null;
        
        do {
            $attempt++;
            $microtime = microtime(true);
            $micro = sprintf("%06d", ($microtime - floor($microtime)) * 1000000);
            $orderNumber = 'KFD-' . date('Ymd-His-') . $micro . sprintf('%02d', rand(0, 99));
            
            // Check if this order number already exists
            $checkSql = "SELECT 1 FROM orders WHERE order_number = ? LIMIT 1";
            $checkStmt = $conn->prepare($checkSql);
            $checkStmt->bind_param("s", $orderNumber);
            $checkStmt->execute();
            $exists = $checkStmt->get_result()->num_rows > 0;
            $checkStmt->close();
            
            if ($attempt >= $maxAttempts) {
                throw new Exception("Unable to generate unique order number after {$maxAttempts} attempts");
            }
        } while ($exists); // Keep generating until we get a unique number or max attempts reached
        
        // Insert main order
        $sql = "INSERT INTO orders (
            user_id,
            customer_name,
            order_number,
            total_amount,
            status,
            payment_status,
            delivery_address,
            contact_number,
            special_instructions
        ) VALUES (?, ?, ?, ?, 'Pending', ?, ?, ?, ?)";
            
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("Error preparing statement: " . $conn->error);
        }

        $userId = $_SESSION['user_id']; // User is guaranteed to be logged in at this point
        $paymentStatus = $data['paymentMethod'] === 'cash' ? 'Pending' : 'Paid';

        $stmt->bind_param("issdssss", 
            $userId,
            $data['customerName'],
            $orderNumber,
            $data['totalAmount'],
            $paymentStatus,
            $data['address'],
            $data['phone'],
            $data['deliveryInstructions']
        );

        if (!$stmt->execute()) {
            throw new Exception("Error creating order: " . $stmt->error);
        }

        $orderId = $conn->insert_id;

        // Insert order items
        $sqlItems = "INSERT INTO order_items (
            order_id,
            product_name,
            quantity,
            price,
            subtotal
        ) VALUES (?, ?, ?, ?, ?)";

        $stmtItems = $conn->prepare($sqlItems);
        if (!$stmtItems) {
            throw new Exception("Error preparing items statement: " . $conn->error);
        }

        foreach ($data['cartItems'] as $item) {
            $itemSubtotal = $item['price'] * $item['quantity'];
            $stmtItems->bind_param("isids",
                $orderId,
                $item['name'],
                $item['quantity'],
                $item['price'],
                $itemSubtotal
            );

            if (!$stmtItems->execute()) {
                throw new Exception("Error adding order item: " . $stmtItems->error);
            }
        }

        // Insert initial status history
        $historyQuery = "INSERT INTO order_status_history (
            order_id,
            status,
            notes
        ) VALUES (?, 'Pending', 'Order placed successfully')";
        
        $historyStmt = $conn->prepare($historyQuery);
        if (!$historyStmt) {
            throw new Exception("Error preparing history statement: " . $conn->error);
        }

        $historyStmt->bind_param("i", $orderId);
        if (!$historyStmt->execute()) {
            throw new Exception("Error recording order history: " . $historyStmt->error);
        }

        // Commit transaction
        $conn->commit();

        echo json_encode(array(
            'success' => true,
            'message' => 'Order placed successfully',
            'orderId' => $orderId
        ));

    } catch (Exception $e) {
        // Rollback the transaction on error
        $conn->rollback();
        
        http_response_code(400);
        echo json_encode(array(
            'success' => false,
            'message' => $e->getMessage()
        ));
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(array(
        'success' => false,
        'message' => $e->getMessage()
    ));
} finally {
    if (isset($stmt)) {
        $stmt->close();
    }
    if (isset($stmtItems)) {
        $stmtItems->close();
    }
    if (isset($historyStmt)) {
        $historyStmt->close();
    }
    if (isset($conn)) {
        $conn->close();
    }
}
?>
