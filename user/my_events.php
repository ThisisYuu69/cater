<?php
include '../auth_check.php';
include '../connection.php';

// Get events for current user with filters
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Check if food_packages table exists
$food_packages_table_exists = false;
$table_check = $conn->query("SHOW TABLES LIKE 'food_packages'");
if ($table_check->num_rows > 0) {
    $food_packages_table_exists = true;
}

// Build the query based on table existence
if ($food_packages_table_exists) {
    $sql = "SELECT e.*, fp.name as package_name, fp.price_per_guest 
            FROM events e 
            LEFT JOIN food_packages fp ON e.id = fp.id 
            WHERE e.user_id = $user_id";
} else {
    $sql = "SELECT * FROM events WHERE user_id = $user_id";
}

if (!empty($search)) {
    $sql .= " AND (e.event_name LIKE '%$search%' OR e.location LIKE '%$search%')";
}

if ($filter_status !== 'all') {
    $sql .= " AND e.status = '$filter_status'";
}

$sql .= " ORDER BY e.event_date DESC, e.created_at DESC";

$events_result = $conn->query($sql);

// Get stats for user dashboard
$total_events = $conn->query("SELECT COUNT(*) as count FROM events WHERE user_id = $user_id")->fetch_assoc()['count'];
$pending_events = $conn->query("SELECT COUNT(*) as count FROM events WHERE user_id = $user_id AND status = 'pending'")->fetch_assoc()['count'];
$confirmed_events = $conn->query("SELECT COUNT(*) as count FROM events WHERE user_id = $user_id AND status = 'confirmed'")->fetch_assoc()['count'];
$rejected_events = $conn->query("SELECT COUNT(*) as count FROM events WHERE user_id = $user_id AND status = 'rejected'")->fetch_assoc()['count'];

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CaterLink - My Events</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="css/booking.css">
    <style>
        .package-badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-size: 0.75rem;
            font-weight: 600;
            background-color: #F3F4F6;
            color: #4B5563;
        }
        
        .package-price {
            font-size: 0.7rem;
            color: #6B7280;
            margin-top: 0.25rem;
        }

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-pending {
            background-color: #FEF3C7;
            color: #92400E;
        }

        .status-confirmed {
            background-color: #D1FAE5;
            color: #065F46;
        }

        .status-rejected {
            background-color: #FEE2E2;
            color: #B91C1C;
        }

        @media (max-width: 1024px) {
            .table-responsive {
                display: block;
                width: 100%;
                overflow-x: auto;
            }
        }

        .event-card {
            transition: all 0.3s ease;
            border-left: 4px solid #E53E3E;
        }

        .event-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        .tab-button {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 0.375rem;
            font-size: 0.875rem;
            font-weight: 500;
            color: #6B7280;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .tab-button:hover {
            background-color: #F3F4F6;
            color: #374151;
        }

        .tab-button.active {
            background-color: #E53E3E;
            color: white;
        }

        .tab-button.active:hover {
            background-color: #C53030;
            color: white;
        }
    </style>
</head>

