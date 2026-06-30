<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/templates/header.php';

$db = Database::getPDO();
$success = '';
$error = '';

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Handle Form Submissions (Add / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $duration = trim($_POST['duration'] ?? '');
    $image_url = trim($_POST['image_url'] ?? '');

    if (empty($name) || empty($description) || $price <= 0 || empty($duration)) {
        $error = 'Please fill out all required fields with valid values.';
    } else {
        try {
            if ($action === 'add') {
                // INSERT operation (CRUD - Create)
                $stmt = $db->prepare("INSERT INTO services (name, description, price, duration, image_url) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$name, $description, $price, $duration, $image_url]);
                $success = 'Service created successfully.';
                $action = 'list';
            } elseif ($action === 'edit' && $id) {
                // UPDATE operation (CRUD - Update)
                $stmt = $db->prepare("UPDATE services SET name = ?, description = ?, price = ?, duration = ?, image_url = ? WHERE id = ?");
                $stmt->execute([$name, $description, $price, $duration, $image_url, $id]);
                $success = 'Service updated successfully.';
                $action = 'list';
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Handle Delete Action (CRUD - Delete)
if ($action === 'delete' && $id) {
    try {
        // First check if there are bookings for this service to prevent key constraint issues or cascade
        $checkStmt = $db->prepare("SELECT COUNT(*) FROM bookings WHERE service_id = ?");
        $checkStmt->execute([$id]);
        $count = $checkStmt->fetchColumn();

        if ($count > 0) {
            $error = 'Cannot delete this service as it is already booked. Try changing its details instead.';
        } else {
            $stmt = $db->prepare("DELETE FROM services WHERE id = ?");
            $stmt->execute([$id]);
            $success = 'Service deleted successfully.';
        }
    } catch (PDOException $e) {
        $error = 'Database error: ' . $e->getMessage();
    }
    $action = 'list';
}

// Prepare Data for Render
$serviceToEdit = null;
if ($action === 'edit' && $id) {
    $stmt = $db->prepare("SELECT * FROM services WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $serviceToEdit = $stmt->fetch();
    if (!$serviceToEdit) {
        $error = 'Service not found.';
        $action = 'list';
    }
}

// SELECT operation (CRUD - Read)
$search = $_GET['search'] ?? '';
$services = [];
try {
    if (!empty($search)) {
        $stmt = $db->prepare("SELECT * FROM services WHERE name LIKE ? OR description LIKE ? ORDER BY id DESC");
        $stmt->execute(["%$search%", "%$search%"]);
    } else {
        $stmt = $db->query("SELECT * FROM services ORDER BY id DESC");
    }
    $services = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Failed to fetch services: ' . $e->getMessage();
}
?>

<div class="page-header">
    <div class="page-title">
        <h1>Service Management</h1>
        <p>Manage the cleanings packages offered to customers</p>
    </div>
    <div>
        <?php if ($action === 'list'): ?>
            <a href="services.php?action=add" class="btn btn-primary">
                <i class="ri-add-line"></i> Add New Service
            </a>
        <?php else: ?>
            <a href="services.php" class="btn btn-secondary">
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

<!-- ADD / EDIT SERVICE FORM -->
<?php if ($action === 'add' || $action === 'edit'): ?>
    <div class="card" style="max-width: 700px; margin: 0 auto;">
        <h3 style="font-family: 'Outfit'; font-size: 1.4rem; margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem;">
            <?= $action === 'add' ? 'Create New Service' : 'Edit Service: ' . htmlspecialchars($serviceToEdit['name']) ?>
        </h3>
        
        <form method="POST" action="services.php?action=<?= $action ?><?= $id ? '&id='.$id : '' ?>">
            <div class="form-group">
                <label class="form-label" for="name">Service Name *</label>
                <input type="text" name="name" id="name" class="form-control" required placeholder="e.g. Bathroom Cleaning" value="<?= htmlspecialchars($serviceToEdit['name'] ?? $_POST['name'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="description">Description *</label>
                <textarea name="description" id="description" class="form-control" required placeholder="Describe what is included in this cleaning service package..."><?= htmlspecialchars($serviceToEdit['description'] ?? $_POST['description'] ?? '') ?></textarea>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="price">Price (Rp) *</label>
                    <input type="number" name="price" id="price" class="form-control" required min="1" placeholder="e.g. 150000" value="<?= htmlspecialchars($serviceToEdit['price'] ?? $_POST['price'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="duration">Duration Estimate *</label>
                    <input type="text" name="duration" id="duration" class="form-control" required placeholder="e.g. 2 Hours, 1.5 Hours" value="<?= htmlspecialchars($serviceToEdit['duration'] ?? $_POST['duration'] ?? '') ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="image_url">Image URL</label>
                <input type="url" name="image_url" id="image_url" class="form-control" placeholder="https://images.unsplash.com/..." value="<?= htmlspecialchars($serviceToEdit['image_url'] ?? $_POST['image_url'] ?? '') ?>">
                <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">Provide a public image link to represent the service.</p>
            </div>

            <div style="display: flex; gap: 1rem; margin-top: 2rem; justify-content: flex-end;">
                <a href="services.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="ri-save-line"></i> <?= $action === 'add' ? 'Create Service' : 'Save Changes' ?>
                </button>
            </div>
        </form>
    </div>

<!-- SERVICES LISTING -->
<?php else: ?>
    <!-- Search Bar -->
    <div class="card" style="padding: 1rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
        <form method="GET" action="services.php" style="display: flex; gap: 0.5rem; flex: 1; max-width: 450px;">
            <input type="text" name="search" class="form-control" placeholder="Search service name..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-secondary" style="padding: 0 1.25rem;">
                <i class="ri-search-line"></i>
            </button>
            <?php if (!empty($search)): ?>
                <a href="services.php" class="btn btn-secondary" style="padding: 0.75rem 1rem;" title="Clear Search">
                    <i class="ri-close-line"></i>
                </a>
            <?php endif; ?>
        </form>
        <span style="color: var(--text-muted); font-size: 0.9rem;">
            Total: <strong><?= count($services) ?></strong> service packages
        </span>
    </div>

    <!-- Grid / Table View of Services -->
    <div class="card">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th style="width: 80px;">Image</th>
                        <th>Service Details</th>
                        <th>Price</th>
                        <th>Duration</th>
                        <th style="text-align: right; width: 200px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($services)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 3rem;">
                                <i class="ri-inbox-line" style="font-size: 2.5rem; display: block; margin-bottom: 0.5rem;"></i>
                                No services found. Add some services or try adjusting your search query.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($services as $service): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($service['image_url'])): ?>
                                        <img src="<?= htmlspecialchars($service['image_url']) ?>" alt="<?= htmlspecialchars($service['name']) ?>" style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px; border: 1px solid var(--border-color);">
                                    <?php else: ?>
                                        <div style="width: 60px; height: 60px; background: rgba(255,255,255,0.05); border-radius: 8px; display: flex; align-items: center; justify-content: center; border: 1px solid var(--border-color);">
                                            <i class="ri-image-line" style="font-size: 1.5rem; color: var(--text-muted);"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="font-weight: 700; font-size: 1.05rem; color: white;"><?= htmlspecialchars($service['name']) ?></div>
                                    <div style="color: var(--text-muted); font-size: 0.85rem; margin-top: 0.25rem; max-width: 500px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; text-overflow: ellipsis; line-height: 1.4;">
                                        <?= htmlspecialchars($service['description']) ?>
                                    </div>
                                </td>
                                <td>
                                    <span style="font-family: 'Outfit'; font-weight: 600; color: #2dd4bf;">
                                        Rp <?= number_format($service['price'], 0, ',', '.') ?>
                                    </span>
                                </td>
                                <td>
                                    <span style="display: inline-flex; align-items: center; gap: 0.25rem; color: var(--text-muted); font-size: 0.9rem;">
                                        <i class="ri-time-line"></i> <?= htmlspecialchars($service['duration']) ?>
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: flex; gap: 0.5rem; justify-content: flex-end;">
                                        <a href="services.php?action=edit&id=<?= $service['id'] ?>" class="btn btn-secondary btn-sm" title="Edit Service">
                                            <i class="ri-edit-line"></i> Edit
                                        </a>
                                        <a href="services.php?action=delete&id=<?= $service['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete the package \'<?= addslashes($service['name']) ?>\'?')" title="Delete Service">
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
