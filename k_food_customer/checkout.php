<?php
session_start();
include 'config.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Fetch user information from database
$userId = $_SESSION['user_id'];
$query = "SELECT first_name, last_name, email, phone, address FROM users WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$userInfo = $result->fetch_assoc();
$stmt->close();

// Format full name
$fullName = $userInfo['first_name'] . ' ' . $userInfo['last_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - K-Food Delight</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/cart.css">
    <style>
        .checkout-container {
            max-width: 1200px;
            margin: 80px auto;
            padding: 20px;
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }

        @media (max-width: 768px) {
            .checkout-container {
                grid-template-columns: 1fr;
            }
        }

        .checkout-form {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        .order-summary {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            height: fit-content;
        }

        .back-home-btn {
            position: absolute;
            top: 20px;
            left: 20px;
            padding: 10px 20px;
            background: linear-gradient(135deg, #ff6666, #ff8c66);
            color: white;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .back-home-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            background: linear-gradient(135deg, #ff8c66, #ff6666);
        }

        /* Confirmation Modal Styles */
        .confirmation-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            animation: fadeIn 0.3s ease;
        }

        .confirmation-modal-content {
            background: white;
            margin: 15% auto;
            padding: 30px;
            width: 90%;
            max-width: 500px;
            border-radius: 15px;
            position: relative;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
            animation: slideIn 0.3s ease;
        }

        .confirmation-modal h2 {
            color: #333;
            font-family: 'Poppins', sans-serif;
            font-size: 1.5rem;
            margin-bottom: 20px;
            text-align: center;
        }

        .confirmation-modal p {
            color: #666;
            font-size: 1.1rem;
            margin-bottom: 30px;
            text-align: center;
            line-height: 1.6;
        }

        .modal-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
        }

        .modal-btn {
            padding: 12px 25px;
            border: none;
            border-radius: 25px;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .confirm-btn {
            background: linear-gradient(135deg, #ff6666, #ff8c66);
            color: white;
        }

        .cancel-btn {
            background: #f5f5f5;
            color: #333;
        }

        .modal-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideIn {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .form-section {
            margin-bottom: 30px;
        }

        .form-section h2 {
            font-size: 1.5rem;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #ff6666;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #ff6666;
            outline: none;
            box-shadow: 0 0 0 2px rgba(255, 102, 102, 0.1);
        }

        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .payment-method {
            border: 2px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .payment-method:hover {
            border-color: #ff6666;
        }

        .payment-method.selected {
            border-color: #ff6666;
            background: rgba(255, 102, 102, 0.1);
        }

        .payment-method img {
            height: 40px;
            margin-bottom: 10px;
        }

        .order-item {
            display: flex;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }

        .order-item img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 6px;
            margin-right: 15px;
        }

        .order-item-details {
            flex-grow: 1;
        }

        .order-item-price {
            font-weight: bold;
            color: #ff6666;
        }

        .order-totals {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid #eee;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            color: #666;
        }

        .final-total {
            font-size: 1.2rem;
            font-weight: bold;
            color: #333;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 2px solid #eee;
        }

        .place-order-btn {
            background: linear-gradient(135deg, #ff6666, #ffaf00);
            color: white;
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 20px;
        }

        .place-order-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        #gcash-details {
            display: none;
            margin-top: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        #gcash-details.active {
            display: block;
        }

        .gcash-instruction {
            margin-bottom: 10px;
            font-size: 0.9rem;
            color: #666;
        }

        .qr-code {
            max-width: 200px;
            margin: 15px auto;
            display: block;
        }

        input[readonly] {
            background-color: #f8f9fa;
            color: #495057;
            cursor: not-allowed;
            border-color: #e9ecef;
        }

        .readonly-info {
            background-color: #f8f9fa;
            padding: 12px;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            color: #495057;
            margin: 0;
            line-height: 1.5;
        }
    </style>
</head>
<body class="logged-in">
    <?php include 'includes/nav.php'; ?>

    <!-- Back to Home Button -->
    <button class="back-home-btn" onclick="showConfirmationModal()">
        <i class="fas fa-arrow-left"></i> Back to Home
    </button>

    <!-- Confirmation Modal -->
    <div id="confirmationModal" class="confirmation-modal">
        <div class="confirmation-modal-content">
            <h2>Cancel Order?</h2>
            <p>Are you sure you want to leave? Your order will be cancelled and all items will be removed from your cart.</p>
            <div class="modal-buttons">
                <button class="modal-btn cancel-btn" onclick="hideConfirmationModal()">Stay Here</button>
                <button class="modal-btn confirm-btn" onclick="returnToHome()">Yes, Leave</button>
            </div>
        </div>
    </div>

    <div class="checkout-container">
        <div class="checkout-form">
            <form id="checkoutForm">
                <div class="form-section">
                    <h2>Billing Information</h2>
                    <div class="form-group">
                        <label for="fullName">Full Name</label>
                        <input type="text" id="fullName" name="fullName" value="<?php echo htmlspecialchars($fullName); ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($userInfo['email']); ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($userInfo['phone']); ?>" readonly>
                    </div>
                </div>

                <div class="form-section">
                    <h2>Delivery Information</h2>
                    <div class="form-group">
                        <label>Delivery Address</label>
                        <p class="readonly-info"><?php echo nl2br(htmlspecialchars($userInfo['address'])); ?></p>
                        <input type="hidden" id="address" name="address" value="<?php echo htmlspecialchars($userInfo['address']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="deliveryInstructions">Delivery Instructions (Optional)</label>
                        <textarea id="deliveryInstructions" name="deliveryInstructions" rows="2"></textarea>
                    </div>
                </div>

                <div class="form-section">
                    <h2>Payment Method</h2>
                    <div class="payment-methods">
                        <div class="payment-method" data-method="cash">
                            <img src="../resources/images/cash-icon.png" alt="Cash on Delivery">
                            <div>Cash on Delivery</div>
                        </div>
                        <div class="payment-method" data-method="gcash">
                            <img src="../resources/images/gcash-icon.png" alt="GCash">
                            <div>GCash</div>
                        </div>
                    </div>

                    <div id="gcash-details">
                        <div class="gcash-instruction">Please scan the QR code or send payment to:</div>
                        <div class="gcash-instruction">GCash Number: 09XX-XXX-XXXX</div>
                        <img src="../resources/images/gcash-qr.png" alt="GCash QR Code" class="qr-code">
                        <div class="form-group">
                            <label for="gcashReference">GCash Reference Number</label>
                            <input type="text" id="gcashReference" name="gcashReference">
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <div class="order-summary">
            <h2>Order Summary</h2>
            <div id="orderItems">
                <!-- Order items will be populated by JavaScript -->
            </div>
            <div class="order-totals">
                <div class="total-row">
                    <span>Subtotal</span>
                    <span id="subtotal">₱0.00</span>
                </div>
                <div class="total-row">
                    <span>Delivery Fee</span>
                    <span id="deliveryFee">₱50.00</span>
                </div>
                <div class="final-total">
                    <span>Total</span>
                    <span id="totalAmount">₱0.00</span>
                </div>
            </div>
            <button class="place-order-btn" onclick="placeOrder()">Place Order</button>
        </div>
    </div>

    <script src="js/checkout.js"></script>
</body>
</html>
