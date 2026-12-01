<?php

require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/layout.php';

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];

$message = "";
$messageType = "info";

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch current user information
$sql = "SELECT name, email, phone, address
        FROM users
        WHERE id = :id";

$stmt = $db->prepare($sql);
$stmt->execute([':id' => $user_id]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found.");
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        if (
            !isset($_POST['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
        ) {
            throw new Exception("Invalid request. Please try again.");
        }

        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($name === '' || $phone === '' || $address === '') {
            throw new Exception("All fields are required.");
        }

        if (strlen($name) > 100) {
            throw new Exception("Name is too long.");
        }

        if (strlen($phone) > 20) {
            throw new Exception("Phone number is too long.");
        }

        // Update profile
        $sql = "UPDATE users
                SET name = :name,
                    phone = :phone,
                    address = :address
                WHERE id = :id";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            ':name' => $name,
            ':phone' => $phone,
            ':address' => $address,
            ':id' => $user_id
        ]);

        // Update session name
        $_SESSION['name'] = $name;

        // Refresh user information
        $user['name'] = $name;
        $user['phone'] = $phone;
        $user['address'] = $address;

        $message = "Profile updated successfully!";
        $messageType = "success";

    } catch (Exception $e) {

        $message = "Unable to update your profile. Please try again."; error_log("Profile update error: " . $e->getMessage());
        $messageType = "danger";
    }
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<?php
$profile_role = $_SESSION['role'] ?? 'requester';
rq_page_start([
    'title'    => 'Edit My Profile',
    'heading'  => 'My Profile',
    'subtitle' => 'Keep your contact details current.',
    'active'   => 'profile',
    'db'       => $db,
]);
?>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="rq-card profile-card h-100">
            <div class="rq-card-body text-center">
                <div class="profile-avatar"><?= rq_e(strtoupper(substr($user['name'], 0, 1))) ?></div>
                <h3 class="h5 fw-bold mb-1"><?= rq_e($user['name']) ?></h3>
                <span class="chip"><?= rq_e(rq_role_label($profile_role)) ?></span>
                <ul class="profile-list">
                    <li><i class="bi bi-envelope"></i><span><?= rq_e($user['email']) ?></span></li>
                    <li><i class="bi bi-telephone"></i><span><?= rq_e($user['phone']) ?></span></li>
                    <li><i class="bi bi-geo-alt"></i><span><?= rq_e($user['address']) ?></span></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="rq-card">
            <div class="rq-card-head"><div><h3>Personal information</h3><p>Your email address cannot be changed here.</p></div></div>
            <div class="rq-card-body">
                <?php if ($message !== ""): ?>
                    <?= rq_alert($message, $messageType === 'danger' ? 'danger' : ($messageType === 'success' ? 'success' : 'info')) ?>
                <?php endif; ?>

                <form method="POST" action="edit_profile.php">
                    <input type="hidden" name="csrf_token" value="<?= rq_e($_SESSION['csrf_token']) ?>">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="name">Full name</label>
                            <input type="text" id="name" name="name" class="form-control" value="<?= rq_e($user['name']) ?>" maxlength="100" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="email">Email address</label>
                            <input type="email" id="email" class="form-control" value="<?= rq_e($user['email']) ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="phone">Phone number</label>
                            <input type="text" id="phone" name="phone" class="form-control" value="<?= rq_e($user['phone']) ?>" maxlength="20" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="address">Address</label>
                            <textarea id="address" name="address" class="form-control" rows="3" required><?= rq_e($user['address']) ?></textarea>
                        </div>
                        <div class="col-12 d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-2"></i>Save changes</button>
                            <a href="../<?= rq_e($profile_role) ?>/dashboard.php" class="btn btn-outline-ghost">Back to dashboard</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php rq_page_end(); ?>
