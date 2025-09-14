<?php
include '../auth_check.php';
include '../connection.php';

// Handle quick booking with customization
$action_message = "";
if (isset($_POST['quick_book'])) {
    $event_type = $_POST['event_type'];
    $event_date = $_POST['event_date'];
    $event_time = $_POST['event_time'];
    $guests = (int) $_POST['guests'];
    $package = $_POST['package'];
    $special_requests = trim($_POST['special_requests'] ?? '');

    // Generate event name
    $event_name = ucfirst($event_type) . " Event - " . date('M j, Y', strtotime($event_date));

    // Default location
    $location = "Venue to be determined";

    $sql = "INSERT INTO events (user_id, event_name, event_type, event_date, event_time, guests, location, special_requests, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issssiss", $user_id, $event_name, $event_type, $event_date, $event_time, $guests, $location, $special_requests);

    if ($stmt->execute()) {
        $action_message = "<div class='alert-success p-3 rounded-md mb-4'>Booking request submitted! Status: Pending Admin Approval</div>";
    } else {
        $action_message = "<div class='alert-error p-3 rounded-md mb-4'>Error creating booking: " . $stmt->error . "</div>";
    }
    $stmt->close();
}

// Get food packages from database
$packages_result = $conn->query("SELECT * FROM food_packages ORDER BY name");
$food_packages = [];
if ($packages_result->num_rows > 0) {
    while ($package = $packages_result->fetch_assoc()) {
        $food_packages[] = $package;
    }
} else {
    // Default packages if none exist in database
    $food_packages = [
        ['id' => 1, 'name' => 'Package A', 'description' => 'Basic Package', 'price_per_guest' => 25.00, 'includes' => 'Main course, drinks, dessert'],
        ['id' => 2, 'name' => 'Package B', 'description' => 'Standard Package', 'price_per_guest' => 35.00, 'includes' => 'Appetizer, main course, drinks, dessert'],
        ['id' => 3, 'name' => 'Package C', 'description' => 'Premium Package', 'price_per_guest' => 50.00, 'includes' => 'Appetizer, main course, sides, drinks, dessert, coffee']
    ];
}

