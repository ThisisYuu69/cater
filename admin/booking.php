<?php
include '../auth_check.php';
include '../connection.php';
include '../conn.php';

// Check if user is admin (for backward compatibility)
$is_admin = false;
$user_check = $conn->query("SELECT * FROM users WHERE id = $user_id");
if ($user_check->num_rows > 0) {
    $user_data = $user_check->fetch_assoc();
    $is_admin = (isset($user_data['role']) && $user_data['role'] === 'admin') || $user_data['email'] === 'admin@gmail.com';
}

if (!$is_admin) {
    header("Location: dashboard.php");
    exit();
}

// Handle booking approval/rejection
$action_message = "";
if (isset($_POST['update_booking'])) {
    $booking_id = (int) $_POST['booking_id'];
    $status = $_POST['status'];
    $admin_notes = trim($_POST['admin_notes'] ?? '');

    // Check if the admin_notes column exists
    $column_check = $conn->query("SHOW COLUMNS FROM events LIKE 'admin_notes'");
    if ($column_check->num_rows > 0) {
        $sql = "UPDATE events SET status = ?, admin_notes = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssii", $status, $admin_notes, $user_id, $booking_id);
    } else {
        // Fallback if column doesn't exist
        $sql = "UPDATE events SET status = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $status, $booking_id);
    }

    if ($stmt->execute()) {
        $action_message = "<div class='alert-success p-3 rounded-md mb-4'>Booking has been {$status}!</div>";
    } else {
        $action_message = "<div class='alert-error p-3 rounded-md mb-4'>Error updating booking: " . $stmt->error . "</div>";
    }
    $stmt->close();
}

// Handle filters and search
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'pending';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Check if food_packages table exists
$food_packages_table_exists = false;
$table_check = $conn->query("SHOW TABLES LIKE 'food_packages'");
if ($table_check->num_rows > 0) {
    $food_packages_table_exists = true;
}

// Get bookings for admin
// Check if customer_name column exists
$column_check = $conn->query("SHOW COLUMNS FROM events LIKE 'customer_name'");
if ($column_check->num_rows > 0) {
    if ($food_packages_table_exists) {
        $sql = "SELECT e.*, u.name as customer_name, u.email as customer_email, fp.name as package_name, fp.price_per_guest
                FROM events e 
                LEFT JOIN users u ON e.user_id = u.id 
                LEFT JOIN food_packages fp ON e.id = fp.id 
                WHERE 1=1";
    } else {
        $sql = "SELECT e.*, u.name as customer_name, u.email as customer_email, e.id
                FROM events e 
                LEFT JOIN users u ON e.user_id = u.id 
                WHERE 1=1";
    }
} else {
    if ($food_packages_table_exists) {
        $sql = "SELECT e.*, u.name as customer_name, u.email as customer_email, fp.name as package_name, fp.price_per_guest
                FROM events e 
                LEFT JOIN users u ON e.user_id = u.id 
                LEFT JOIN food_packages fp ON e.id = fp.id 
                WHERE 1=1";
    } else {
        $sql = "SELECT e.*, u.name as customer_name, u.email as customer_email, e.id
                FROM events e 
                LEFT JOIN users u ON e.user_id = u.id 
                WHERE 1=1";
    }
}

if (!empty($search)) {
    if ($food_packages_table_exists) {
        $sql .= " AND (e.event_name LIKE '%$search%' OR e.location LIKE '%$search%' OR u.name LIKE '%$search%' OR fp.name LIKE '%$search%')";
    } else {
        $sql .= " AND (e.event_name LIKE '%$search%' OR e.location LIKE '%$search%' OR u.name LIKE '%$search%')";
    }
}

if ($filter_status !== 'all') {
    $sql .= " AND e.status = '$filter_status'";
}

$sql .= " ORDER BY e.event_date DESC, e.created_at DESC";

$bookings_result = $conn->query($sql);