<body class="flex h-screen bg-gray-100">
    <!-- Mobile menu toggle -->
    <button class="menu-toggle fixed top-4 left-4 z-50 md:hidden bg-white p-2 rounded-full shadow-md">
        <i class="fas fa-bars text-red-600"></i>
    </button>

    <!-- Overlay for mobile -->
    <div class="overlay"></div>

    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main content -->
    <div class="main-content flex-1 overflow-auto">
        <!-- Header -->
        <header class="header text-white shadow-md">
            <div class="flex justify-between items-center p-4">
                <h1 class="text-2xl font-bold">My Events</h1>
                <div class="flex items-center">
                    <div class="relative mr-4">
                        <i class="fas fa-bell text-xl"></i>
                        <?php if ($pending_events > 0): ?>
                            <span class="absolute -top-1 -right-1 bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center text-xs">
                                <?php echo $pending_events; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="flex items-center">
                        <div class="w-8 h-8 bg-white rounded-full flex items-center justify-center mr-2">
                            <span class="text-red-600 font-bold"><?php echo strtoupper(substr($user_name, 0, 1)); ?></span>
                        </div>
                        <span><?php echo $user_name; ?></span>
                    </div>
                </div>
            </div>
        </header>

        <!-- User Content -->
        <div class="p-6">
            <!-- Stats Overview -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
                <div class="stats-card bg-white p-6 rounded-lg shadow-md border-l-4 border-blue-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <h3 class="text-2xl font-bold"><?php echo $total_events; ?></h3>
                            <p class="text-gray-600">Total Events</p>
                        </div>
                        <div class="bg-blue-100 p-3 rounded-full">
                            <i class="fas fa-calendar text-blue-500 text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="stats-card bg-white p-6 rounded-lg shadow-md border-l-4 border-yellow-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <h3 class="text-2xl font-bold"><?php echo $pending_events; ?></h3>
                            <p class="text-gray-600">Pending Approval</p>
                        </div>
                        <div class="bg-yellow-100 p-3 rounded-full">
                            <i class="fas fa-clock text-yellow-500 text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="stats-card bg-white p-6 rounded-lg shadow-md border-l-4 border-green-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <h3 class="text-2xl font-bold"><?php echo $confirmed_events; ?></h3>
                            <p class="text-gray-600">Confirmed</p>
                        </div>
                        <div class="bg-green-100 p-3 rounded-full">
                            <i class="fas fa-check-circle text-green-500 text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="stats-card bg-white p-6 rounded-lg shadow-md border-l-4 border-red-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <h3 class="text-2xl font-bold"><?php echo $rejected_events; ?></h3>
                            <p class="text-gray-600">Rejected</p>
                        </div>
                        <div class="bg-red-100 p-3 rounded-full">
                            <i class="fas fa-times-circle text-red-500 text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Bar -->
            <div class="bg-white p-4 rounded-lg shadow-md mb-6">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center space-y-4 md:space-y-0">
                    <div>
                        <h2 class="text-xl font-bold">My Event Bookings</h2>
                        <p class="text-gray-600">View and manage your event bookings</p>
                    </div>
                    <div class="flex space-x-2">
                        <form method="GET" class="flex">
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
                                placeholder="Search events..." class="form-input flex-1 rounded-r-none">
                            <button type="submit" class="bg-gray-200 px-3 rounded-r-md hover:bg-gray-300">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                        <a href="booking.php" class="bg-red-600 text-white px-4 py-2 rounded-md hover:bg-red-700 flex items-center">
                            <i class="fas fa-plus mr-2"></i> New Booking
                        </a>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="flex space-x-2 mt-4 mb-2">
                    <a href="my_events.php?status=all<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
                        class="tab-button <?php echo $filter_status === 'all' ? 'active' : ''; ?>">
                        All Events (<?php echo $total_events; ?>)
                    </a>
                    <a href="my_events.php?status=pending<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
                        class="tab-button <?php echo $filter_status === 'pending' ? 'active' : ''; ?>">
                        Pending (<?php echo $pending_events; ?>)
                    </a>
                    <a href="my_events.php?status=confirmed<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
                        class="tab-button <?php echo $filter_status === 'confirmed' ? 'active' : ''; ?>">
                        Confirmed
                    </a>
                    <a href="my_events.php?status=rejected<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
                        class="tab-button <?php echo $filter_status === 'rejected' ? 'active' : ''; ?>">
                        Rejected
                    </a>
                </div>
            </div>

            <!-- Events List -->
            <div class="bg-white p-6 rounded-lg shadow-md">
                <?php if ($events_result->num_rows > 0): ?>
                    <div class="grid grid-cols-1 gap-4">
                        <?php while ($event = $events_result->fetch_assoc()):
                            $event_date = new DateTime($event['event_date']);
                            
                            // Get package information
                            $package_display = 'No Package';
                            $package_price = '';
                            
                            if ($food_packages_table_exists && !empty($event['package_name'])) {
                                $package_display = htmlspecialchars($event['package_name']);
                                $package_price = !empty($event['price_per_guest']) ? '$' . $event['price_per_guest'] . '/guest' : '';
                            } elseif (!empty($event['package_id'])) {
                                $package_display = 'Package #' . htmlspecialchars($event['package_id']);
                            }
                            
                            // Calculate total cost
                            $total_cost = '';
                            if (!empty($event['price_per_guest']) && !empty($event['guests'])) {
                                $total = $event['price_per_guest'] * $event['guests'];
                                $total_cost = '$' . number_format($total, 2);
                            }
                        ?>
                            <div class="event-card bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                                <div class="flex flex-col md:flex-row justify-between">
                                    <div class="flex-1">
                                        <div class="flex justify-between items-start">
                                            <h3 class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($event['event_name']); ?></h3>
                                            <span class="status-badge status-<?php echo $event['status']; ?>">
                                                <?php echo ucfirst($event['status']); ?>
                                            </span>
                                        </div>
                                        
                                        <div class="mt-2 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                                            <div>
                                                <p class="text-sm text-gray-600">Event Type</p>
                                                <p class="font-medium"><?php echo ucfirst($event['event_type']); ?></p>
                                            </div>
                                            
                                            <div>
                                                <p class="text-sm text-gray-600">Date & Time</p>
                                                <p class="font-medium"><?php echo $event_date->format('M j, Y'); ?> at <?php echo date('g:i A', strtotime($event['event_time'])); ?></p>
                                            </div>
                                            
                                            <div>
                                                <p class="text-sm text-gray-600">Guests</p>
                                                <p class="font-medium"><?php echo $event['guests']; ?> people</p>
                                            </div>
                                            
                                            <div>
                                                <p class="text-sm text-gray-600">Location</p>
                                                <p class="font-medium"><?php echo htmlspecialchars($event['location']); ?></p>
                                            </div>
                                        </div>
                                        
                                        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <p class="text-sm text-gray-600">Food Package</p>
                                                <div class="package-badge">
                                                    <?php echo $package_display; ?>
                                                </div>
                                                <?php if (!empty($package_price)): ?>
                                                    <div class="package-price">
                                                        <?php echo $package_price; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <?php if (!empty($total_cost)): ?>
                                                <div>
                                                    <p class="text-sm text-gray-600">Estimated Total</p>
                                                    <p class="font-semibold text-green-600"><?php echo $total_cost; ?></p>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <?php if (!empty($event['special_requests'])): ?>
                                            <div class="mt-4">
                                                <p class="text-sm text-gray-600">Special Requests</p>
                                                <p class="text-gray-800"><?php echo htmlspecialchars($event['special_requests']); ?></p>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($event['admin_notes'])): ?>
                                            <div class="mt-4 p-3 bg-gray-50 rounded-lg">
                                                <p class="text-sm text-gray-600 font-medium">Admin Notes</p>
                                                <p class="text-gray-800"><?php echo htmlspecialchars($event['admin_notes']); ?></p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="mt-4 md:mt-0 md:ml-4 flex md:flex-col space-x-2 md:space-x-0 md:space-y-2">
                                        <?php if ($event['status'] === 'pending'): ?>
                                            <button class="text-yellow-600 hover:text-yellow-800 text-sm">
                                                <i class="fas fa-clock mr-1"></i> Under Review
                                            </button>
                                        <?php elseif ($event['status'] === 'confirmed'): ?>
                                            <button class="text-green-600 hover:text-green-800 text-sm">
                                                <i class="fas fa-check-circle mr-1"></i> Confirmed
                                            </button>
                                        <?php elseif ($event['status'] === 'rejected'): ?>
                                            <button class="text-red-600 hover:text-red-800 text-sm">
                                                <i class="fas fa-times-circle mr-1"></i> Contact Support
                                            </button>
                                        <?php endif; ?>
                                        
                                        <div class="text-xs text-gray-500 mt-2">
                                            Submitted: <?php echo date('M j, Y', strtotime($event['created_at'])); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-12">
                        <div class="bg-gray-100 rounded-full w-20 h-20 flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-calendar-plus text-3xl text-gray-400"></i>
                        </div>
                        <h3 class="text-lg font-medium text-gray-700">No events found</h3>
                        <p class="text-gray-500 mt-2">
                            <?php if ($filter_status === 'all'): ?>
                                You haven't booked any events yet.
                            <?php else: ?>
                                You don't have any <?php echo $filter_status; ?> events.
                            <?php endif; ?>
                        </p>
                        <div class="mt-6">
                            <a href="booking.php" class="btn-primary text-white px-6 py-2 rounded-md inline-flex items-center">
                                <i class="fas fa-plus mr-2"></i> Book Your First Event
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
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
    </script>
</body>

</html>