// Get events for current user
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
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CaterLink - Event Booking</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="css/booking.css">
    <style>
        :root {
            --primary: #E53E3E;
            --primary-dark: #C53030;
            --secondary: #FED7D7;
            --accent: #F59E0B;
        }

        .btn-primary {
            background: var(--primary);
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
        }

        .form-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(229, 62, 62, 0.1);
        }

        .package-card {
            border: 2px solid #e5e7eb;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .package-card:hover,
        .package-card.selected {
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .package-card.selected {
            background-color: #FED7D7;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 60;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background-color: white;
            border-radius: 0.5rem;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
        }
    </style>
</head>

<body class="flex h-screen bg-gray-100">
    <!-- Sidebar and header code remains the same -->
    <?php include 'sidebar.php'; ?>

    <!-- Main content -->
    <div class="main-content flex-1 overflow-auto">
        <header class="header text-white shadow-md">
            <!-- Header content remains the same -->
        </header>

        <!-- Booking Content -->
        <div class="p-6">
            <?php echo $action_message; ?>

            <!-- Quick Booking Section -->
            <div class="bg-white p-6 rounded-lg shadow-md mb-6">
                <h2 class="text-xl font-bold mb-4">Custom Event Booking</h2>
                <p class="text-gray-600 mb-6">Customize your event by selecting options below. Our team will contact you
                    to finalize details.</p>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                    <!-- Event type cards -->
                    <div class="event-type-card bg-white p-4 rounded-lg border border-gray-200 shadow-sm text-center cursor-pointer"
                        data-type="wedding">
                        <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-2">
                            <i class="fas fa-ring text-red-500 text-2xl"></i>
                        </div>
                        <h3 class="font-semibold">Wedding</h3>
                        <p class="text-gray-600 text-sm">Elegant catering for your special day</p>
                    </div>

                    <div class="event-type-card bg-white p-4 rounded-lg border border-gray-200 shadow-sm text-center cursor-pointer"
                        data-type="corporate">
                        <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-2">
                            <i class="fas fa-building text-blue-500 text-2xl"></i>
                        </div>
                        <h3 class="font-semibold">Corporate</h3>
                        <p class="text-gray-600 text-sm">Professional catering for business events</p>
                    </div>

                    <div class="event-type-card bg-white p-4 rounded-lg border border-gray-200 shadow-sm text-center cursor-pointer"
                        data-type="birthday">
                        <div class="w-16 h-16 bg-yellow-100 rounded-full flex items-center justify-center mx-auto mb-2">
                            <i class="fas fa-birthday-cake text-yellow-500 text-2xl"></i>
                        </div>
                        <h3 class="font-semibold">Birthday</h3>
                        <p class="text-gray-600 text-sm">Fun catering for birthday celebrations</p>
                    </div>

                    <div class="event-type-card bg-white p-4 rounded-lg border border-gray-200 shadow-sm text-center cursor-pointer"
                        data-type="social">
                        <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-2">
                            <i class="fas fa-users text-green-500 text-2xl"></i>
                        </div>
                        <h3 class="font-semibold">Social Gathering</h3>
                        <p class="text-gray-600 text-sm">Casual catering for social events</p>
                    </div>
                </div>

                <!-- Customization Form (initially hidden) -->
                <div id="customizationForm" class="hidden">
                    <form method="POST" class="space-y-6">
                        <input type="hidden" name="event_type" id="selectedEventType">

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Event Date</label>
                                <input type="date" name="event_date" required class="form-input w-full"
                                    min="<?php echo date('Y-m-d'); ?>">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Event Time</label>
                                <input type="time" name="event_time" required class="form-input w-full">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Number of Guests</label>
                                <input type="number" name="guests" min="1" required class="form-input w-full"
                                    placeholder="50">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Food Package</label>
                                <select name="package" required class="form-input w-full" id="packageSelect">
                                    <option value="">Select a package</option>
                                    <?php foreach ($food_packages as $package): ?>
                                        <option value="<?php echo $package['name']; ?>">
                                            <?php echo $package['name']; ?> -
                                            ₱<?php echo number_format($package['price_per_guest'], 2); ?>/guest
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Package Details -->
                        <div id="packageDetails" class="bg-gray-50 p-4 rounded-lg hidden">
                            <h4 class="font-medium text-gray-700 mb-2">Package Includes:</h4>
                            <p id="packageDescription" class="text-gray-600"></p>
                            <p id="packagePrice" class="font-semibold mt-2"></p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Special Requests</label>
                            <textarea name="special_requests" class="form-input w-full" rows="3"
                                placeholder="Any special requirements or dietary restrictions..."></textarea>
                        </div>

                        <div class="flex justify-end space-x-3">
                            <button type="button" id="cancelCustomization"
                                class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-100">
                                Cancel
                            </button>
                            <button type="submit" name="quick_book" class="btn-primary text-white px-4 py-2 rounded-md">
                                Submit Booking Request
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Package Information Modal -->
                <div class="modal" id="packagesModal">
                    <div class="modal-content">
                        <div class="p-4 border-b">
                            <h3 class="text-lg font-medium">Food Packages</h3>
                        </div>
                        <div class="p-4">
                            <div class="grid grid-cols-1 gap-4">
                                <?php foreach ($food_packages as $package): ?>
                                    <div class="package-card p-4 rounded-lg">
                                        <div class="flex justify-between items-start">
                                            <div>
                                                <h4 class="font-semibold text-lg"><?php echo $package['name']; ?></h4>
                                                <p class="text-gray-600"><?php echo $package['description']; ?></p>
                                                <p class="text-green-600 font-semibold mt-1">
                                                    ₱<?php echo number_format($package['price_per_guest'], 2); ?> per guest
                                                </p>
                                            </div>
                                        </div>
                                        <div class="mt-2">
                                            <p class="text-sm text-gray-700"><span class="font-medium">Includes:</span>
                                                <?php echo $package['includes']; ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="p-4 border-t flex justify-end">
                            <button type="button"
                                class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-100"
                                onclick="closeModal('packagesModal')">
                                Close
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-4 text-center">
                    <button type="button" onclick="openModal('packagesModal')"
                        class="text-red-600 hover:text-red-800 text-sm">
                        <i class="fas fa-info-circle mr-1"></i> View all package details
                    </button>
                </div>
            </div>

            <!-- Rest of your content (My Bookings section) remains the same -->
        </div>
    </div>

    <script>
        // Event type selection
        document.querySelectorAll('.event-type-card').forEach(card => {
            card.addEventListener('click', function () {
                const eventType = this.getAttribute('data-type');
                document.getElementById('selectedEventType').value = eventType;
                document.getElementById('customizationForm').classList.remove('hidden');

                // Scroll to form
                document.getElementById('customizationForm').scrollIntoView({ behavior: 'smooth' });
            });
        });

        // Cancel customization
        document.getElementById('cancelCustomization').addEventListener('click', function () {
            document.getElementById('customizationForm').classList.add('hidden');
        });

        // Package details display
        const packageDetails = {
            <?php foreach ($food_packages as $package): ?>
                                                                            '<?php echo $package['name']; ?>': {
                    description: '<?php echo $package['includes']; ?>',
                    price: '₱<?php echo number_format($package['price_per_guest'], 2); ?> per guest'
                },
            <?php endforeach; ?>
        };

        document.getElementById('packageSelect').addEventListener('change', function () {
            const selectedPackage = this.value;
            const detailsDiv = document.getElementById('packageDetails');
            const descriptionEl = document.getElementById('packageDescription');
            const priceEl = document.getElementById('packagePrice');

            if (selectedPackage && packageDetails[selectedPackage]) {
                descriptionEl.textContent = packageDetails[selectedPackage].description;
                priceEl.textContent = packageDetails[selectedPackage].price;
                detailsDiv.classList.remove('hidden');
            } else {
                detailsDiv.classList.add('hidden');
            }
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

        // Initialize date input with tomorrow's date
        document.querySelector('input[name="event_date"]').valueAsDate = new Date(new Date().getTime() + 24 * 60 * 60 * 1000);
    </script>
</body>

</html>