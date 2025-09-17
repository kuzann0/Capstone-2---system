<?php
session_start();
include 'config.php';
include 'includes/maps_config.php';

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
    <link rel="stylesheet" href="css/payment.css">
    <script src="https://maps.googleapis.com/maps/api/js?key=<?php echo GOOGLE_MAPS_API_KEY; ?>&libraries=places"></script>
    <style>
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            z-index: 1200;
            animation: slideIn 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            max-width: 90%;
            width: 400px;
        }

        .notification.success {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
        }

        .notification.error {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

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
            position: sticky;
            top: 20px;
        }

        .order-items-container {
            max-height: 300px;
            overflow-y: auto;
            margin-bottom: 20px;
            padding-right: 10px;
        }

        .order-items-container::-webkit-scrollbar {
            width: 6px;
        }

        .order-items-container::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 3px;
        }

        .order-items-container::-webkit-scrollbar-thumb {
            background: #ff6666;
            border-radius: 3px;
        }

        .order-items-container::-webkit-scrollbar-thumb:hover {
            background: #ff4d4d;
        }

        .back-home-btn {
            position: fixed;
            top: 100px;
            left: 20px;
            padding: 12px 24px;
            background: linear-gradient(135deg, #ff6666, #ff8c66);
            color: white;
            z-index: 100;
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
            z-index: 1100;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.6);
            backdrop-filter: blur(3px);
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            animation: fadeIn 0.3s ease;
        }

        .confirmation-modal-content {
            background: white;
            margin: 15% auto;
            padding: 35px;
            width: 90%;
            max-width: 480px;
            border-radius: 20px;
            position: relative;
            box-shadow: 0 12px 40px rgba(0,0,0,0.25);
            transform: translateY(-20px);
            opacity: 0;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .confirmation-modal.active {
            opacity: 1;
            visibility: visible;
        }

        .confirmation-modal.active .confirmation-modal-content {
            transform: translateY(0);
            opacity: 1;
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
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            min-width: 120px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .confirm-btn {
            background: linear-gradient(135deg, #ff6666, #ff8c66);
            color: white;
        }

        .confirm-btn:hover {
            background: linear-gradient(135deg, #ff4d4d, #ff704d);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(255, 102, 102, 0.2);
        }

        .cancel-btn {
            background: #f5f5f5;
            color: #333;
        }

        .cancel-btn:hover {
            background: #ebebeb;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .modal-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 25px;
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

        .promo-section {
            margin-bottom: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .promo-input {
            display: flex;
            gap: 10px;
        }

        .apply-promo-btn {
            padding: 12px 20px;
            background: linear-gradient(135deg, #ff6666, #ff8c66);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        .apply-promo-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .discount-options {
            margin-top: 15px;
            display: grid;
            gap: 10px;
        }

        .discount-options .form-group {
            margin: 0;
        }

        .discount-options label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .id-input {
            margin-top: 10px;
            margin-left: 25px;
        }

        .discount-row {
            color: #28a745;
            font-weight: 500;
        }

        .savings-row {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px dashed #ddd;
            font-size: 0.9em;
            color: #28a745;
        }

        .savings-amount {
            font-weight: 600;
        }

        .promo-applied {
            background: #d4edda;
            color: #155724;
            padding: 8px 12px;
            border-radius: 4px;
            margin-top: 10px;
            font-size: 0.9em;
            display: none;
        }

        /* Buy 3 Get 1 Promo Display */
        .buy3get1-alert {
            background: #fff3cd;
            color: #856404;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 15px;
            display: none;
        }

        .buy3get1-alert.active {
            display: block;
        }

        .promo-progress {
            margin-top: 8px;
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
        }

        .promo-progress-bar {
            height: 100%;
            background: linear-gradient(135deg, #ffc107, #ffaf00);
            width: 0;
            transition: width 0.3s ease;
        }

        /* Enhanced Promo Section Styles */
        .promo-section {
            margin: 20px 0;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 12px;
            border: 1px solid #e9ecef;
        }

        .promo-section h3 {
            margin: 0 0 15px 0;
            font-size: 1.2rem;
            color: #333;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            padding: 8px 0;
        }

        .checkbox-text {
            font-size: 14px;
            color: #495057;
        }

        .promo-input {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
        }

        .promo-input input {
            flex: 1;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
        }

        .apply-promo-btn {
            padding: 12px 20px;
            background: linear-gradient(135deg, #ff6666, #ff8c66);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        .apply-promo-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .promo-applied {
            display: none;
            background: #d4edda;
            color: #155724;
            padding: 10px 15px;
            border-radius: 8px;
            margin-top: 10px;
            font-size: 14px;
            animation: fadeIn 0.3s ease;
        }

        .promo-applied i {
            margin-right: 5px;
            color: #28a745;
        }

        .id-input {
            margin: 10px 0 10px 25px;
        }

        .id-input input {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
        }

        /* Improved Order Summary Totals */
        .order-totals {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid #eee;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            font-size: 14px;
            color: #495057;
        }

        .discount-row {
            color: #28a745;
        }

        .final-total {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 2px solid #eee;
            font-size: 1.2rem;
            font-weight: 600;
            color: #333;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
    <style>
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
            margin: 0 0 15px 0;
            line-height: 1.5;
        }

        /* Map Container Improvements */
        .map-container {
            margin: 15px 0;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            border: 1px solid #e9ecef;
        }

        #map {
            width: 100%;
            height: 300px;
            background: #f8f9fa;
        }

        .map-search-container {
            padding: 15px;
            background: white;
            border-bottom: 1px solid #e9ecef;
        }

        .map-search-box {
            position: relative;
            margin-bottom: 0;
        }

        #pac-input {
            width: 100%;
            padding: 12px 40px 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }

        #pac-input:focus {
            border-color: #ff6666;
            box-shadow: 0 0 0 2px rgba(255, 102, 102, 0.1);
        }

        .location-details {
            padding: 15px;
            background: white;
            border-top: 1px solid #e9ecef;
        }

        .location-info {
            margin-top: 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            font-size: 14px;
        }

        .location-info p {
            margin: 8px 0;
            color: #495057;
        }

        .location-info strong {
            color: #333;
            min-width: 100px;
            display: inline-block;
        }

        .map-controls {
            position: absolute;
            top: 10px;
            right: 10px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.15);
            padding: 4px;
            z-index: 1;
        }

        .map-control-btn {
            width: 36px;
            height: 36px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            color: #666;
            transition: all 0.2s ease;
            margin: 2px;
        }

        .map-control-btn:hover {
            background: #f8f9fa;
            color: #ff6666;
        }

        .map-control-btn.active {
            background: #ff6666;
            color: white;
        }

        .confirm-location-btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #ff6666, #ff8c66);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 15px;
        }

        .confirm-location-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .confirm-location-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Order Summary Improvements */
        .order-summary h2 {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #ff6666;
            color: #333;
            font-size: 1.5rem;
        }

        .order-item {
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .order-item img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }

        .item-total {
            color: #ff6666;
            font-weight: 600;
        }

        /* Google Maps Integration Styles */
        .map-container {
            margin-top: 15px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        #map {
            width: 100%;
            height: 300px;
            border-radius: 8px;
        }

        .map-search-box {
            margin-bottom: 15px;
            position: relative;
        }

        #pac-input {
            width: 100%;
            padding: 12px;
            padding-right: 40px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }

        #pac-input:focus {
            border-color: #ff6666;
            box-shadow: 0 0 0 2px rgba(255, 102, 102, 0.1);
            outline: none;
        }

        .map-controls {
            position: absolute;
            top: 10px;
            right: 10px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            z-index: 1;
        }

        .map-control-btn {
            padding: 8px;
            background: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            color: #666;
            transition: all 0.2s ease;
        }

        .map-control-btn:hover {
            background: #f8f9fa;
            color: #ff6666;
        }

        .map-control-btn.active {
            background: #ff6666;
            color: white;
        }

        .location-info {
            margin-top: 15px;
            padding: 12px;
            background: #f8f9fa;
            border-radius: 8px;
            font-size: 14px;
            color: #495057;
        }

        .location-info p {
            margin: 5px 0;
        }

        .confirm-location-btn {
            margin-top: 10px;
            padding: 8px 16px;
            background: #ff6666;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .confirm-location-btn:hover {
            background: #ff4d4d;
            transform: translateY(-1px);
        }
    </style>
    <!-- Temporarily using lite version -->
</head>
<body class="logged-in">
    <?php include 'includes/nav.php'; ?>
    
    <!-- Temporary notice -->
    <div style="background-color: #fff3cd; color: #856404; padding: 12px; margin: 10px; border-radius: 4px; text-align: center;">
        <i class="fas fa-info-circle"></i> Delivery address selection is temporarily disabled. Your default address will be used.
    </div>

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
                <button class="modal-btn cancel-btn" onclick="hideConfirmationModal()">
                    <i class="fas fa-times"></i> Stay Here
                </button>
                <button class="modal-btn confirm-btn" onclick="returnToHome()">
                    <i class="fas fa-check"></i> Yes, Leave
                </button>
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
                        <div class="map-container">
                            <div class="map-search-container">
                                <div class="map-search-box">
                                    <input id="pac-input" type="text" placeholder="Search for your delivery address" 
                                        value="<?php echo htmlspecialchars($userInfo['address']); ?>">
                                </div>
                            </div>
                            <div class="map-wrapper">
                                <div class="map-controls">
                                    <button type="button" class="map-control-btn active" data-map-type="roadmap" title="Street Map">
                                        <i class="fas fa-map"></i>
                                    </button>
                                    <button type="button" class="map-control-btn" data-map-type="satellite" title="Satellite View">
                                        <i class="fas fa-satellite"></i>
                                    </button>
                                    <button type="button" class="map-control-btn" onclick="getCurrentLocation()" title="Use Current Location">
                                        <i class="fas fa-location-crosshairs"></i>
                                    </button>
                                </div>
                                <div id="map"></div>
                            </div>
                            <div class="location-details">
                                <div class="location-info">
                                    <p>
                                        <strong>Address:</strong> 
                                        <span id="formatted-address"><?php echo htmlspecialchars($userInfo['address']); ?></span>
                                    </p>
                                    <p>
                                        <strong>Landmark:</strong> 
                                        <span id="landmark">Not specified</span>
                                    </p>
                                </div>
                                <button type="button" class="confirm-location-btn" onclick="confirmLocation()">
                                    <i class="fas fa-check-circle"></i> Confirm Location
                                </button>
                            </div>
                        </div>
                        <input type="hidden" id="address" name="address" value="<?php echo htmlspecialchars($userInfo['address']); ?>">
                        <input type="hidden" id="latitude" name="latitude" value="">
                        <input type="hidden" id="longitude" name="longitude" value="">
                    </div>
                    <div class="form-group">
                        <label for="deliveryInstructions">Delivery Instructions (Optional)</label>
                        <textarea id="deliveryInstructions" name="deliveryInstructions" rows="3" 
                            placeholder="Add any special instructions for delivery (e.g., landmarks, gate codes, preferred entrance)"></textarea>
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
            <div class="order-items-container">
                <div id="orderItems">
                    <!-- Order items will be populated by JavaScript -->
                </div>
            </div>

            <!-- Buy 3 Get 1 Alert -->
            <div class="buy3get1-alert">
                <div><strong>Buy 3 Get 1 Free Progress</strong></div>
                <div>Add <span class="items-needed">3</span> more eligible items to get 1 free!</div>
                <div class="promo-progress">
                    <div class="promo-progress-bar"></div>
                </div>
            </div>

            <div class="promo-section">
                <h3>Discounts & Promotions</h3>
                <div class="form-group">
                    <label for="promoCode">Promo Code</label>
                    <div class="promo-input">
                        <input type="text" id="promoCode" name="promoCode" placeholder="Enter promo code">
                        <button type="button" class="apply-promo-btn" onclick="applyPromoCode()">Apply</button>
                    </div>
                    <div class="promo-applied">
                        <i class="fas fa-check-circle"></i> Promo code applied successfully!
                    </div>
                </div>

                <div class="discount-options">
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" id="seniorDiscount" name="seniorDiscount" onchange="updateDiscounts()">
                            <span class="checkbox-text">Senior Citizen Discount (20% off)</span>
                        </label>
                        <div class="id-input" id="seniorIdInput" style="display: none;">
                            <input type="text" id="seniorId" name="seniorId" placeholder="Enter Senior Citizen ID">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" id="pwdDiscount" name="pwdDiscount" onchange="updateDiscounts()">
                            <span class="checkbox-text">PWD Discount (15% off)</span>
                        </label>
                        <div class="id-input" id="pwdIdInput" style="display: none;">
                            <input type="text" id="pwdId" name="pwdId" placeholder="Enter PWD ID">
                        </div>
                    </div>
                </div>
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
                <div class="total-row discount-row" style="display: none;">
                    <span>Promo Discount</span>
                    <span id="promoDiscount">-₱0.00</span>
                </div>
                <div class="total-row discount-row" style="display: none;">
                    <span>Senior/PWD Discount</span>
                    <span id="seniorPwdDiscount">-₱0.00</span>
                </div>
                <div class="total-row savings-row" style="display: none;">
                    <span>Total Savings</span>
                    <span id="totalSavings" class="savings-amount">₱0.00</span>
                </div>
                <div class="final-total">
                    <span>Total</span>
                    <span id="totalAmount">₱0.00</span>
                </div>
            </div>
            <button class="place-order-btn" onclick="placeOrder()">Place Order</button>
        </div>
    </div>

    <script>
    // Modal functions
    function showConfirmationModal() {
        const modal = document.getElementById('confirmationModal');
        modal.style.display = 'block';
        setTimeout(() => {
            modal.classList.add('active');
        }, 10);
    }

    function hideConfirmationModal() {
        const modal = document.getElementById('confirmationModal');
        modal.classList.remove('active');
        setTimeout(() => {
            modal.style.display = 'none';
        }, 300);
    }

    function returnToHome() {
        // Clear the cart
        localStorage.removeItem('cart');
        // Redirect to home page
        window.location.href = 'index.php';
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('confirmationModal');
        if (event.target === modal) {
            hideConfirmationModal();
        }
    }

    // Update the DOM when order items change
    function updateOrderSummary() {
        const orderItems = JSON.parse(localStorage.getItem('cart') || '[]');
        let html = '';
        let subtotal = 0;

        orderItems.forEach(item => {
            const itemTotal = item.price * item.quantity;
            subtotal += itemTotal;
            html += `
                <div class="order-item">
                    <img src="${item.image || ''}" alt="${item.name}">
                    <div class="order-item-details">
                        <div class="item-name">${item.name}</div>
                        <div class="item-quantity">Quantity: ${item.quantity}</div>
                    </div>
                    <div class="item-total">₱${itemTotal.toFixed(2)}</div>
                </div>
            `;
        });

        document.getElementById('orderItems').innerHTML = html;
        document.getElementById('subtotal').textContent = `₱${subtotal.toFixed(2)}`;
        
        // Update total with delivery fee
        const total = subtotal + 50; // 50 is delivery fee
        document.getElementById('totalAmount').textContent = `₱${total.toFixed(2)}`;
    }

    // Update discounts and total when checkboxes change
    function updateDiscounts() {
        const subtotal = parseFloat(document.getElementById('subtotal').textContent.replace('₱', ''));
        const seniorChecked = document.getElementById('seniorDiscount').checked;
        const pwdChecked = document.getElementById('pwdDiscount').checked;
        
        let discount = 0;
        if (seniorChecked) {
            discount += subtotal * 0.20; // 20% senior discount
        }
        if (pwdChecked) {
            discount += subtotal * 0.15; // 15% PWD discount
        }
        
        document.getElementById('seniorPwdDiscount').textContent = `-₱${discount.toFixed(2)}`;
        
        // Update total (subtotal + delivery - discount)
        const deliveryFee = 50;
        const total = subtotal + deliveryFee - discount;
        document.getElementById('totalAmount').textContent = `₱${total.toFixed(2)}`;
    }

    // Show notification message
    function showMessage(message, type = 'success') {
        // Remove existing notifications
        const existingNotification = document.querySelector('.notification');
        if (existingNotification) {
            existingNotification.remove();
        }

        // Create new notification
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
            ${message}
        `;

        // Add to document
        document.body.appendChild(notification);

        // Remove after delay
        setTimeout(() => {
            notification.style.animation = 'slideOut 0.3s ease forwards';
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }

    // Initialize page when loaded
    document.addEventListener('DOMContentLoaded', function() {
        updateOrderSummary();
        updateDiscounts(); // Initialize discounts
        
        // Show temporary notice about delivery
        showMessage('Delivery address selection is temporarily disabled. Using default address.', 'info');
    });

    // Function to place the order
    async function placeOrder() {
        const placeOrderBtn = document.querySelector('.place-order-btn');
        
        // Prevent double submission
        if (placeOrderBtn.disabled) {
            return;
        }
        
        // Show loading state
        placeOrderBtn.disabled = true;
        placeOrderBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

        try {
            // Validate cart
            const cartItems = JSON.parse(localStorage.getItem('cart') || '[]');
            if (!cartItems || cartItems.length === 0) {
                throw new Error('Your cart is empty!');
            }

            // Get discount information
            const seniorDiscount = document.getElementById('seniorDiscount')?.checked || false;
            const pwdDiscount = document.getElementById('pwdDiscount')?.checked || false;
            const subtotalText = document.getElementById('subtotal')?.textContent || '₱0';
            const subtotal = parseFloat(subtotalText.replace('₱', '')) || 0;
            const deliveryFee = 50;

            // Calculate total with discounts
            let discountAmount = 0;
            if (seniorDiscount) discountAmount += subtotal * 0.20;
            if (pwdDiscount) discountAmount += subtotal * 0.15;

            const totalAmount = subtotal + deliveryFee - discountAmount;

            // Validate total amount
            if (totalAmount <= 0) {
                throw new Error('Invalid order total');
            }

            // Prepare the order data
            const orderData = {
                customerName: '<?php echo htmlspecialchars($fullName, ENT_QUOTES); ?>',
                email: '<?php echo htmlspecialchars($userInfo['email'], ENT_QUOTES); ?>',
                phone: document.getElementById('phone')?.value || '<?php echo htmlspecialchars($userInfo['phone'], ENT_QUOTES); ?>',
                address: '<?php echo htmlspecialchars($userInfo['address'], ENT_QUOTES); ?>',
                cartItems: cartItems,
                paymentMethod: 'gcash',
                totalAmount: totalAmount,
                discounts: {
                    senior: seniorDiscount,
                    pwd: pwdDiscount,
                    amount: discountAmount
                },
                deliveryFee: deliveryFee
            };

            // Send order to server
            console.log('Sending order data:', orderData);
            
            const response = await fetch('process_order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(orderData)
            });

            // Get response as text first
            const responseText = await response.text();
            console.log('Raw server response:', responseText);

            // Try to parse the response as JSON
            let data;
            try {
                data = JSON.parse(responseText);
            } catch (e) {
                throw new Error('Server returned invalid JSON response: ' + responseText);
            }

            // Handle server response
            if (!response.ok) {
                throw new Error(data.message || `Server error (${response.status})`);
            }

            if (!data) {
                throw new Error('Empty response from server');
            }

            if (data.success) {
                // Show success message with order details
                const message = `Order placed successfully! Order ID: ${data.order_id}`;
                showMessage(message, 'success');
                
                // Clear cart
                localStorage.removeItem('cart');
                
                // Redirect to confirmation page
                setTimeout(() => {
                    window.location.href = `order_confirmation.php?order_id=${data.order_id}`;
                }, 1500);
            } else {
                throw new Error(data.message || 'Order processing failed');
            }
        } catch (error) {
            console.error('Order error:', error);
            showMessage(error.message || 'Failed to process your order', 'error');
        } finally {
            // Reset button state
            placeOrderBtn.disabled = false;
            placeOrderBtn.innerHTML = 'Place Order';
        }
    }
</script>
<script src="js/map-handler-lite.js"></script>
<script>
    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        updateOrderSummary();
        if (typeof updateDiscounts === 'function') {
            updateDiscounts();
        }
    });
</script>
</body>
</html>
