<?php
require_once 'config.php';
require_once 'includes/auth.php';

// Require login for this page
requireLogin();

// Get current user data
$user = getCurrentUser($conn);
if (!$user) {
    header('Location: login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - K-Food Delight</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/profile.css">
    <link rel="shortcut icon" href="../logo-tab-icon.ico" type="image/x-icon" />
</head>
<body>
    <!-- Include navigation -->
    <?php include 'includes/nav.php'; ?>

    <div class="profile-container">
        <div class="profile-header">
            <a href="index.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Home</a>
            <div class="profile-picture">
                <img src="uploads/profile/<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Profile Picture">
                <button class="change-picture-btn" onclick="document.getElementById('profilePicture').click()">
                    <i class="fas fa-camera"></i>
                </button>
                <input type="file" id="profilePicture" accept="image/*" style="display: none">
            </div>
            <h1><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h1>
        </div>

        <div class="profile-content">
            <div class="profile-section">
                <h2>Profile Information</h2>
                <form id="profileForm">
                    <div class="form-group">
                        <label for="firstName">First Name</label>
                        <input type="text" id="firstName" name="firstName" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="lastName">Last Name</label>
                        <input type="text" id="lastName" name="lastName" value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea id="address" name="address"><?php echo htmlspecialchars($user['address']); ?></textarea>
                    </div>
                    <button type="submit" class="btn-primary">Update Profile</button>
                </form>
            </div>

            <div class="profile-section">
                <h2>Change Password</h2>
                <form id="passwordForm">
                    <div class="form-group">
                        <label for="currentPassword">Current Password</label>
                        <input type="password" id="currentPassword" name="currentPassword" required>
                    </div>
                    <div class="form-group">
                        <label for="newPassword">New Password</label>
                        <input type="password" id="newPassword" name="newPassword" required>
                        <div class="password-strength"></div>
                    </div>
                    <div class="form-group">
                        <label for="confirmPassword">Confirm New Password</label>
                        <input type="password" id="confirmPassword" name="confirmPassword" required>
                    </div>
                    <button type="submit" class="btn-primary">Change Password</button>
                </form>
            </div>

            <div class="profile-section">
                <h2>Order History</h2>
                <div class="recent-orders">
                    <?php
                    // Fetch recent orders (last 3)
                    $recentOrdersQuery = "SELECT o.*, COUNT(oi.item_id) as total_items 
                                        FROM orders o 
                                        LEFT JOIN order_items oi ON o.order_id = oi.order_id 
                                        WHERE o.user_id = ? 
                                        GROUP BY o.order_id 
                                        ORDER BY o.order_date DESC 
                                        LIMIT 3";
                    $stmt = $conn->prepare($recentOrdersQuery);
                    $stmt->bind_param("i", $user['user_id']);
                    $stmt->execute();
                    $recentOrders = $stmt->get_result();
                    
                    if ($recentOrders->num_rows > 0):
                        while ($order = $recentOrders->fetch_assoc()):
                    ?>
                        <div class="order-preview">
                            <div class="order-info">
                                <div class="order-id">Order #<?php echo str_pad($order['order_id'], 8, '0', STR_PAD_LEFT); ?></div>
                                <div class="order-date"><?php echo date('M d, Y', strtotime($order['order_date'])); ?></div>
                            </div>
                            <div class="order-summary">
                                <span class="items"><?php echo $order['total_items']; ?> items</span>
                                <span class="total">₱<?php echo number_format($order['total_amount'], 2); ?></span>
                            </div>
                            <div class="order-status status-<?php echo strtolower($order['status']); ?>">
                                <?php echo ucfirst($order['status']); ?>
                            </div>
                        </div>
                    <?php 
                        endwhile;
                    else:
                    ?>
                        <p class="no-orders">No orders yet</p>
                    <?php endif; ?>
                    <div class="view-all">
                        <a href="order_history.php" class="btn-secondary">View All Orders</a>
                    </div>
                </div>
            </div>

            <div class="profile-section danger-zone">
                <h2>Account Management</h2>
                <p>This action cannot be undone.</p>
                <button onclick="confirmDeleteAccount()" class="btn-danger">Delete Account</button>
            </div>
        </div>
    </div>

    <style>
        .recent-orders {
            margin-top: 20px;
        }

        .order-preview {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            transition: transform 0.2s ease;
            cursor: pointer;
        }

        .order-preview:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .order-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .order-id {
            font-weight: 600;
            color: #333;
        }

        .order-date {
            color: #666;
            font-size: 0.9em;
        }

        .order-summary {
            display: flex;
            justify-content: space-between;
            color: #666;
            font-size: 0.9em;
            margin-bottom: 10px;
        }

        .order-status {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8em;
            font-weight: 500;
            text-transform: uppercase;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-processing {
            background: #cce5ff;
            color: #004085;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .no-orders {
            text-align: center;
            color: #666;
            padding: 20px;
        }

        .view-all {
            text-align: center;
            margin-top: 20px;
        }

        .btn-secondary {
            background: #f8f9fa;
            color: #333;
            padding: 8px 20px;
            border-radius: 20px;
            text-decoration: none;
            transition: all 0.3s ease;
            border: 1px solid #ddd;
        }

        .btn-secondary:hover {
            background: #e9ecef;
            border-color: #ccc;
        }
    </style>

    <!-- Success/Error Message Toast -->
    <div id="toast" class="toast"></div>

    <script src="js/profile.js"></script>
</body>
</html>
