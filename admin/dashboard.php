<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/templates/header.php';

try {
    $db = Database::getPDO();

    // 1. Fetch Metrics
    // Total bookings count
    $totalBookings = $db->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
    
    // Pending bookings count
    $pendingBookings = $db->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn();

    // Completed bookings count
    $completedBookings = $db->query("SELECT COUNT(*) FROM bookings WHERE status = 'completed'")->fetchColumn();

    // Total Cleaners
    $totalCleaners = $db->query("SELECT COUNT(*) FROM users WHERE role = 'cleaner'")->fetchColumn();

    // Total Revenue (Only from completed bookings)
    $totalRevenue = $db->query("SELECT SUM(total_price) FROM bookings WHERE status = 'completed'")->fetchColumn();
    $totalRevenue = $totalRevenue ? $totalRevenue : 0;

    // 2. Fetch Recent Bookings
    $bookingsStmt = $db->query("
        SELECT b.*, u.name as customer_name, s.name as service_name 
        FROM bookings b
        JOIN users u ON b.customer_id = u.id
        JOIN services s ON b.service_id = s.id
        ORDER BY b.created_at DESC
        LIMIT 5
    ");
    $recentBookings = $bookingsStmt->fetchAll();

} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Database Error: " . $e->getMessage() . "</div>";
    $totalBookings = $pendingBookings = $completedBookings = $totalCleaners = $totalRevenue = 0;
    $recentBookings = [];
}
?>

<div class="page-header">
    <div class="page-title">
        <h1>Dashboard</h1>
        <p>Overview of Fix & Go Home Cleaning operations</p>
    </div>
    <div style="font-size: 0.95rem; background: rgba(255,255,255,0.05); padding: 0.5rem 1rem; border-radius: 8px; border: 1px solid var(--border-color); display: flex; align-items: center; gap: 0.5rem;">
        <i class="ri-user-smile-line" style="color: var(--primary);"></i>
        <span>Welcome back, <strong><?= htmlspecialchars($_SESSION['admin_name']) ?></strong>!</span>
    </div>
</div>

<!-- Metrics Cards Grid -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
    <!-- Metric 1: Total Revenue -->
    <div class="card" style="margin-bottom: 0; display: flex; align-items: center; gap: 1.25rem;">
        <div style="background: rgba(16, 185, 129, 0.15); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #34d399; font-size: 1.6rem;">
            <i class="ri-wallet-3-line"></i>
        </div>
        <div>
            <p style="color: var(--text-muted); font-size: 0.85rem; font-weight: 500;">Total Revenue</p>
            <h3 style="font-size: 1.4rem; font-weight: 700; margin-top: 0.25rem; font-family: 'Outfit';">Rp <?= number_format($totalRevenue, 0, ',', '.') ?></h3>
        </div>
    </div>

    <!-- Metric 2: Total Bookings -->
    <div class="card" style="margin-bottom: 0; display: flex; align-items: center; gap: 1.25rem;">
        <div style="background: rgba(6, 182, 212, 0.15); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #22d3ee; font-size: 1.6rem;">
            <i class="ri-calendar-check-line"></i>
        </div>
        <div>
            <p style="color: var(--text-muted); font-size: 0.85rem; font-weight: 500;">Total Bookings</p>
            <h3 style="font-size: 1.5rem; font-weight: 700; margin-top: 0.25rem; font-family: 'Outfit';"><?= $totalBookings ?></h3>
        </div>
    </div>

    <!-- Metric 3: Pending Orders -->
    <div class="card" style="margin-bottom: 0; display: flex; align-items: center; gap: 1.25rem;">
        <div style="background: rgba(245, 158, 11, 0.15); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #fbbf24; font-size: 1.6rem;">
            <i class="ri-time-line"></i>
        </div>
        <div>
            <p style="color: var(--text-muted); font-size: 0.85rem; font-weight: 500;">Pending Bookings</p>
            <h3 style="font-size: 1.5rem; font-weight: 700; margin-top: 0.25rem; font-family: 'Outfit';"><?= $pendingBookings ?></h3>
        </div>
    </div>

    <!-- Metric 4: Active Cleaners -->
    <div class="card" style="margin-bottom: 0; display: flex; align-items: center; gap: 1.25rem;">
        <div style="background: rgba(139, 92, 246, 0.15); width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #a78bfa; font-size: 1.6rem;">
            <i class="ri-user-star-line"></i>
        </div>
        <div>
            <p style="color: var(--text-muted); font-size: 0.85rem; font-weight: 500;">Active Cleaners</p>
            <h3 style="font-size: 1.5rem; font-weight: 700; margin-top: 0.25rem; font-family: 'Outfit';"><?= $totalCleaners ?></h3>
        </div>
    </div>
