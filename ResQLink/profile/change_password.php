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

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        if (
            !isset($_POST['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
        ) {
            throw new Exception("Invalid request. Please try again.");
        }

        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (
            $currentPassword === '' ||
            $newPassword === '' ||
            $confirmPassword === ''
        ) {
            throw new Exception("All fields are required.");
        }

        if (strlen($newPassword) < 8) {
            throw new Exception("New password must be at least 8 characters.");
        }

        if ($newPassword !== $confirmPassword) {
            throw new Exception("New passwords do not match.");
        }

        // Get current password from database
        $sql = "SELECT password FROM users WHERE id = :id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $user_id]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($currentPassword, $user['password'])) {
            throw new Exception("Current password is incorrect.");
        }

        if (password_verify($newPassword, $user['password'])) {
            throw new Exception("New password must be different from current password.");
        }

        // Hash new password
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        // Update password
        $sql = "UPDATE users
                SET password = :password
                WHERE id = :id";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            ':password' => $hashedPassword,
            ':id' => $user_id
        ]);

        $message = "Password changed successfully!";
        $messageType = "success";

    } catch (Exception $e) {

        $message = "Unable to update your password. Please try again."; error_log("Password update error: " . $e->getMessage());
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
    'title'    => 'Change Password',
    'heading'  => 'Change Password',
    'subtitle' => 'Use a strong password you do not use anywhere else.',
    'active'   => 'password',
    'db'       => $db,
]);
?>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="rq-card">
            <div class="rq-card-head"><div><h3>Update your password</h3><p>You will stay signed in after changing it.</p></div></div>
            <div class="rq-card-body">
                <?php if ($message !== ""): ?>
                    <?= rq_alert($message, $messageType === 'danger' ? 'danger' : ($messageType === 'success' ? 'success' : 'info')) ?>
                <?php endif; ?>

                <form method="POST" action="change_password.php">
                    <input type="hidden" name="csrf_token" value="<?= rq_e($_SESSION['csrf_token']) ?>">
                    <div class="mb-3">
                        <label class="form-label" for="current_password">Current password</label>
                        <div class="input-icon"><i class="bi bi-lock"></i>
                            <input type="password" id="current_password" name="current_password" class="form-control" autocomplete="current-password" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="new_password">New password</label>
                        <div class="input-icon"><i class="bi bi-shield-lock"></i>
                            <input type="password" id="new_password" name="new_password" class="form-control" minlength="8" autocomplete="new-password" required>
                        </div>
                        <div class="field-help">At least 8 characters.</div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="confirm_password">Confirm new password</label>
                        <div class="input-icon"><i class="bi bi-shield-check"></i>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="8" autocomplete="new-password" required>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-2"></i>Change password</button>
                        <a href="../<?= rq_e($profile_role) ?>/dashboard.php" class="btn btn-outline-ghost">Back to dashboard</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="rq-card h-100">
            <div class="rq-card-head"><div><h3>Password tips</h3><p>Small habits that keep your account safe</p></div></div>
            <div class="rq-card-body">
                <ul class="tips-list">
                    <li><i class="bi bi-check-circle-fill"></i>Use 8 or more characters, mixing letters and numbers.</li>
                    <li><i class="bi bi-check-circle-fill"></i>Choose something different from your current password.</li>
                    <li><i class="bi bi-check-circle-fill"></i>Do not share your password with anyone, including staff.</li>
                    <li><i class="bi bi-check-circle-fill"></i>Log out after using a shared or public device.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php rq_page_end(); ?>
