<?php
include '../auth_check.php';
include '../connection.php';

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


?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CaterLink - Inventory Management</title>
    <link rel="stylesheet" href="css/inventory.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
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
                <h1 class="text-2xl font-bold">Inventory Management</h1>
                <div class="flex items-center">
                    <div class="relative mr-4">
                        <i class="fas fa-bell text-xl"></i>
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

        <!-- Inventory Content -->
        <div class="p-6">
            <?php echo $action_message; ?>

            <!-- Stats Overview -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
                <?php
                $total_items = $conn->query("SELECT COUNT(*) as count FROM inventory")->fetch_assoc()['count'];
                $low_stock = $conn->query("SELECT COUNT(*) as count FROM inventory WHERE quantity <= min_stock_level")->fetch_assoc()['count'];
                $total_value = $conn->query("SELECT SUM(quantity * cost_per_unit) as value FROM inventory")->fetch_assoc()['value'];
                $categories_count = $conn->query("SELECT COUNT(DISTINCT category) as count FROM inventory")->fetch_assoc()['count'];
                ?>

                <div class="stats-card bg-white p-6 rounded-lg shadow-md border-l-4 border-blue-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <h3 class="text-2xl font-bold"><?php echo $total_items; ?></h3>
                            <p class="text-gray-600">Total Items</p>
                        </div>
                        <div class="bg-blue-100 p-3 rounded-full">
                            <i class="fas fa-boxes text-blue-500 text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="stats-card bg-white p-6 rounded-lg shadow-md border-l-4 border-red-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <h3 class="text-2xl font-bold"><?php echo $low_stock; ?></h3>
                            <p class="text-gray-600">Low Stock Items</p>
                        </div>
                        <div class="bg-red-100 p-3 rounded-full">
                            <i class="fas fa-exclamation-triangle text-red-500 text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="stats-card bg-white p-6 rounded-lg shadow-md border-l-4 border-green-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <h3 class="text-2xl font-bold">$<?php echo number_format($total_value, 2); ?></h3>
                            <p class="text-gray-600">Total Value</p>
                        </div>
                        <div class="bg-green-100 p-3 rounded-full">
                            <i class="fas fa-dollar-sign text-green-500 text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="stats-card bg-white p-6 rounded-lg shadow-md border-l-4 border-purple-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <h3 class="text-2xl font-bold"><?php echo $categories_count; ?></h3>
                            <p class="text-gray-600">Categories</p>
                        </div>
                        <div class="bg-purple-100 p-3 rounded-full">
                            <i class="fas fa-tags text-purple-500 text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Bar -->
            <div class="bg-white p-4 rounded-lg shadow-md mb-6">
                <div
                    class="flex flex-col md:flex-row justify-between items-start md:items-center space-y-4 md:space-y-0">
                    <div>
                        <h2 class="text-xl font-bold">Inventory Items</h2>
                        <p class="text-gray-600">Manage your catering inventory</p>
                    </div>
                    <button class="btn-primary text-white px-4 py-2 rounded-md flex items-center"
                        onclick="openModal('addItemModal')">
                        <i class="fas fa-plus-circle mr-2"></i> Add New Item
                    </button>
                </div>

                <!-- Filters -->
                <div class="mt-4 grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                        <form method="GET" class="flex">
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
                                placeholder="Search inventory..." class="form-input flex-1 rounded-r-none">
                            <button type="submit" class="bg-gray-200 px-3 rounded-r-md hover:bg-gray-300">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                        <form method="GET">
                            <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                            <input type="hidden" name="stock" value="<?php echo htmlspecialchars($filter_stock); ?>">
                            <select name="category" onchange="this.form.submit()" class="form-input w-full">
                                <option value="all" <?php echo $filter_category === 'all' ? 'selected' : ''; ?>>All
                                    Categories</option>
                                <?php while ($category = $categories_result->fetch_assoc()): ?>
                                    <option value="<?php echo $category['category']; ?>" <?php echo $filter_category === $category['category'] ? 'selected' : ''; ?>>
                                        <?php echo ucfirst($category['category']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </form>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Stock Level</label>
                        <form method="GET">
                            <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                            <input type="hidden" name="category"
                                value="<?php echo htmlspecialchars($filter_category); ?>">
                            <select name="stock" onchange="this.form.submit()" class="form-input w-full">
                                <option value="all" <?php echo $filter_stock === 'all' ? 'selected' : ''; ?>>All Stock
                                    Levels</option>
                                <option value="low" <?php echo $filter_stock === 'low' ? 'selected' : ''; ?>>Low Stock
                                </option>
                                <option value="adequate" <?php echo $filter_stock === 'adequate' ? 'selected' : ''; ?>>
                                    Adequate Stock</option>
                                <option value="good" <?php echo $filter_stock === 'good' ? 'selected' : ''; ?>>Good Stock
                                </option>
                            </select>
                        </form>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Actions</label>
                        <div class="flex space-x-2">
                            <a href="inventory.php"
                                class="bg-gray-200 hover:bg-gray-300 px-3 py-2 rounded-md text-sm">Clear Filters</a>
                            <button class="bg-gray-200 hover:bg-gray-300 px-3 py-2 rounded-md text-sm">
                                <i class="fas fa-download mr-1"></i> Export
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Inventory List -->
            <div class="bg-white p-6 rounded-lg shadow-md">
                <?php if ($inventory_result->num_rows > 0): ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th
                                        class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Item</th>
                                    <th
                                        class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Category</th>
                                    <th
                                        class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Stock Level</th>
                                    <th
                                        class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Unit Cost</th>
                                    <th
                                        class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Total Value</th>
                                    <th
                                        class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Supplier</th>
                                    <th
                                        class="px-6 py-3 bg-gray-50 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php while ($item = $inventory_result->fetch_assoc()):
                                    $stock_percentage = ($item['quantity'] / $item['min_stock_level']) * 100;
                                    $stock_class = $stock_percentage <= 100 ? 'stock-low' : ($stock_percentage <= 150 ? 'stock-adequate' : 'stock-good');
                                    $total_value = $item['quantity'] * $item['cost_per_unit'];
                                    ?>
                                    <tr class="inventory-card <?php echo $stock_class; ?>">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="font-medium text-gray-900">
                                                <?php echo htmlspecialchars($item['item_name']); ?>
                                            </div>
                                            <div class="text-sm text-gray-500">
                                                <?php echo $item['quantity'] . ' ' . $item['unit']; ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 py-1 text-xs font-medium bg-gray-100 text-gray-800 rounded-full">
                                                <?php echo ucfirst($item['category']); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-medium text-gray-900">
                                                <?php echo $item['quantity'] . ' ' . $item['unit']; ?>
                                            </div>
                                            <div class="mt-1 stock-indicator">
                                                <div class="stock-fill"></div>
                                            </div>
                                            <div class="text-xs text-gray-500 mt-1">
                                                Min: <?php echo $item['min_stock_level'] . ' ' . $item['unit']; ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            $<?php echo number_format($item['cost_per_unit'], 2); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            $<?php echo number_format($total_value, 2); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <?php echo htmlspecialchars($item['supplier']); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <div class="flex justify-end space-x-2">
                                                <button class="text-blue-600 hover:text-blue-900"
                                                    onclick="openStockModal(<?php echo $item['id']; ?>, '<?php echo $item['item_name']; ?>', '<?php echo $item['unit']; ?>')">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="text-yellow-600 hover:text-yellow-900"
                                                    onclick="openEditModal(<?php echo $item['id']; ?>)">
                                                    <i class="fas fa-pen"></i>
                                                </button>
                                                <a href="inventory.php?delete=<?php echo $item['id']; ?>"
                                                    class="text-red-600 hover:text-red-900"
                                                    onclick="return confirm('Are you sure you want to delete this item?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-8">
                        <i class="fas fa-box-open text-4xl text-gray-300 mb-3"></i>
                        <h3 class="text-lg font-medium text-gray-700">No inventory items found</h3>
                        <p class="text-gray-500 mt-1">Get started by adding your first inventory item.</p>
                        <button class="btn-primary text-white px-4 py-2 rounded-md mt-4 inline-flex items-center"
                            onclick="openModal('addItemModal')">
                            <i class="fas fa-plus-circle mr-2"></i> Add Item
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Add Item Modal -->
    <div class="modal" id="addItemModal">
        <div class="modal-content">
            <div class="p-4 border-b">
                <h3 class="text-lg font-medium">Add New Inventory Item</h3>
            </div>
            <form method="POST" class="p-4 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Item Name</label>
                    <input type="text" name="item_name" required class="form-input w-full"
                        placeholder="e.g., Rice, Chicken Breast, Olive Oil">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                        <select name="category" class="form-input w-full">
                            <option value="grains">Grains</option>
                            <option value="meat">Meat</option>
                            <option value="vegetables">Vegetables</option>
                            <option value="condiments">Condiments</option>
                            <option value="dairy">Dairy</option>
                            <option value="beverages">Beverages</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Unit</label>
                        <select name="unit" class="form-input w-full">
                            <option value="kg">Kilogram (kg)</option>
                            <option value="g">Gram (g)</option>
                            <option value="lb">Pound (lb)</option>
                            <option value="oz">Ounce (oz)</option>
                            <option value="L">Liter (L)</option>
                            <option value="ml">Milliliter (ml)</option>
                            <option value="unit">Unit</option>
                            <option value="pack">Pack</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Quantity</label>
                        <input type="number" name="quantity" step="0.01" min="0" required class="form-input w-full">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Minimum Stock Level</label>
                        <input type="number" name="min_stock" step="0.01" min="0" required class="form-input w-full">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Cost Per Unit</label>
                        <input type="number" name="cost_per_unit" step="0.01" min="0" required class="form-input w-full"
                            placeholder="0.00">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Supplier</label>
                        <input type="text" name="supplier" class="form-input w-full" placeholder="Supplier name">
                    </div>
                </div>

                <div class="flex justify-end space-x-3 pt-4">
                    <button type="button"
                        class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-100"
                        onclick="closeModal('addItemModal')">
                        Cancel
                    </button>
                    <button type="submit" name="add_item" class="btn-primary text-white px-4 py-2 rounded-md">
                        Add Item
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Item Modal -->
    <div class="modal" id="editItemModal">
        <div class="modal-content">
            <div class="p-4 border-b">
                <h3 class="text-lg font-medium">Edit Inventory Item</h3>
            </div>
            <form method="POST" class="p-4 space-y-4">
                <input type="hidden" name="item_id" id="edit_item_id">

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Item Name</label>
                    <input type="text" name="item_name" id="edit_item_name" required class="form-input w-full">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                        <select name="category" id="edit_item_category" class="form-input w-full">
                            <option value="grains">Grains</option>
                            <option value="meat">Meat</option>
                            <option value="vegetables">Vegetables</option>
                            <option value="condiments">Condiments</option>
                            <option value="dairy">Dairy</option>
                            <option value="beverages">Beverages</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Unit</label>
                        <select name="unit" id="edit_item_unit" class="form-input w-full">
                            <option value="kg">Kilogram (kg)</option>
                            <option value="g">Gram (g)</option>
                            <option value="lb">Pound (lb)</option>
                            <option value="oz">Ounce (oz)</option>
                            <option value="L">Liter (L)</option>
                            <option value="ml">Milliliter (ml)</option>
                            <option value="unit">Unit</option>
                            <option value="pack">Pack</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Quantity</label>
                        <input type="number" name="quantity" id="edit_item_quantity" step="0.01" min="0" required
                            class="form-input w-full">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Minimum Stock Level</label>
                        <input type="number" name="min_stock" id="edit_item_min_stock" step="0.01" min="0" required
                            class="form-input w-full">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Cost Per Unit</label>
                        <input type="number" name="cost_per_unit" id="edit_item_cost" step="0.01" min="0" required
                            class="form-input w-full">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Supplier</label>
                        <input type="text" name="supplier" id="edit_item_supplier" class="form-input w-full">
                    </div>
                </div>

                <div class="flex justify-end space-x-3 pt-4">
                    <button type="button"
                        class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-100"
                        onclick="closeModal('editItemModal')">
                        Cancel
                    </button>
                    <button type="submit" name="update_item" class="btn-primary text-white px-4 py-2 rounded-md">
                        Update Item
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Update Stock Modal -->
    <div class="modal" id="updateStockModal">
        <div class="modal-content">
            <div class="p-4 border-b">
                <h3 class="text-lg font-medium">Update Stock Level</h3>
                <p class="text-sm text-gray-500" id="stockModalItemName">Chicken Breast</p>
            </div>
            <form method="POST" class="p-4 space-y-4">
                <input type="hidden" name="item_id" id="stock_item_id">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Adjustment Type</label>
                        <select name="adjustment_type" class="form-input w-full">
                            <option value="add">Add Stock</option>
                            <option value="subtract">Use Stock</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Quantity</label>
                        <input type="number" name="adjustment" step="0.01" min="0" required class="form-input w-full">
                        <p class="text-xs text-gray-500 mt-1" id="stockModalUnit">Unit: kg</p>
                    </div>
                </div>

                <div class="flex justify-end space-x-3 pt-4">
                    <button type="button"
                        class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-100"
                        onclick="closeModal('updateStockModal')">
                        Cancel
                    </button>
                    <button type="submit" name="update_stock" class="btn-primary text-white px-4 py-2 rounded-md">
                        Update Stock
                    </button>
                </div>
            </form>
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

        // Open update stock modal
        function openStockModal(itemId, itemName, itemUnit) {
            document.getElementById('stock_item_id').value = itemId;
            document.getElementById('stockModalItemName').textContent = itemName;
            document.getElementById('stockModalUnit').textContent = 'Unit: ' + itemUnit;
            openModal('updateStockModal');
        }

        // Open edit item modal
        function openEditModal(itemId) {
            // In a real application, you would fetch item data via AJAX
            // For this example, we'll just open the modal
            document.getElementById('edit_item_id').value = itemId;
            openModal('editItemModal');
        }

        // Sample data for demonstration - in a real app, you would fetch from server
        const sampleItems = {
            1: {
                name: "Chicken Breast",
                category: "meat",
                unit: "kg",
                quantity: 25,
                min_stock: 5,
                cost: 8.75,
                supplier: "Meat Distributors"
            },
            2: {
                name: "Rice",
                category: "grains",
                unit: "kg",
                quantity: 50,
                min_stock: 10,
                cost: 2.50,
                supplier: "Local Supplier"
            }
        };

        // Populate edit form with item data (simulated)
        document.getElementById('editItemModal').addEventListener('click', function () {
            const itemId = document.getElementById('edit_item_id').value;
            if (sampleItems[itemId]) {
                const item = sampleItems[itemId];
                document.getElementById('edit_item_name').value = item.name;
                document.getElementById('edit_item_category').value = item.category;
                document.getElementById('edit_item_unit').value = item.unit;
                document.getElementById('edit_item_quantity').value = item.quantity;
                document.getElementById('edit_item_min_stock').value = item.min_stock;
                document.getElementById('edit_item_cost').value = item.cost;
                document.getElementById('edit_item_supplier').value = item.supplier;
            }
        });
    </script>
</body>

</html>