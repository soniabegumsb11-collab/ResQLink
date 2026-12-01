<?php

require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/layout.php';

if ($_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Admin Message
$message = $_SESSION['resource_message'] ?? '';
unset($_SESSION['resource_message']);

// Add Resource
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request.");
    }

    $name = trim($_POST['name'] ?? '');
    $category = $_POST['category'] ?? '';
    $quantity = filter_var(
        $_POST['quantity_available'] ?? '',
        FILTER_VALIDATE_INT
    );
    $unit = trim($_POST['unit'] ?? '');
    $location = trim($_POST['storage_location'] ?? '');

    $allowed_categories = ['Food', 'Water', 'Medicine', 'Shelter'];

    if (
        $name === '' ||
        !in_array($category, $allowed_categories, true) ||
        $quantity === false ||
        $quantity < 0 ||
        $unit === '' ||
        $location === ''
    ) {
        $_SESSION['resource_message'] =
            "Please enter valid resource information.";

    } else {

        try {

            $db->beginTransaction();

            // Insert Resource
            $sql = "INSERT INTO resources
                    (name, category, quantity_available, unit,
                     storage_location, created_by)
                    VALUES
                    (:name, :category, :quantity, :unit,
                     :location, :created_by)";

            $stmt = $db->prepare($sql);

            $stmt->execute([
                ':name' => $name,
                ':category' => $category,
                ':quantity' => $quantity,
                ':unit' => $unit,
                ':location' => $location,
                ':created_by' => $_SESSION['user_id']
            ]);

            // Get new resource ID
            $resource_id = $db->lastInsertId();

            // Insert Activity Log
            $sql = "INSERT INTO activity_logs
                    (user_id, action, entity_type, entity_id, details)
                    VALUES
                    (:user_id, :action, :entity_type, :entity_id, :details)";

            $stmt = $db->prepare($sql);

            $stmt->execute([
                ':user_id' => $_SESSION['user_id'],
                ':action' => 'ADD_RESOURCE',
                ':entity_type' => 'resource',
                ':entity_id' => $resource_id,
                ':details' => "Admin added resource: $name, Category: $category, Quantity: $quantity $unit."
            ]);

            $db->commit();

            $_SESSION['resource_message'] =
                "Resource added successfully and activity logged!";

        } catch (Exception $e) {

            if ($db->inTransaction()) {
                $db->rollBack();
            }

            $_SESSION['resource_message'] =
                "Resource could not be added. Please try again.";
        }
    }

    header("Location: resources.php");
    exit;
}

// Fetch Resources
$sql = "SELECT resources.*, users.name AS admin_name
        FROM resources
        LEFT JOIN users ON resources.created_by = users.id
        ORDER BY resources.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute();

$resources = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php
$is_ok = !empty($message) && stripos($message, 'successfully') !== false;
$max_qty = 0;
foreach ($resources as $res_row) {
    $max_qty = max($max_qty, (int) $res_row['quantity_available']);
}

rq_page_start([
    'title'    => 'Manage Resources',
    'heading'  => 'Resources',
    'subtitle' => 'Track relief supplies held in storage.',
    'active'   => 'resources',
    'db'       => $db,
]);
?>

<?php if (!empty($message)): ?>
    <?= rq_alert($message, $is_ok ? 'success' : 'danger') ?>
<?php endif; ?>

<div class="rq-card mb-4">
    <div class="rq-card-head">
        <div><h3>Add new resource</h3><p>Every change is recorded in the activity log.</p></div>
        <a href="activity_logs.php" class="btn btn-sm btn-soft"><i class="bi bi-clock-history me-1"></i>Activity logs</a>
    </div>
    <div class="rq-card-body">
        <form method="POST" action="resources.php">
            <input type="hidden" name="csrf_token" value="<?= rq_e($_SESSION['csrf_token']) ?>">
            <div class="row g-3">
                <div class="col-md-6 col-lg-4">
                    <label class="form-label" for="name">Resource name</label>
                    <input type="text" id="name" name="name" class="form-control" placeholder="e.g. Rice bag" required>
                </div>
                <div class="col-md-6 col-lg-3">
                    <label class="form-label" for="category">Category</label>
                    <select name="category" id="category" class="form-select" required>
                        <option value="">Select category</option>
                        <option value="Food">Food</option>
                        <option value="Water">Water</option>
                        <option value="Medicine">Medicine</option>
                        <option value="Shelter">Shelter</option>
                    </select>
                </div>
                <div class="col-md-6 col-lg-3">
                    <label class="form-label" for="quantity_available">Available quantity</label>
                    <input type="number" id="quantity_available" name="quantity_available" class="form-control" min="0" required>
                </div>
                <div class="col-md-6 col-lg-2">
                    <label class="form-label" for="unit">Unit</label>
                    <input type="text" id="unit" name="unit" class="form-control" placeholder="kg, liter, packet" required>
                </div>
                <div class="col-12">
                    <label class="form-label" for="storage_location">Storage location</label>
                    <textarea id="storage_location" name="storage_location" class="form-control" rows="2" placeholder="Warehouse or relief center address" required></textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg me-2"></i>Add resource</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="rq-card">
    <div class="rq-card-head">
        <div><h3>Available resources</h3><p><?= count($resources) ?> item<?= count($resources) === 1 ? '' : 's' ?> in stock records</p></div>
    </div>
    <div class="rq-card-flush">
        <?php if (count($resources) > 0): ?>
            <div class="rq-table-wrap">
                <table class="table rq-table">
                    <thead><tr><th>ID</th><th>Resource</th><th>Category</th><th>Stock level</th><th>Storage location</th><th>Added by</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($resources as $resource): ?>
                        <?php
                        $qty = (int) $resource['quantity_available'];
                        $pct = $max_qty > 0 ? (int) round($qty / $max_qty * 100) : 0;
                        ?>
                        <tr>
                            <td class="cell-id">#<?= (int)$resource['id'] ?></td>
                            <td class="fw-semibold"><?= rq_e($resource['name']) ?></td>
                            <td><span class="chip chip-cat"><?= rq_e($resource['category']) ?></span></td>
                            <td style="min-width:170px">
                                <div class="fw-bold tnum"><?= $qty ?> <span class="fw-semibold text-muted"><?= rq_e($resource['unit']) ?></span></div>
                                <div class="stock-bar mt-1 <?= $pct < 25 ? 'low' : '' ?>"><span style="width: <?= $pct ?>%"></span></div>
                            </td>
                            <td class="cell-wide"><?= rq_e($resource['storage_location']) ?></td>
                            <td class="cell-muted"><?= rq_e($resource['admin_name'] ?? 'Unknown') ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="edit_resource.php?id=<?= (int)$resource['id'] ?>" class="btn btn-soft btn-sm"><i class="bi bi-pencil-square"></i> Edit</a>
                                    <form method="POST" action="delete_resource.php" onsubmit="return confirm('Are you sure you want to delete this resource?');">
                                        <input type="hidden" name="csrf_token" value="<?= rq_e($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="resource_id" value="<?= (int)$resource['id'] ?>">
                                        <button type="submit" class="btn btn-soft-danger btn-sm"><i class="bi bi-trash"></i> Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="rq-empty"><i class="bi bi-box-seam"></i><h4>No resources yet</h4><p>Add your first supply item using the form above.</p></div>
        <?php endif; ?>
    </div>
</div>

<?php rq_page_end(); ?>
