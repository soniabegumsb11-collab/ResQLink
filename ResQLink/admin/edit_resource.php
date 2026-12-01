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

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    die("Invalid resource ID.");
}

// Fetch Resource
$sql = "SELECT * FROM resources WHERE id = :id";
$stmt = $db->prepare($sql);
$stmt->execute([':id' => $id]);

$resource = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$resource) {
    die("Resource not found.");
}

$error = "";

// Update Resource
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
        $error = "Please enter valid resource information.";

    } else {

        try {

            $db->beginTransaction();

            // Update Resource
            $sql = "UPDATE resources
                    SET name = :name,
                        category = :category,
                        quantity_available = :quantity,
                        unit = :unit,
                        storage_location = :location
                    WHERE id = :id";

            $stmt = $db->prepare($sql);

            $stmt->execute([
                ':name' => $name,
                ':category' => $category,
                ':quantity' => $quantity,
                ':unit' => $unit,
                ':location' => $location,
                ':id' => $id
            ]);

            // Insert Activity Log
            $sql = "INSERT INTO activity_logs
                    (user_id, action, entity_type, entity_id, details)
                    VALUES
                    (:user_id, :action, :entity_type, :entity_id, :details)";

            $stmt = $db->prepare($sql);

            $stmt->execute([
                ':user_id' => $_SESSION['user_id'],
                ':action' => 'EDIT_RESOURCE',
                ':entity_type' => 'resource',
                ':entity_id' => $id,
                ':details' => "Admin updated resource: $name, Category: $category, Quantity: $quantity $unit, Location: $location."
            ]);

            $db->commit();

            $_SESSION['resource_message'] =
                "Resource updated successfully and activity logged!";

            header("Location: resources.php");
            exit;

        } catch (Exception $e) {

            if ($db->inTransaction()) {
                $db->rollBack();
            }

            $error = "Resource could not be updated. Please try again.";
        }
    }

    $resource['name'] = $name;
    $resource['category'] = $category;
    $resource['quantity_available'] = $_POST['quantity_available'];
    $resource['unit'] = $unit;
    $resource['storage_location'] = $location;
}
?>
<?php
rq_page_start([
    'title'    => 'Edit Resource',
    'heading'  => 'Edit Resource',
    'subtitle' => 'Update stock details. The change is saved to the activity log.',
    'active'   => 'resources',
    'db'       => $db,
]);
?>

<div class="rq-card form-narrow">
    <div class="rq-card-body">
        <?php if (!empty($error)): ?>
            <?= rq_alert($error, 'danger') ?>
        <?php endif; ?>

        <div class="form-head">
            <div class="ic"><i class="bi bi-box-seam"></i></div>
            <div>
                <h3><?= rq_e($resource['name']) ?></h3>
                <p>Resource ID #<?= (int)$id ?></p>
            </div>
        </div>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= rq_e($_SESSION['csrf_token']) ?>">
            <div class="row g-3">
                <div class="col-md-7">
                    <label class="form-label" for="name">Resource name</label>
                    <input type="text" id="name" name="name" class="form-control" value="<?= rq_e($resource['name']) ?>" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="category">Category</label>
                    <select name="category" id="category" class="form-select" required>
                        <?php foreach (['Food', 'Water', 'Medicine', 'Shelter'] as $cat): ?>
                            <option value="<?= $cat ?>" <?= $resource['category'] === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="quantity_available">Available quantity</label>
                    <input type="number" id="quantity_available" name="quantity_available" class="form-control" min="0"
                           value="<?= rq_e($resource['quantity_available']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="unit">Unit</label>
                    <input type="text" id="unit" name="unit" class="form-control" value="<?= rq_e($resource['unit']) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label" for="storage_location">Storage location</label>
                    <textarea id="storage_location" name="storage_location" class="form-control" rows="3" required><?= rq_e($resource['storage_location']) ?></textarea>
                </div>
                <div class="col-12 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-2"></i>Save changes</button>
                    <a href="resources.php" class="btn btn-outline-ghost">Back to resources</a>
                </div>
            </div>
        </form>
    </div>
</div>

<?php rq_page_end(); ?>
