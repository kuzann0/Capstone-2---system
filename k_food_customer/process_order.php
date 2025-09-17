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
    // Get the raw POST data and decode
    $jsonData = file_get_contents('php://input');
    if (!$jsonData) {
        throw new Exception("No data received");
    }

    $data = json_decode($jsonData, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Invalid JSON format: " . json_last_error_msg());
    }

    // Log received data for debugging
    error_log("Received order data: " . print_r($data, true));

    // Debug log
    error_log("Validating order data structure: " . print_r($data, true));

    // Validate main data structure
    if (!isset($data['customerInfo']) || !isset($data['payment']) || !isset($data['items']) || !isset($data['amounts'])) {
        throw new Exception("Missing required data sections: " . implode(", ", array_diff(['customerInfo', 'payment', 'items', 'amounts'], array_keys($data))));
    }

    // Validate customer info
    $requiredCustomerFields = ['name', 'email', 'phone', 'address'];
    foreach ($requiredCustomerFields as $field) {
        if (!isset($data['customerInfo'][$field]) || trim($data['customerInfo'][$field]) === '') {
            throw new Exception("Missing or empty customer field: $field");
        }
    }

    // Validate email format
    if (!filter_var($data['customerInfo']['email'], FILTER_VALIDATE_EMAIL)) {
        throw new Exception("Invalid email format");
    }

    // Validate phone number
    if (!preg_match("/^[0-9+\-\s()]*$/", $data['customerInfo']['phone'])) {
        throw new Exception("Invalid phone number format");
    }

    // Validate payment info
    if (!isset($data['payment']['method']) || trim($data['payment']['method']) === '') {
        throw new Exception("Payment method is required");
    }

    // Validate items array
    if (!is_array($data['items']) || empty($data['items'])) {
        throw new Exception("Cart items are required");
    }

    // Validate item structure
    foreach ($data['items'] as $index => $item) {
        if (!isset($item['name']) || !isset($item['price']) || !isset($item['quantity'])) {
            throw new Exception("Invalid item structure at index $index");
        }
        if (!is_numeric($item['price']) || $item['price'] < 0) {
            throw new Exception("Invalid price for item: {$item['name']}");
        }
        if (!is_numeric($item['quantity']) || $item['quantity'] < 1) {
            throw new Exception("Invalid quantity for item: {$item['name']}");
        }
    }

    // Validate amounts
    $requiredAmounts = ['subtotal', 'deliveryFee', 'total'];
    foreach ($requiredAmounts as $field) {
        if (!isset($data['amounts'][$field]) || !is_numeric($data['amounts'][$field]) || $data['amounts'][$field] < 0) {
            throw new Exception("Invalid amount for: $field");
        }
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
        
        // Insert main order with discount information
        $sql = "INSERT INTO orders (
            user_id,
            customer_name,
            order_number,
            total_amount,
            status,
            payment_status,
            delivery_address,
            contact_number,
            special_instructions,
            promo_id,
            discount_amount,
            senior_pwd_discount,
            senior_pwd_id
        ) VALUES (?, ?, ?, ?, 'Pending', ?, ?, ?, ?, ?, ?, ?, ?)";
            
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("Error preparing statement: " . $conn->error);
        }

        $userId = $_SESSION['user_id']; // User is guaranteed to be logged in at this point
        $paymentStatus = $data['payment']['method'] === 'cash' ? 'Pending' : 'Paid';
        $promoId = null;
        $discountAmount = $data['amounts']['totalDiscount'] ?? 0;
        $seniorPwdDiscount = 0;
        $seniorPwdId = null;

        // Handle senior/PWD discounts
        if (isset($data['discounts'])) {
            if ($data['discounts']['seniorDiscount'] && !empty($data['discounts']['seniorId'])) {
                $seniorPwdDiscount = $data['amounts']['subtotal'] * 0.20; // 20% senior discount
                $seniorPwdId = $data['discounts']['seniorId'];
            } elseif ($data['discounts']['pwdDiscount'] && !empty($data['discounts']['pwdId'])) {
                $seniorPwdDiscount = $data['amounts']['subtotal'] * 0.15; // 15% PWD discount
                $seniorPwdId = $data['discounts']['pwdId'];
            }
        }

        $stmt->bind_param("issdsssssdds", 
            $userId,
            $data['customerInfo']['name'],
            $orderNumber,
            $data['amounts']['total'],
            $paymentStatus,
            $data['customerInfo']['address'],
            $data['customerInfo']['phone'],
            $data['customerInfo']['deliveryInstructions'],
            $promoId,
            $discountAmount,
            $seniorPwdDiscount,
            $seniorPwdId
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
    error_log("Order processing error: " . $e->getMessage());
    http_response_code(400);
    echo json_encode(array(
        'success' => false,
        'message' => "Error processing order: " . $e->getMessage(),
        'errorCode' => 'ORDER_PROCESSING_ERROR',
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
