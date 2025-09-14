<!-- Sidebar -->
<div class="sidebar text-white">
    <div class="p-4 flex items-center justify-center border-b border-red-400">
        <img src="../resources/images/img1.png" alt="logo" class="h-10 w-10">
    </div>

    <div class="p-4 flex items-center justify-center border-b border-red-400 py-6">
        <div class="text-center">
            <div class="w-16 h-16 bg-white rounded-full flex items-center justify-center mx-auto mb-2">
                <span class="text-red-600 text-xl font-bold"><?php echo strtoupper(substr($user_name, 0, 1)); ?></span>
            </div>
            <h3 class="font-semibold"><?php echo $user_name; ?></h3>
            <p class="text-red-200 text-sm">Catering Manager</p>
        </div>
    </div>

    <nav class="p-4">
        <a href="./dashboard.php" class="nav-item flex items-center py-3 px-4 rounded-lg mb-2 text-white">
            <i class="fas fa-tachometer-alt mr-3"></i>
            <span>Dashboard</span>
        </a>
        <a href="./booking.php" class="nav-item flex items-center py-3 px-4 rounded-lg mb-2 text-white">
            <i class="fas fa-calendar-check mr-3"></i>
            <span>Booking Requests</span>
        </a>
        <a href="./inventory.php" class="nav-item flex items-center py-3 px-4 rounded-lg mb-2 text-white">
            <i class="fas fa-warehouse mr-3"></i>
            <span>Inventory</span>
        </a>
        <a href="reports.php" class="nav-item flex items-center py-3 px-4 rounded-lg mb-2 text-white">
            <i class="fas fa-chart-bar mr-3"></i>
            <span>Reports</span>
        </a>
        <a href="settings.php" class="nav-item flex items-center py-3 px-4 rounded-lg mb-2 text-white">
            <i class="fas fa-cog mr-3"></i>
            <span>Settings</span>
        </a>
        <a href="../logout.php" class="nav-item flex items-center py-3 px-4 rounded-lg mb-2 text-white">
            <i class="fas fa-sign-out-alt mr-3"></i>
            <span>Logout</span>
        </a>
    </nav>
</div>