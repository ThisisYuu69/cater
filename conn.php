<?php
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


// INVENTORY
// Handle inventory actions (create, update, delete)
$action_message = "";
if (isset($_POST['add_item'])) {
    $item_name = trim($_POST['item_name']);
    $category = $_POST['category'];
    $quantity = (float) $_POST['quantity'];
    $unit = $_POST['unit'];
    $min_stock = (float) $_POST['min_stock'];
    $cost_per_unit = (float) $_POST['cost_per_unit'];
    $supplier = trim($_POST['supplier']);

    $sql = "INSERT INTO inventory (item_name, category, quantity, unit, min_stock_level, cost_per_unit, supplier, last_restocked) 
            VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE())";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssdsdds", $item_name, $category, $quantity, $unit, $min_stock, $cost_per_unit, $supplier);

    if ($stmt->execute()) {
        $action_message = "<div class='alert-success p-3 rounded-md mb-4'>Inventory item added successfully!</div>";
    } else {
        $action_message = "<div class='alert-error p-3 rounded-md mb-4'>Error adding item: " . $stmt->error . "</div>";
    }
    $stmt->close();
}

if (isset($_POST['update_item'])) {
    $item_id = (int) $_POST['item_id'];
    $item_name = trim($_POST['item_name']);
    $category = $_POST['category'];
    $quantity = (float) $_POST['quantity'];
    $unit = $_POST['unit'];
    $min_stock = (float) $_POST['min_stock'];
    $cost_per_unit = (float) $_POST['cost_per_unit'];
    $supplier = trim($_POST['supplier']);

    $sql = "UPDATE inventory SET item_name=?, category=?, quantity=?, unit=?, min_stock_level=?, cost_per_unit=?, supplier=? 
            WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssdsddsi", $item_name, $category, $quantity, $unit, $min_stock, $cost_per_unit, $supplier, $item_id);

    if ($stmt->execute()) {
        $action_message = "<div class='alert-success p-3 rounded-md mb-4'>Inventory item updated successfully!</div>";
    } else {
        $action_message = "<div class='alert-error p-3 rounded-md mb-4'>Error updating item: " . $stmt->error . "</div>";
    }
    $stmt->close();
}

if (isset($_POST['update_stock'])) {
    $item_id = (int) $_POST['item_id'];
    $adjustment = (float) $_POST['adjustment'];
    $adjustment_type = $_POST['adjustment_type'];

    // Get current quantity
    $current_sql = "SELECT quantity FROM inventory WHERE id = ?";
    $current_stmt = $conn->prepare($current_sql);
    $current_stmt->bind_param("i", $item_id);
    $current_stmt->execute();
    $current_result = $current_stmt->get_result();
    $current_data = $current_result->fetch_assoc();
    $current_quantity = $current_data['quantity'];
    $current_stmt->close();

    // Calculate new quantity
    if ($adjustment_type === 'add') {
        $new_quantity = $current_quantity + $adjustment;
    } else {
        $new_quantity = $current_quantity - $adjustment;
        if ($new_quantity < 0)
            $new_quantity = 0;
    }

    // Update quantity
    $sql = "UPDATE inventory SET quantity = ?, last_restocked = CURDATE() WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("di", $new_quantity, $item_id);

    if ($stmt->execute()) {
        $action_message = "<div class='alert-success p-3 rounded-md mb-4'>Stock level updated successfully!</div>";
    } else {
        $action_message = "<div class='alert-error p-3 rounded-md mb-4'>Error updating stock: " . $stmt->error . "</div>";
    }
    $stmt->close();
}

if (isset($_GET['delete'])) {
    $item_id = (int) $_GET['delete'];

    $sql = "DELETE FROM inventory WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $item_id);

    if ($stmt->execute()) {
        $action_message = "<div class='alert-success p-3 rounded-md mb-4'>Inventory item deleted successfully!</div>";
    } else {
        $action_message = "<div class='alert-error p-3 rounded-md mb-4'>Error deleting item: " . $stmt->error . "</div>";
    }
    $stmt->close();
}