// Get stats for admin dashboard
$total_bookings = $conn->query("SELECT COUNT(*) as count FROM events")->fetch_assoc()['count'];
$pending_bookings = $conn->query("SELECT COUNT(*) as count FROM events WHERE status = 'pending'")->fetch_assoc()['count'];
$confirmed_bookings = $conn->query("SELECT COUNT(*) as count FROM events WHERE status = 'confirmed'")->fetch_assoc()['count'];
$rejected_bookings = $conn->query("SELECT COUNT(*) as count FROM events WHERE status = 'rejected'")->fetch_assoc()['count'];

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Caterlink - Booking Request</title>
    <link rel="stylesheet" href="css/booking.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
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

        @media (max-width: 1024px) {
            .table-responsive {
                display: block;
                width: 100%;
                overflow-x: auto;
            }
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
                <h1 class="text-2xl font-bold">Booking Management</h1>
                <div class="flex items-center">
                    <div class="relative mr-4">
                        <i class="fas fa-bell text-xl"></i>
                        <?php if ($pending_bookings > 0): ?>
                            <span
                                class="absolute -top-1 -right-1 bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center text-xs">
                                <?php echo $pending_bookings; ?>
                            </span>
                        <?php endif; ?>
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

        <!-- Admin Content -->
        <div class="p-6">
            <?php echo $action_message; ?>

            <?php if (!$food_packages_table_exists): ?>
                <div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-4 mb-6" role="alert">
                    <p class="font-bold">Note</p>
                    <p>Food packages table doesn't exist yet. Showing package IDs instead of names.</p>
                </div>
            <?php endif; ?>

            <!-- Stats Overview -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
                <div class="stats-card bg-white p-6 rounded-lg shadow-md border-l-4 border-blue-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <h3 class="text-2xl font-bold"><?php echo $total_bookings; ?></h3>
                            <p class="text-gray-600">Total Bookings</p>
                        </div>
                        <div class="bg-blue-100 p-3 rounded-full">
                            <i class="fas fa-calendar text-blue-500 text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="stats-card bg-white p-6 rounded-lg shadow-md border-l-4 border-yellow-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <h3 class="text-2xl font-bold"><?php echo $pending_bookings; ?></h3>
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
                            <h3 class="text-2xl font-bold"><?php echo $confirmed_bookings; ?></h3>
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
                            <h3 class="text-2xl font-bold"><?php echo $rejected_bookings; ?></h3>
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
                <div
                    class="flex flex-col md:flex-row justify-between items-start md:items-center space-y-4 md:space-y-0">
                    <div>
                        <h2 class="text-xl font-bold">Booking Requests</h2>
                        <p class="text-gray-600">Review and manage event bookings</p>
                    </div>
                    <div class="flex space-x-2">
                        <form method="GET" class="flex">
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
                                placeholder="Search bookings..." class="form-input flex-1 rounded-r-none">
                            <button type="submit" class="bg-gray-200 px-3 rounded-r-md hover:bg-gray-300">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="flex space-x-2 mt-4 mb-2">
                    <a href="booking.php?status=pending<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
                        class="tab-button <?php echo $filter_status === 'pending' ? 'active' : ''; ?>">
                        Pending (<?php echo $pending_bookings; ?>)
                    </a>
                    <a href="booking.php?status=confirmed<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
                        class="tab-button <?php echo $filter_status === 'confirmed' ? 'active' : ''; ?>">
                        Confirmed
                    </a>
                    <a href="booking.php?status=rejected<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
                        class="tab-button <?php echo $filter_status === 'rejected' ? 'active' : ''; ?>">
                        Rejected
                    </a>
                    <a href="booking.php?status=all<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
                        class="tab-button <?php echo $filter_status === 'all' ? 'active' : ''; ?>">
                        All Bookings
                    </a>
                </div>
            </div>

            <!-- Bookings List -->
            <div class="bg-white p-6 rounded-lg shadow-md">
                <?php if ($bookings_result->num_rows > 0): ?>
                    <div class="overflow-x-auto table-responsive">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Event Details</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Customer</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Food Package</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Date & Time</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Status</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php while ($booking = $bookings_result->fetch_assoc()):
                                    $booking_date = new DateTime($booking['event_date']);
                                    // Get package name or ID
                                    $package_display = '';
                                    $package_price = '';

                                    if ($food_packages_table_exists && !empty($booking['package_name'])) {
                                        $package_display = htmlspecialchars($booking['package_name']);
                                        $package_price = !empty($booking['price_per_guest']) ? '₱' . $booking['price_per_guest'] . '/guest' : '';
                                    } elseif (!empty($booking['package_id'])) {
                                        $package_display = 'Package #' . htmlspecialchars($booking['package_id']);
                                    }

                                    // Calculate total cost if we have both price and guest count
                                    $total_cost = '';
                                    if (!empty($booking['price_per_guest']) && !empty($booking['guests'])) {
                                        $total = $booking['price_per_guest'] * $booking['guests'];
                                        $total_cost = '$' . number_format($total, 2);
                                    }
                                    ?>
                                    <tr class="booking-card">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="font-medium text-gray-900">
                                                <?php echo htmlspecialchars($booking['event_name']); ?>
                                            </div>
                                            <div class="text-sm text-gray-500"><?php echo ucfirst($booking['event_type']); ?>
                                            </div>
                                            <div class="text-sm text-gray-500"><?php echo $booking['guests']; ?> guests</div>
                                            <div class="text-sm text-gray-500">
                                                <?php echo htmlspecialchars($booking['location']); ?>
                                            </div>
                                            <?php if (!empty($total_cost)): ?>
                                                <div class="text-sm font-medium text-green-600 mt-1">
                                                    Total: <?php echo $total_cost; ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-medium text-gray-900">
                                                <?php echo htmlspecialchars($booking['customer_name']); ?>
                                            </div>
                                            <div class="text-sm text-gray-500">
                                                <?php echo htmlspecialchars($booking['customer_email']); ?>
                                            </div>
                                            <div class="text-sm text-gray-500">
                                                <?php echo htmlspecialchars($booking['customer_phone'] ?? 'N/A'); ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="package-badge">
                                                <?php echo $package_display; ?>
                                            </div>
                                            <?php if (!empty($package_price)): ?>
                                                <div class="package-price">
                                                    <?php echo $package_price; ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm text-gray-900"><?php echo $booking_date->format('M j, Y'); ?>
                                            </div>
                                            <div class="text-sm text-gray-500">
                                                <?php echo date('g:i A', strtotime($booking['event_time'])); ?>
                                            </div>
                                            <div class="text-xs text-gray-400">
                                                Submitted: <?php echo date('M j, Y', strtotime($booking['created_at'])); ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="status-badge status-<?php echo $booking['status']; ?>">
                                                <?php echo ucfirst($booking['status']); ?>
                                            </span>
                                            <?php if (!empty($booking['admin_notes'])): ?>
                                                <div class="text-xs text-gray-500 mt-1"
                                                    title="<?php echo htmlspecialchars($booking['admin_notes']); ?>">
                                                    <i class="fas fa-sticky-note"></i> Has notes
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <div class="flex space-x-2">
                                                <button class="text-blue-600 hover:text-blue-900"
                                                    onclick="openDetailModal(<?php echo $booking['id']; ?>, '<?php echo addslashes($package_display); ?>', '<?php echo addslashes($package_price); ?>', <?php echo $booking['guests']; ?>, '<?php echo !empty($total_cost) ? addslashes($total_cost) : ''; ?>')">
                                                    <i class="fas fa-eye"></i> View
                                                </button>
                                                <?php if ($booking['status'] === 'pending'): ?>
                                                    <button class="text-green-600 hover:text-green-900"
                                                        onclick="openApproveModal(<?php echo $booking['id']; ?>)">
                                                        <i class="fas fa-check"></i> Approve
                                                    </button>
                                                    <button class="text-red-600 hover:text-red-900"
                                                        onclick="openRejectModal(<?php echo $booking['id']; ?>)">
                                                        <i class="fas fa-times"></i> Reject
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-8">
                        <i class="fas fa-calendar-times text-4xl text-gray-300 mb-3"></i>
                        <h3 class="text-lg font-medium text-gray-700">No bookings found</h3>
                        <p class="text-gray-500 mt-1">
                            <?php echo $filter_status === 'pending' ? 'No pending bookings at the moment.' : 'No bookings match your criteria.'; ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Approve Booking Modal -->
    <div class="modal" id="approveModal">
        <div class="modal-content">
            <div class="p-4 border-b">
                <h3 class="text-lg font-medium">Approve Booking</h3>
            </div>
            <form method="POST" class="p-4 space-y-4">
                <input type="hidden" name="booking_id" id="approve_booking_id">
                <input type="hidden" name="status" value="confirmed">

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Admin Notes (Optional)</label>
                    <textarea name="admin_notes" class="form-input w-full" rows="3"
                        placeholder="Add any notes or instructions for this booking..."></textarea>
                </div>

                <div class="flex justify-end space-x-3 pt-4">
                    <button type="button"
                        class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-100"
                        onclick="closeModal('approveModal')">
                        Cancel
                    </button>
                    <button type="submit" name="update_booking" class="btn-primary text-white px-4 py-2 rounded-md">
                        <i class="fas fa-check mr-1"></i> Confirm Approval
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reject Booking Modal -->
    <div class="modal" id="rejectModal">
        <div class="modal-content">
            <div class="p-4 border-b">
                <h3 class="text-lg font-medium">Reject Booking</h3>
            </div>
            <form method="POST" class="p-4 space-y-4">
                <input type="hidden" name="booking_id" id="reject_booking_id">
                <input type="hidden" name="status" value="rejected">

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Reason for Rejection (Required)</label>
                    <textarea name="admin_notes" class="form-input w-full" rows="3"
                        placeholder="Please provide a reason for rejecting this booking..." required></textarea>
                </div>

                <div class="flex justify-end space-x-3 pt-4">
                    <button type="button"
                        class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-100"
                        onclick="closeModal('rejectModal')">
                        Cancel
                    </button>
                    <button type="submit" name="update_booking"
                        class="bg-red-600 text-white px-4 py-2 rounded-md hover:bg-red-700">
                        <i class="fas fa-times mr-1"></i> Confirm Rejection
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- View Details Modal -->
    <div class="modal" id="detailModal">
        <div class="modal-content">
            <div class="p-4 border-b">
                <h3 class="text-lg font-medium">Booking Details</h3>
            </div>
            <div class="p-4 space-y-4" id="bookingDetails">
                <!-- Details will be loaded via JavaScript -->
            </div>
            <div class="p-4 border-t flex justify-end">
                <button type="button"
                    class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-100"
                    onclick="closeModal('detailModal')">
                    Close
                </button>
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

        // Modal functions
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        // Close modal when clicking outside
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function (e) {
                if (e.target === this) {
                    this.classList.remove('active');
                }
            });
        });

        // Open approve modal
        function openApproveModal(bookingId) {
            document.getElementById('approve_booking_id').value = bookingId;
            openModal('approveModal');
        }

        // Open reject modal
        function openRejectModal(bookingId) {
            document.getElementById('reject_booking_id').value = bookingId;
            openModal('rejectModal');
        }

        // Open detail modal with package information
        function openDetailModal(bookingId, packageName, packagePrice, guests, totalCost) {
            // In a real application, you would fetch booking details via AJAX
            // For this example, we'll just show a placeholder
            document.getElementById('bookingDetails').innerHTML = `
                <div class="animate-pulse">
                    <div class="h-4 bg-gray-200 rounded w-3/4 mb-4"></div>
                    <div class="h-4 bg-gray-200 rounded w-1/2 mb-4"></div>
                    <div class="h-4 bg-gray-200 rounded w-2/3 mb-4"></div>
                    <div class="h-4 bg-gray-200 rounded w-1/3 mb-4"></div>
                </div>
                <p class="text-center text-gray-500">Loading booking details...</p>
            `;
            openModal('detailModal');

            // Simulate loading data
            setTimeout(() => {
                let costDetails = '';
                if (packagePrice && guests) {
                    costDetails = `
                        <div>
                            <h4 class="font-medium text-gray-700">Package Price</h4>
                            <p class="text-gray-900">${packagePrice}</p>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-700">Number of Guests</h4>
                            <p class="text-gray-900">${guests}</p>
                        </div>
                    `;
                }

                if (totalCost) {
                    costDetails += `
                        <div>
                            <h4 class="font-medium text-gray-700">Total Cost</h4>
                            <p class="text-gray-900 font-bold">${totalCost}</p>
                        </div>
                    `;
                }

                document.getElementById('bookingDetails').innerHTML = `
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <h4 class="font-medium text-gray-700">Event Name</h4>
                            <p class="text-gray-900">Sample Event</p>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-700">Event Type</h4>
                            <p class="text-gray-900">Wedding</p>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-700">Food Package</h4>
                            <p class="text-gray-900">${packageName || 'No Package Selected'}</p>
                        </div>
                        ${costDetails}
                        <div>
                            <h4 class="font-medium text-gray-700">Date & Time</h4>
                            <p class="text-gray-900">Jun 15, 2023 at 6:00 PM</p>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-700">Location</h4>
                            <p class="text-gray-900">Grand Hotel, City Center</p>
                        </div>
                        <div class="md:col-span-2">
                            <h4 class="font-medium text-gray-700">Special Requests</h4>
                            <p class="text-gray-900">Vegetarian options required. Need gluten-free options for 5 guests.</p>
                        </div>
                        <div class="md:col-span-2">
                            <h4 class="font-medium text-gray-700">Customer Notes</h4>
                            <p class="text-gray-900">We would like to schedule a tasting session next week.</p>
                        </div>
                    </div>
                `;
            }, 800);
        }
    </script>
</body>

</html>