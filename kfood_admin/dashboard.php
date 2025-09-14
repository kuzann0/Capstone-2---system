<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// requireAdminLogin();
$admin = getCurrentAdmin();
$pageTitle = "Dashboard";
$currentModule = "dashboard";

// Include the common header
include 'includes/header_common.php';
?>
<head>
    <link rel="stylesheet" href="css/admin_dashboard.css">
    <link rel="stylesheet" href="css/user_roles.css">
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar Navigation -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <img src="../resources/images/logo.png" alt="K-Food Delights Logo" class="sidebar-logo">
                <h2>Admin Panel</h2>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li class="active">
                        <a href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i>
                            Dashboard
                        </a>
                    </li>
                    
                    <?php if (hasPermission('manage_system')): ?>
                    <li>
                        <a href="modules/maintenance.php">
                            <i class="fas fa-tools"></i>
                            Maintenance
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('manage_content')): ?>
                    <li>
                        <a href="modules/landing.php">
                            <i class="fas fa-paint-brush"></i>
                            Landing Settings
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('manage_roles')): ?>
                    <li>
                        <a href="#" id="userRolesLink">
                            <i class="fas fa-user-shield"></i>
                            User Roles
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('manage_users')): ?>
                    <li>
                        <a href="modules/users.php">
                            <i class="fas fa-users"></i>
                            User Accounts
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('manage_inventory')): ?>
                    <li>
                        <a href="modules/inventory.php">
                            <i class="fas fa-boxes"></i>
                            Inventory
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('manage_menu')): ?>
                    <li>
                        <a href="modules/menu.php">
                            <i class="fas fa-utensils"></i>
                            Menu Items
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('view_reports')): ?>
                    <li>
                        <a href="modules/reports.php">
                            <i class="fas fa-chart-bar"></i>
                            Reports
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('manage_orders')): ?>
                    <li>
                        <a href="modules/orders.php">
                            <i class="fas fa-shopping-cart"></i>
                            Orders
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <header class="main-header">
                <div class="header-search">
                    <input type="text" placeholder="Search...">
                </div>
                
                <div class="header-user">
                    <span class="user-name"><?php echo htmlspecialchars($admin['username']); ?></span>
                    <span class="user-role"><?php echo htmlspecialchars($admin['role_name']); ?></span>
                    <a href="logout.php" class="logout-btn">Logout</a>
                </div>
            </header>
            
            <div class="dashboard-content" id="mainContent">
                <div class="dashboard-header">
                    <h1>Dashboard</h1>
                </div>

                <!-- User Roles Section (Initially Hidden) -->
                <div class="user-roles-section" id="userRolesSection" style="display: none;">
                    <?php include 'includes/user_roles.php'; ?>
                </div>
                
                <div class="dashboard-stats">
                    <!-- Quick Stats -->
                    <div class="stat-card">
                        <h3>Today's Orders</h3>
                        <div class="stat-value" id="todayOrders">Loading...</div>
                    </div>
                    
                    <div class="stat-card">
                        <h3>Today's Revenue</h3>
                        <div class="stat-value" id="todayRevenue">Loading...</div>
                    </div>
                    
                    <div class="stat-card">
                        <h3>Low Stock Items</h3>
                        <div class="stat-value" id="lowStockCount">Loading...</div>
                    </div>
                    
                    <div class="stat-card">
                        <h3>Active Users</h3>
                        <div class="stat-value" id="activeUsers">Loading...</div>
                    </div>
                </div>
                
                <div class="dashboard-alerts">
                    <h2>Recent Alerts</h2>
                    <div id="alertsList" class="alerts-list">
                        Loading alerts...
                    </div>
                </div>
                
                <div class="dashboard-charts">
                    <div class="chart-container">
                        <h2>Sales Trend</h2>
                        <canvas id="salesChart"></canvas>
                    </div>
                    
                    <div class="chart-container">
                        <h2>Popular Items</h2>
                        <canvas id="popularItemsChart"></canvas>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/js/all.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="js/admin_script.js"></script>
    <script src="js/dashboard.js"></script>
    <script src="js/user_roles.js"></script>
    <script>
        document.getElementById('userRolesLink').addEventListener('click', function(e) {
            e.preventDefault();
            // Hide dashboard content
            document.querySelectorAll('.dashboard-content > div:not(#userRolesSection)').forEach(el => {
                el.style.display = 'none';
            });
            // Show user roles section
            document.getElementById('userRolesSection').style.display = 'block';
            // Update active state in sidebar
            document.querySelectorAll('.sidebar-nav li').forEach(li => {
                li.classList.remove('active');
            });
            this.parentElement.classList.add('active');
        });
    </script>
</body>
</html>
