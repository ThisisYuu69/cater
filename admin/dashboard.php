<?php
include '../auth_check.php';
include '../connection.php';

if (isset($_SESSION['login_success']) && $_SESSION['login_success']) {
    ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        setTimeout(function () {
            Swal.fire({
                title: "Welcome!",
                text: "You are now logged in as " + <?php echo json_encode($_SESSION['user_name'] ?? ''); ?>,
                icon: "success",
                confirmButtonText: "Continue",
                heightAuto: false,
            });
        }, 1000);
    </script>

    <?php
    unset($_SESSION['login_success']);
}

// DASHBOARD
// Get stats for dashboard
$events_count = $conn->query("SELECT COUNT(*) as count FROM events WHERE user_id = $user_id")->fetch_assoc()['count'];
$pending_events = $conn->query("SELECT COUNT(*) as count FROM events WHERE user_id = $user_id AND status = 'pending'")->fetch_assoc()['count'];
$inventory_items = $conn->query("SELECT COUNT(*) as count FROM inventory")->fetch_assoc()['count'];
$low_stock = $conn->query("SELECT COUNT(*) as count FROM inventory WHERE quantity <= min_stock_level")->fetch_assoc()['count'];

// Get upcoming events
$upcoming_events = $conn->query("SELECT * FROM events WHERE user_id = $user_id AND event_date >= CURDATE() ORDER BY event_date LIMIT 5");