</div>

<!-- Main Area Grid -->
<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;">
    <!-- Recent Bookings Table -->
    <div class="card" style="margin-bottom: 0;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
            <h3 style="font-family: 'Outfit'; font-size: 1.25rem; font-weight: 600;">Recent Orders</h3>
            <a href="bookings.php" style="color: var(--primary); text-decoration: none; font-size: 0.9rem; font-weight: 600;">View All <i class="ri-arrow-right-s-line"></i></a>
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Customer</th>
                        <th>Service</th>
                        <th>Date & Time</th>
                        <th>Status</th>
                        <th>Price</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentBookings)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 2rem;">No bookings found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentBookings as $booking): ?>
                            <tr>
                                <td>#FXG-<?= str_pad($booking['id'], 4, '0', STR_PAD_LEFT) ?></td>
                                <td style="font-weight: 600;"><?= htmlspecialchars($booking['customer_name']) ?></td>
                                <td><?= htmlspecialchars($booking['service_name']) ?></td>
                                <td>
                                    <div style="display: flex; flex-direction: column; font-size: 0.85rem;">
                                        <span><?= date('d M Y', strtotime($booking['booking_date'])) ?></span>
                                        <span style="color: var(--text-muted);"><?= htmlspecialchars($booking['booking_time']) ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-<?= htmlspecialchars($booking['status']) ?>">
                                        <?= htmlspecialchars($booking['status']) ?>
                                    </span>
                                </td>
                                <td style="font-weight: 600; font-family: 'Outfit';">Rp <?= number_format($booking['total_price'], 0, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Quick Actions Panel -->
    <div class="card" style="margin-bottom: 0; display: flex; flex-direction: column; justify-content: space-between;">
        <div>
            <h3 style="font-family: 'Outfit'; font-size: 1.25rem; font-weight: 600; margin-bottom: 1.25rem;">Quick Actions</h3>
            <div style="display: flex; flex-direction: column; gap: 0.85rem;">
                <a href="services.php?action=add" class="btn btn-secondary" style="justify-content: flex-start; padding: 0.8rem 1rem; font-size: 0.9rem;">
                    <i class="ri-add-circle-line" style="color: var(--primary); font-size: 1.2rem;"></i>
                    Add New Service
                </a>
                <a href="users.php?action=add" class="btn btn-secondary" style="justify-content: flex-start; padding: 0.8rem 1rem; font-size: 0.9rem;">
                    <i class="ri-user-add-line" style="color: var(--accent-info); font-size: 1.2rem;"></i>
                    Add Cleaner Staff
                </a>
                <a href="bookings.php" class="btn btn-secondary" style="justify-content: flex-start; padding: 0.8rem 1rem; font-size: 0.9rem;">
                    <i class="ri-calendar-todo-line" style="color: var(--accent-warning); font-size: 1.2rem;"></i>
                    Manage All Bookings
                </a>
            </div>
        </div>

        <div style="border-top: 1px solid var(--border-color); padding-top: 1.25rem; margin-top: 1.5rem;">
            <h4 style="font-size: 0.9rem; font-weight: 600; color: var(--text-muted); margin-bottom: 0.5rem;">Database Connection Status</h4>
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background-color: var(--accent-success); display: inline-block;"></span>
                <span>SQLite Connected: <code>database/fix_and_go.db</code></span>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/templates/footer.php';
?>
