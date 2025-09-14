<?php
include '../auth_check.php';
include '../connection.php';

// Get stats for dashboard
$events_count = $conn->query("SELECT COUNT(*) as count FROM events WHERE user_id = $user_id")->fetch_assoc()['count'];
$pending_events = $conn->query("SELECT COUNT(*) as count FROM events WHERE user_id = $user_id AND status = 'pending'")->fetch_assoc()['count'];
$confirmed_events = $conn->query("SELECT COUNT(*) as count FROM events WHERE user_id = $user_id AND status = 'confirmed'")->fetch_assoc()['count'];

// Get upcoming events
$upcoming_events = $conn->query("SELECT * FROM events WHERE user_id = $user_id AND event_date >= CURDATE() ORDER BY event_date LIMIT 3");

// Get recent activity
$recent_activity = $conn->query("SELECT * FROM events WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 5");

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CaterLink - User Dashboard</title>
    <link rel="stylesheet" href="css/dashboard.css">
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
                <h1 class="text-2xl font-bold">Dashboard</h1>
                <div class="flex items-center">
                    <div class="relative mr-4">
                        <i class="fas fa-bell text-xl"></i>
                        <?php if ($pending_events > 0): ?>
                            <span
                                class="absolute -top-1 -right-1 bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center text-xs">
                                <?php echo $pending_events; ?>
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

        <!-- Dashboard Content -->
        <div class="p-6">
            <!-- Welcome Section -->
            <div class="bg-white p-6 rounded-lg shadow-md mb-6">
                <h1 class="text-2xl font-bold text-red-600 mb-2">Welcome back, <?php echo $user_name; ?>!</h1>
                <p class="text-gray-600">Here's an overview of your events and bookings.</p>

                <!-- Stats Overview -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-6">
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
                    </div>

                    <div class="stat-card bg-white p-6 rounded-lg shadow-md border-l-4 border-green-500">
                        <div class="flex justify-between items-center">
                            <div>
                                <h3 class="text-2xl font-bold"><?php echo $confirmed_events; ?></h3>
                                <p class="text-gray-600">Confirmed Events</p>
                            </div>
                            <div class="bg-green-100 p-3 rounded-full">
                                <i class="fas fa-check-circle text-green-500 text-xl"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="grid grid-cols-1 gap-6 mb-6">


                <!-- Upcoming Events -->
                <div class="bg-white p-6 rounded-lg shadow-md">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-xl font-bold">Upcoming Events</h2>
                        <a href="my-events.php" class="text-red-600 hover:text-red-800 text-sm">View All</a>
                    </div>

                    <?php if ($upcoming_events->num_rows > 0): ?>
                        <div class="space-y-4">
                            <?php while ($event = $upcoming_events->fetch_assoc()):
                                $event_date = new DateTime($event['event_date']);
                                $days_until = $event_date->diff(new DateTime())->days;
                                ?>
                                <div class="event-card bg-white p-4 rounded-lg border shadow-sm">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <h3 class="font-semibold"><?php echo htmlspecialchars($event['event_name']); ?></h3>
                                            <p class="text-gray-600 text-sm"><?php echo $event_date->format('M j, Y'); ?> at
                                                <?php echo date('g:i A', strtotime($event['event_time'])); ?>
                                            </p>
                                            <p class="text-gray-600 text-sm"><?php echo $event['guests']; ?> guests •
                                                <?php echo htmlspecialchars($event['location']); ?>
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
                                    <div class="mt-3">
                                        <div class="flex justify-between text-sm text-gray-500 mb-1">
                                            <span>In <?php echo $days_until; ?> days</span>
                                            <span><?php echo round(($days_until / 30) * 100); ?>%</span>
                                        </div>
                                        <div class="progress-bar">
                                            <div class="progress-fill"
                                                style="width: <?php echo min(100, max(5, ($days_until / 30) * 100)); ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-times text-2xl text-gray-300 mb-2"></i>
                            <p class="text-gray-500">No upcoming events</p>
                            <a href="booking.php" class="text-red-600 hover:text-red-800 text-sm">Book your first event</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-bold">Recent Activity</h2>
                    <a href="my-events.php" class="text-red-600 hover:text-red-800 text-sm">View All</a>
                </div>

                <div class="space-y-4">
                    <?php if ($recent_activity->num_rows > 0): ?>
                        <?php while ($activity = $recent_activity->fetch_assoc()):
                            $activity_date = new DateTime($activity['created_at']);
                            $time_ago = get_time_ago(strtotime($activity['created_at']));
                            ?>
                            <div class="flex items-start">
                                <div class="bg-red-100 p-2 rounded-full mr-3">
                                    <i class="fas fa-calendar-plus text-red-500"></i>
                                </div>
                                <div class="flex-1">
                                    <p class="font-medium"><?php echo htmlspecialchars($activity['event_name']); ?></p>
                                    <p class="text-gray-600 text-sm"><?php echo ucfirst($activity['event_type']); ?> event for
                                        <?php echo $activity['guests']; ?> guests
                                    </p>
                                    <p class="text-gray-500 text-xs"><?php echo $time_ago; ?></p>
                                </div>
                                <span class="px-2 py-1 rounded-full text-xs 
                                <?php echo $activity['status'] == 'confirmed' ? 'bg-green-100 text-green-800' : ''; ?>
                                <?php echo $activity['status'] == 'pending' ? 'bg-yellow-100 text-yellow-800' : ''; ?>
                                <?php echo $activity['status'] == 'cancelled' ? 'bg-red-100 text-red-800' : ''; ?>">
                                    <?php echo ucfirst($activity['status']); ?>
                                </span>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-history text-2xl text-gray-300 mb-2"></i>
                            <p class="text-gray-500">No recent activity</p>
                        </div>
                    <?php endif; ?>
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
    </script>
</body>

</html>

<?php
// Helper function to get time ago
function get_time_ago($time)
{
    $time_difference = time() - $time;

    if ($time_difference < 1) {
        return 'less than 1 second ago';
    }
    $condition = array(
        12 * 30 * 24 * 60 * 60 => 'year',
        30 * 24 * 60 * 60 => 'month',
        24 * 60 * 60 => 'day',
        60 * 60 => 'hour',
        60 => 'minute',
        1 => 'second'
    );

    foreach ($condition as $secs => $str) {
        $d = $time_difference / $secs;

        if ($d >= 1) {
            $t = round($d);
            return $t . ' ' . $str . ($t > 1 ? 's' : '') . ' ago';
        }
    }
}
?>