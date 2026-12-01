<?php

session_start();

require_once '../config/database.php';
require_once '../classes/Auth.php';

$database = new Database();
$db = $database->getConnection();

$auth = new Auth($db);

$error = "";
$email = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (!isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = "Your session has expired. Please refresh the page and try again.";
    }

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($error !== "") {
        // Invalid CSRF token; do not process credentials.
    } elseif (empty($email) || empty($password)) {

        $error = "Please enter email and password.";

    } else {

        $user = $auth->login($email, $password);

        if ($user) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];

            if ($_SESSION['role'] === 'admin') {

                header("Location: ../admin/dashboard.php");

            } elseif ($_SESSION['role'] === 'volunteer') {

                header("Location: ../volunteer/dashboard.php");

            } else {

                header("Location: ../requester/dashboard.php");

            }

            exit;

        } else {

            $error = "Invalid email or password.";

        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | ResQLink</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/resqlink.css">
</head>
<body>
<div class="auth-shell">

    <section class="auth-aside">
        <div class="rq-brand">
            <div class="rq-brand-name">ResQ<span>Link</span></div>
            <div class="rq-brand-tag">CONNECT • SUPPORT • REBUILD</div>
        </div>
        <div>
            <h1>Relief reaches people faster when everyone is connected.</h1>
            <p>One place to request help, approve it, and track every delivery from the warehouse to the doorstep.</p>
            <ul class="auth-points">
                <li><i class="bi bi-clipboard2-plus"></i>Submit and follow relief requests</li>
                <li><i class="bi bi-box-seam"></i>Match approved needs with real stock</li>
                <li><i class="bi bi-truck"></i>Volunteers confirm each delivery</li>
            </ul>
        </div>
        <small>ResQLink &copy; <?= date('Y') ?> &middot; Disaster Response and Resource Coordination System</small>
    </section>

    <section class="auth-main">
        <div class="auth-card">
            <div class="auth-mobile-brand">
                <div class="rq-brand-name">ResQ<span>Link</span></div>
                <div class="rq-brand-tag">CONNECT • SUPPORT • REBUILD</div>
            </div>

            <h2>Log in</h2>
            <p class="sub">Welcome back. Enter your details to continue.</p>

            <?php if ($error): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i><div><?= htmlspecialchars($error) ?></div>
                </div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <div class="input-icon"><i class="bi bi-envelope"></i>
                        <input type="email" id="email" name="email" class="form-control" placeholder="you@example.com"
                               value="<?= htmlspecialchars($email) ?>" autocomplete="email" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-icon"><i class="bi bi-lock"></i>
                        <input type="password" id="password" name="password" class="form-control" placeholder="Your password"
                               autocomplete="current-password" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block-lg">Log in</button>
            </form>

            <p class="text-center mt-4 mb-0">
                Don't have an account?
                <a href="signup.php" class="fw-bold text-decoration-none">Sign up</a>
            </p>
            <p class="text-center mt-3 mb-0">
                <a href="../index.php" class="text-secondary text-decoration-none small"><i class="bi bi-arrow-left me-1"></i>Back to home</a>
            </p>
        </div>
    </section>

</div>
</body>
</html>