// Get recent inventory changes
$inventory_alerts = $conn->query("SELECT * FROM inventory WHERE quantity <= min_stock_level * 1.5 ORDER BY quantity/min_stock_level LIMIT 5");

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CaterLink - Dashboard</title>
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="flex h-screen bg-gray-100">
    <!-- Mobile menu toggle -->
    <button class="menu-toggle fixed top-4 left-4 z-50 md:hidden bg-white p-2 rounded-full shadow-md">
        <i class="fas fa-bars text-red-600"></i>
    </button>

    <!-- Overlay for mobile -->
    <div class="overlay"></div>

    <?php include 'sidebar.php'; ?>

    <!-- Main content -->
    <div class="main-content flex-1 overflow-auto">
        <!-- Header -->
        <header class="header text-white shadow-md">
            <div class="flex justify-between items-center p-4">
                <h1 class="text-2xl font-bold">Dashboard</h1>
                <div class="flex items-center">
                    <div class="relative mr-4">
                        <i class="fas fa-bell text-xl"></i>
                        <span class="notification-dot">3</span>
                    </div>
                    <div class="flex items-center">
                        <div class="w-8 h-8 bg-white rounded-full flex items-center justify-center mr-2">
                            <span
                                class="text-red-600 font-bold"><?php echo strtoupper(substr($user_name, 0, 1)); ?></span>
                        </div>
                        <span><?php echo $user_name; ?></span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Dashboard Content -->
        <div class="p-6">
            <!-- Stats Overview -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="stat-card bg-white p-6 rounded-lg shadow-md border-l-4 border-blue-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <h3 class="text-2xl font-bold"><?php echo $events_count; ?></h3>
                            <p class="text-gray-600">Total Events</p>
                        </div>
                        <div class="bg-blue-100 p-3 rounded-full">
                            <i class="fas fa-calendar text-blue-500 text-xl"></i>
                        </div>
                    </div>
                    <p class="text-sm text-gray-500 mt-2"><span class="text-green-500">+3</span> from last week</p>
                </div>

                <div class="stat-card bg-white p-6 rounded-lg shadow-md border-l-4 border-yellow-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <h3 class="text-2xl font-bold"><?php echo $pending_events; ?></h3>
                            <p class="text-gray-600">Pending Events</p>
                        </div>
                        <div class="bg-yellow-100 p-3 rounded-full">
                            <i class="fas fa-clock text-yellow-500 text-xl"></i>
                        </div>
                    </div>
                    <p class="text-sm text-gray-500 mt-2">Needs attention</p>
                </div>

                <div class="stat-card bg-white p-6 rounded-lg shadow-md border-l-4 border-green-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <h3 class="text-2xl font-bold"><?php echo $inventory_items; ?></h3>
                            <p class="text-gray-600">Inventory Items</p>
                        </div>
                        <div class="bg-green-100 p-3 rounded-full">
                            <i class="fas fa-warehouse text-green-500 text-xl"></i>
                        </div>
                    </div>
                    <p class="text-sm text-gray-500 mt-2">In stock</p>
                </div>

                <div class="stat-card bg-white p-6 rounded-lg shadow-md border-l-4 border-red-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <h3 class="text-2xl font-bold"><?php echo $low_stock; ?></h3>
                            <p class="text-gray-600">Low Stock Items</p>
                        </div>
                        <div class="bg-red-100 p-3 rounded-full">
                            <i class="fas fa-exclamation-triangle text-red-500 text-xl"></i>
                        </div>
                    </div>
                    <p class="text-sm text-gray-500 mt-2">Needs restocking</p>
                </div>
            </div>

            <!-- Charts and Main Content -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left Column -->
                <div class="lg:col-span-2">
                    <!-- Upcoming Events -->
                    <div class="bg-white p-6 rounded-lg shadow-md mb-6">
                        <div class="flex justify-between items-center mb-6">
                            <h2 class="text-xl font-bold">Upcoming Events</h2>
                            <a href="events.php" class="text-red-600 hover:text-red-800 text-sm">View All</a>
                        </div>

                        <div class="space-y-4">
                            <?php while ($event = $upcoming_events->fetch_assoc()): ?>
                                <div class="event-card bg-white p-4 rounded-lg border shadow-sm">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <h3 class="font-semibold"><?php echo $event['event_name']; ?></h3>
                                            <p class="text-gray-600 text-sm">
                                                <?php echo date('M j, Y', strtotime($event['event_date'])); ?> at
                                                <?php echo date('g:i A', strtotime($event['event_time'])); ?>
                                            </p>
                                            <p class="text-gray-600 text-sm"><?php echo $event['guests']; ?> guests •
                                                <?php echo $event['location']; ?>
                                            </p>
                                        </div>
                                        <span
                                            class="px-3 py-1 rounded-full text-xs 
                                        <?php echo $event['status'] == 'confirmed' ? 'bg-green-100 text-green-800' : ''; ?>
                                        <?php echo $event['status'] == 'pending' ? 'bg-yellow-100 text-yellow-800' : ''; ?>
                                        <?php echo $event['status'] == 'cancelled' ? 'bg-red-100 text-red-800' : ''; ?>">
                                            <?php echo ucfirst($event['status']); ?>
                                        </span>
                                    </div>
                                    <div class="flex justify-between items-center mt-4">
                                        <div class="flex space-x-2">
                                            <button
                                                class="text-xs bg-gray-100 hover:bg-gray-200 py-1 px-2 rounded">Details</button>
                                            <button
                                                class="text-xs bg-gray-100 hover:bg-gray-200 py-1 px-2 rounded">Edit</button>
                                        </div>
                                        <a href="#" class="text-red-600 text-sm">View Details</a>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>

                <!-- Right Column -->
                <div>
                    <!-- Inventory Alerts -->
                    <div class="bg-white p-6 rounded-lg shadow-md mb-6">
                        <div class="flex justify-between items-center mb-6">
                            <h2 class="text-xl font-bold">Inventory Alerts</h2>
                            <a href="inventory.php" class="text-red-600 hover:text-red-800 text-sm">View All</a>
                        </div>

                        <div class="space-y-4">
                            <?php while ($item = $inventory_alerts->fetch_assoc()):
                                $percentage = ($item['quantity'] / $item['min_stock_level']) * 100;
                                $statusClass = $percentage <= 50 ? 'inventory-danger' : 'inventory-warning';
                                ?>
                                <div
                                    class="inventory-item bg-white p-4 rounded-lg border shadow-sm <?php echo $statusClass; ?>">
                                    <div class="flex justify-between items-start mb-2">
                                        <h3 class="font-semibold"><?php echo $item['item_name']; ?></h3>
                                        <span
                                            class="text-xs font-semibold <?php echo $percentage <= 50 ? 'text-red-600' : 'text-yellow-600'; ?>">
                                            <?php echo $item['quantity'] . ' ' . $item['unit']; ?> left
                                        </span>
                                    </div>
                                    <p class="text-gray-600 text-sm mb-2">Min:
                                        <?php echo $item['min_stock_level'] . ' ' . $item['unit']; ?>
                                    </p>
                                    <div class="progress-bar">
                                        <div class="progress-fill <?php echo $percentage <= 50 ? 'bg-red-500' : 'bg-yellow-500'; ?>"
                                            style="width: <?php echo min($percentage, 100); ?>%"></div>
                                    </div>
                                    <div class="flex justify-between items-center mt-2">
                                        <span class="text-xs text-gray-500">Last restocked:
                                            <?php echo $item['last_restocked']; ?></span>
                                        <button
                                            class="text-xs bg-red-100 hover:bg-red-200 text-red-600 py-1 px-2 rounded">Reorder</button>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="bg-white p-6 rounded-lg shadow-md">
                        <h2 class="text-xl font-bold mb-6">Recent Activity</h2>

                        <div class="space-y-4">
                            <div class="flex items-start">
                                <div class="bg-green-100 p-2 rounded-full mr-3">
                                    <i class="fas fa-check-circle text-green-500"></i>
                                </div>
                                <div>
                                    <p class="font-medium">New booking confirmed</p>
                                    <p class="text-gray-600 text-sm">Corporate Lunch • 50 guests</p>
                                    <p class="text-gray-500 text-xs">2 hours ago</p>
                                </div>
                            </div>

                            <div class="flex items-start">
                                <div class="bg-blue-100 p-2 rounded-full mr-3">
                                    <i class="fas fa-shopping-cart text-blue-500"></i>
                                </div>
                                <div>
                                    <p class="font-medium">Inventory updated</p>
                                    <p class="text-gray-600 text-sm">Added 20kg of rice</p>
                                    <p class="text-gray-500 text-xs">Yesterday</p>
                                </div>
                            </div>

                            <div class="flex items-start">
                                <div class="bg-yellow-100 p-2 rounded-full mr-3">
                                    <i class="fas fa-exclamation-triangle text-yellow-500"></i>
                                </div>
                                <div>
                                    <p class="font-medium">Low stock alert</p>
                                    <p class="text-gray-600 text-sm">Chicken breast running low</p>
                                    <p class="text-gray-500 text-xs">2 days ago</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Toggle sidebar on mobile
        document.querySelector('.menu-toggle').addEventListener('click', function () {
            document.querySelector('.sidebar').classList.toggle('active');
            document.querySelector('.overlay').classList.toggle('active');
        });

        // Close sidebar when clicking outside on mobile
        document.querySelector('.overlay').addEventListener('click', function () {
            document.querySelector('.sidebar').classList.remove('active');
            this.classList.remove('active');
        });

        // Sample chart data
        document.addEventListener('DOMContentLoaded', function () {
            // This would be replaced with actual data from PHP
            console.log('Dashboard loaded');
        });

    </script>
</body>

</html>