// Get inventory with filters
$filter_category = isset($_GET['category']) ? $_GET['category'] : 'all';
$filter_stock = isset($_GET['stock']) ? $_GET['stock'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$sql = "SELECT * FROM inventory WHERE 1=1";

if (!empty($search)) {
    $sql .= " AND (item_name LIKE '%$search%' OR supplier LIKE '%$search%')";
}

if ($filter_category !== 'all') {
    $sql .= " AND category = '$filter_category'";
}

if ($filter_stock !== 'all') {
    if ($filter_stock === 'low') {
        $sql .= " AND quantity <= min_stock_level";
    } elseif ($filter_stock === 'adequate') {
        $sql .= " AND quantity > min_stock_level AND quantity <= min_stock_level * 1.5";
    } elseif ($filter_stock === 'good') {
        $sql .= " AND quantity > min_stock_level * 1.5";
    }
}

$sql .= " ORDER BY item_name ASC";

$inventory_result = $conn->query($sql);

// Get categories for filter
$categories_result = $conn->query("SELECT DISTINCT category FROM inventory WHERE category IS NOT NULL ORDER BY category");

// Get low stock count for sidebar
$low_stock_count = $conn->query("SELECT COUNT(*) as count FROM inventory WHERE quantity <= min_stock_level")->fetch_assoc()['count'];


// BOOKING
// Handle quick booking
$action_message = "";
if (isset($_POST['quick_book'])) {
    $event_type = $_POST['event_type'];

    // Generate a default event name based on type and date
    $event_name = ucfirst($event_type) . " Event - " . date('M j, Y');
    $event_date = date('Y-m-d', strtotime('+7 days')); // Default to one week from now
    $event_time = "18:00:00"; // Default time
    $guests = 50; // Default guest count
    $location = "Venue to be determined";

    $sql = "INSERT INTO events (user_id, event_name, event_type, event_date, event_time, guests, location, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issssis", $user_id, $event_name, $event_type, $event_date, $event_time, $guests, $location);

    if ($stmt->execute()) {
        $action_message = "<div class='alert-success p-3 rounded-md mb-4'>Booking request submitted! Status: Pending Admin Approval</div>";
    } else {
        $action_message = "<div class='alert-error p-3 rounded-md mb-4'>Error creating booking: " . $stmt->error . "</div>";
    }
    $stmt->close();
}

// Handle admin approval
if (isset($_POST['approve_booking'])) {
    $booking_id = (int) $_POST['booking_id'];
    $status = $_POST['status'];

    $sql = "UPDATE events SET status = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $status, $booking_id);

    if ($stmt->execute()) {
        $action_message = "<div class='alert-success p-3 rounded-md mb-4'>Booking $status successfully!</div>";
    } else {
        $action_message = "<div class='alert-error p-3 rounded-md mb-4'>Error updating booking: " . $stmt->error . "</div>";
    }
    $stmt->close();
}

// Get events with filters
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$sql = "SELECT * FROM events WHERE user_id = $user_id";

if (!empty($search)) {
    $sql .= " AND (event_name LIKE '%$search%' OR location LIKE '%$search%')";
}

if ($filter_status !== 'all') {
    $sql .= " AND status = '$filter_status'";
}

$sql .= " ORDER BY event_date DESC, event_time DESC";

$events_result = $conn->query($sql);

// Get all events for admin view
$is_admin = ($_SESSION['user_role'] ?? 'user') === 'admin';
if ($is_admin) {
    $admin_events_sql = "SELECT e.*, u.name as user_name FROM events e 
                         LEFT JOIN users u ON e.user_id = u.id 
                         WHERE e.status = 'pending'
                         ORDER BY e.created_at DESC";
    $admin_events_result = $conn->query($admin_events_sql);
}


?>