<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/templates/header.php';

$db = Database::getPDO();
$success = '';
$error = '';

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$statusFilter = $_GET['status'] ?? '';

// Handle Form Submissions (Add / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = intval($_POST['customer_id'] ?? 0);
    $service_id = intval($_POST['service_id'] ?? 0);
    $booking_date = trim($_POST['booking_date'] ?? '');
    $booking_time = trim($_POST['booking_time'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $status = trim($_POST['status'] ?? 'pending');

    if ($action === 'add') {
        if ($customer_id <= 0 || $service_id <= 0 || empty($booking_date) || empty($booking_time) || empty($address)) {
            $error = 'Please fill out all required fields.';
        } else {
            try {
                // Fetch service price for total_price
                $srvStmt = $db->prepare("SELECT price FROM services WHERE id = ?");
                $srvStmt->execute([$service_id]);
                $price = $srvStmt->fetchColumn();

                if (!$price) {
                    $error = 'Selected service not found.';
                } else {
                    // INSERT booking (CRUD - Create)
                    $stmt = $db->prepare("INSERT INTO bookings (customer_id, service_id, booking_date, booking_time, address, notes, status, total_price) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$customer_id, $service_id, $booking_date, $booking_time, $address, $notes, $status, $price]);
                    $success = 'Booking scheduled successfully.';
                    $action = 'list';
                }
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'edit' && $id) {
        if (empty($booking_date) || empty($booking_time) || empty($address)) {
            $error = 'Please fill out all required fields.';
        } else {
            try {
                // UPDATE booking (CRUD - Update)
                $stmt = $db->prepare("UPDATE bookings SET booking_date = ?, booking_time = ?, address = ?, notes = ?, status = ? WHERE id = ?");
                $stmt->execute([$booking_date, $booking_time, $address, $notes, $status, $id]);
                $success = 'Booking updated successfully.';
                $action = 'list';
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Handle Delete (CRUD - Delete)
if ($action === 'delete' && $id) {
    try {
        $stmt = $db->prepare("DELETE FROM bookings WHERE id = ?");
        $stmt->execute([$id]);
        $success = 'Booking deleted successfully.';
    } catch (PDOException $e) {
        $error = 'Database error: ' . $e->getMessage();
    }
    $action = 'list';
}

// Fetch lists of customers and services for form selection
$customers = [];
$services = [];
try {
    $customers = $db->query("SELECT id, name, email FROM users WHERE role = 'customer' ORDER BY name ASC")->fetchAll();
    $services = $db->query("SELECT id, name, price FROM services ORDER BY name ASC")->fetchAll();
} catch (PDOException $e) {
    $error = 'Error loading references: ' . $e->getMessage();
}

// Fetch booking data for edit form
$bookingToEdit = null;
if ($action === 'edit' && $id) {
    try {
        $stmt = $db->prepare("SELECT * FROM bookings WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $bookingToEdit = $stmt->fetch();
        if (!$bookingToEdit) {
            $error = 'Booking not found.';
            $action = 'list';
        }
    } catch (PDOException $e) {
        $error = 'Database error: ' . $e->getMessage();
    }
}

// SELECT and Read Booking Data with filters (CRUD - Select)
$bookings = [];
try {
    $query = "
        SELECT b.*, u.name as customer_name, u.email as customer_email, s.name as service_name 
        FROM bookings b
        JOIN users u ON b.customer_id = u.id
        JOIN services s ON b.service_id = s.id
    ";
    
    $params = [];
    if (!empty($statusFilter)) {
        $query .= " WHERE b.status = ?";
        $params[] = $statusFilter;
    }
    
    $query .= " ORDER BY b.booking_date DESC, b.booking_time DESC";
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Failed to load bookings: ' . $e->getMessage();
}
?>

<div class="page-header">
    <div class="page-title">
        <h1>Booking Management</h1>
        <p>Track, schedule, and change order status for cleaning services</p>
    </div>
    <div>
        <?php if ($action === 'list'): ?>
            <a href="bookings.php?action=add" class="btn btn-primary">
                <i class="ri-calendar-add-line"></i> Create Manual Booking
            </a>
        <?php else: ?>
            <a href="bookings.php" class="btn btn-secondary">
                <i class="ri-arrow-left-line"></i> Back to List
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($success)): ?>
    <div class="alert alert-success">
        <i class="ri-checkbox-circle-line" style="font-size: 1.2rem;"></i>
        <span><?= htmlspecialchars($success) ?></span>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger">
        <i class="ri-error-warning-line" style="font-size: 1.2rem;"></i>
        <span><?= htmlspecialchars($error) ?></span>
    </div>
<?php endif; ?>

<!-- ADD BOOKING FORM -->
<?php if ($action === 'add'): ?>
    <div class="card" style="max-width: 700px; margin: 0 auto;">
        <h3 style="font-family: 'Outfit'; font-size: 1.4rem; margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem;">
            Create Manual Booking
        </h3>
        
        <form method="POST" action="bookings.php?action=add">
            <div class="form-group">
                <label class="form-label" for="customer_id">Select Customer *</label>
                <select name="customer_id" id="customer_id" class="form-control" required>
                    <option value="">-- Choose Customer --</option>
                    <?php foreach ($customers as $cust): ?>
                        <option value="<?= $cust['id'] ?>" <?= (($_POST['customer_id'] ?? '') == $cust['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cust['name']) ?> (<?= htmlspecialchars($cust['email']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="service_id">Select Service *</label>
                <select name="service_id" id="service_id" class="form-control" required>
                    <option value="">-- Choose Service Package --</option>
                    <?php foreach ($services as $srv): ?>
                        <option value="<?= $srv['id'] ?>" <?= (($_POST['service_id'] ?? '') == $srv['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($srv['name']) ?> - Rp <?= number_format($srv['price'], 0, ',', '.') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="booking_date">Booking Date *</label>
                    <input type="date" name="booking_date" id="booking_date" class="form-control" required value="<?= htmlspecialchars($_POST['booking_date'] ?? date('Y-m-d')) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="booking_time">Booking Time *</label>
                    <input type="time" name="booking_time" id="booking_time" class="form-control" required value="<?= htmlspecialchars($_POST['booking_time'] ?? '09:00') ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="address">Address *</label>
                <textarea name="address" id="address" class="form-control" required placeholder="House number, Street name, City..."><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label" for="notes">Notes / Special Instructions</label>
                <textarea name="notes" id="notes" class="form-control" placeholder="Any specific requirements (e.g. key locations, pet considerations)..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label" for="status">Initial Status</label>
                <select name="status" id="status" class="form-control">
                    <option value="pending" selected>Pending</option>
                    <option value="confirmed">Confirmed</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>

            <div style="display: flex; gap: 1rem; margin-top: 2rem; justify-content: flex-end;">
                <a href="bookings.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="ri-calendar-check-line"></i> Book Now
                </button>
            </div>
        </form>
    </div>

<!-- EDIT BOOKING STATUS FORM -->
<?php elseif ($action === 'edit' && $bookingToEdit): ?>
    <div class="card" style="max-width: 700px; margin: 0 auto;">
        <h3 style="font-family: 'Outfit'; font-size: 1.4rem; margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem;">
            Edit Booking #FXG-<?= str_pad($bookingToEdit['id'], 4, '0', STR_PAD_LEFT) ?>
        </h3>

        <!-- Readonly booking details -->
        <div style="background: rgba(255,255,255,0.02); border-radius: 8px; padding: 1rem; margin-bottom: 1.5rem; border: 1px solid var(--border-color); font-size: 0.9rem;">
            <div style="margin-bottom: 0.5rem;">Customer ID: <strong><?= $bookingToEdit['customer_id'] ?></strong></div>
            <div style="margin-bottom: 0.5rem;">Service ID: <strong><?= $bookingToEdit['service_id'] ?></strong></div>
            <div>Total Price: <strong style="color: #2dd4bf;">Rp <?= number_format($bookingToEdit['total_price'], 0, ',', '.') ?></strong></div>
        </div>
        
        <form method="POST" action="bookings.php?action=edit&id=<?= $id ?>">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="booking_date">Booking Date *</label>
                    <input type="date" name="booking_date" id="booking_date" class="form-control" required value="<?= htmlspecialchars($bookingToEdit['booking_date']) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="booking_time">Booking Time *</label>
                    <input type="time" name="booking_time" id="booking_time" class="form-control" required value="<?= htmlspecialchars($bookingToEdit['booking_time']) ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="address">Address *</label>
                <textarea name="address" id="address" class="form-control" required><?= htmlspecialchars($bookingToEdit['address']) ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label" for="notes">Notes / Special Instructions</label>
                <textarea name="notes" id="notes" class="form-control"><?= htmlspecialchars($bookingToEdit['notes'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label" for="status">Booking Status</label>
                <select name="status" id="status" class="form-control">
                    <option value="pending" <?= $bookingToEdit['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="confirmed" <?= $bookingToEdit['status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                    <option value="completed" <?= $bookingToEdit['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="cancelled" <?= $bookingToEdit['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>

            <div style="display: flex; gap: 1rem; margin-top: 2rem; justify-content: flex-end;">
                <a href="bookings.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="ri-save-line"></i> Save Changes
                </button>
            </div>
        </form>
    </div>

<!-- BOOKING LISTINGS -->
<?php else: ?>
    <!-- Status Filters Bar -->
    <div style="display: flex; gap: 0.5rem; overflow-x: auto; padding-bottom: 0.75rem; margin-bottom: 1.5rem;">
        <a href="bookings.php" class="btn <?= empty($statusFilter) ? 'btn-primary' : 'btn-secondary' ?> btn-sm">All</a>
        <a href="bookings.php?status=pending" class="btn <?= $statusFilter === 'pending' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Pending</a>
        <a href="bookings.php?status=confirmed" class="btn <?= $statusFilter === 'confirmed' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Confirmed</a>
        <a href="bookings.php?status=completed" class="btn <?= $statusFilter === 'completed' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Completed</a>
        <a href="bookings.php?status=cancelled" class="btn <?= $statusFilter === 'cancelled' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Cancelled</a>
    </div>

    <!-- Booking Records Table -->
    <div class="card">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Customer</th>
                        <th>Service Package</th>
                        <th>Address</th>
                        <th>Date & Time</th>
                        <th>Total Cost</th>
                        <th>Status</th>
                        <th style="text-align: right; width: 180px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($bookings)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; color: var(--text-muted); padding: 3rem;">
                                <i class="ri-calendar-line" style="font-size: 2.5rem; display: block; margin-bottom: 0.5rem;"></i>
                                No booking records found under this filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($bookings as $booking): ?>
                            <tr>
                                <td>#FXG-<?= str_pad($booking['id'], 4, '0', STR_PAD_LEFT) ?></td>
                                <td>
                                    <div style="font-weight: 600;"><?= htmlspecialchars($booking['customer_name']) ?></div>
                                    <div style="font-size: 0.8rem; color: var(--text-muted);"><?= htmlspecialchars($booking['customer_email']) ?></div>
                                </td>
                                <td>
                                    <div style="font-weight: 500; color: white;"><?= htmlspecialchars($booking['service_name']) ?></div>
                                </td>
                                <td>
                                    <div style="font-size: 0.85rem; max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?= htmlspecialchars($booking['address']) ?>">
                                        <?= htmlspecialchars($booking['address']) ?>
                                    </div>
                                    <?php if (!empty($booking['notes'])): ?>
                                        <div style="font-size: 0.75rem; color: var(--accent-info); font-style: italic;" title="<?= htmlspecialchars($booking['notes']) ?>">
                                            Note: <?= htmlspecialchars($booking['notes']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display: flex; flex-direction: column; font-size: 0.85rem;">
                                        <span style="font-weight: 500;"><i class="ri-calendar-line" style="font-size: 0.8rem;"></i> <?= date('d M Y', strtotime($booking['booking_date'])) ?></span>
                                        <span style="color: var(--text-muted);"><i class="ri-time-line" style="font-size: 0.8rem;"></i> <?= htmlspecialchars($booking['booking_time']) ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span style="font-family: 'Outfit'; font-weight: 600; color: #2dd4bf;">
                                        Rp <?= number_format($booking['total_price'], 0, ',', '.') ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-<?= htmlspecialchars($booking['status']) ?>">
                                        <?= htmlspecialchars($booking['status']) ?>
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: flex; gap: 0.5rem; justify-content: flex-end;">
                                        <a href="bookings.php?action=edit&id=<?= $booking['id'] ?>" class="btn btn-secondary btn-sm" title="Edit status or details">
                                            <i class="ri-edit-line"></i> Edit
                                        </a>
                                        <a href="bookings.php?action=delete&id=<?= $booking['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this booking record permanently?')" title="Delete booking record">
                                            <i class="ri-delete-bin-line"></i> Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php
require_once __DIR__ . '/templates/footer.php';
?>
