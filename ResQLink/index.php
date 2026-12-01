<?php
session_start();

$isLoggedIn = isset($_SESSION['user_id']);
$dashboardLink = '';

if ($isLoggedIn) {
    if ($_SESSION['role'] === 'admin') {
        $dashboardLink = 'admin/dashboard.php';
    } elseif ($_SESSION['role'] === 'requester') {
        $dashboardLink = 'requester/dashboard.php';
    } elseif ($_SESSION['role'] === 'volunteer') {
        $dashboardLink = 'volunteer/dashboard.php';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ResQLink - Home</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/resqlink.css">

    <style>
        .home-nav {
            position: absolute; inset: 0 0 auto 0; z-index: 5;
            display: flex; align-items: center; justify-content: space-between;
            padding: 22px 0;
        }
        .home-nav .rq-brand { border: 0; padding: 0; margin: 0; }
        .home-nav .nav-actions { display: flex; gap: 10px; }
        .btn-nav { padding: 8px 18px; border-radius: 10px; font-weight: 700; text-decoration: none; font-size: .9rem; }
        .btn-nav.ghost { color: #fff; border: 1px solid rgba(255,255,255,.35); }
        .btn-nav.ghost:hover { background: rgba(255,255,255,.12); color: #fff; }
        .btn-nav.solid { background: var(--rq-teal-bright); color: var(--rq-navy-deep); }
        .btn-nav.solid:hover { background: #7ae7d9; color: var(--rq-navy-deep); }

        .home-hero {
            position: relative; overflow: hidden; color: #fff;
            padding: 150px 0 110px;
            background:
                url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='900' height='260' viewBox='0 0 900 260'%3E%3Cg fill='none' stroke='%2345d6c5' stroke-opacity='.22' stroke-width='1.3'%3E%3Cpath d='M0 190c110-60 220 60 330 0s220-60 330 0 220 60 330 0'/%3E%3Cpath d='M0 160c110-60 220 60 330 0s220-60 330 0 220 60 330 0'/%3E%3Cpath d='M0 220c110-60 220 60 330 0s220-60 330 0 220 60 330 0'/%3E%3Cpath d='M0 130c110-60 220 60 330 0s220-60 330 0 220 60 330 0'/%3E%3C/g%3E%3C/svg%3E") center bottom / 900px auto repeat-x,
                radial-gradient(700px 420px at 85% 0%, rgba(69,214,197,.22), transparent 70%),
                linear-gradient(160deg, var(--rq-navy) 0%, var(--rq-navy-deep) 100%);
        }
        .home-hero h1 { color: #fff; font-size: clamp(2.2rem, 5vw, 3.5rem); font-weight: 800; line-height: 1.12; max-width: 720px; margin-bottom: 20px; }
        .home-hero p.lead { color: #c4d6ea; max-width: 600px; font-size: 1.1rem; line-height: 1.7; }
        .home-actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 30px; }
        .btn-cta { display: inline-flex; align-items: center; gap: 8px; padding: 13px 26px; border-radius: 12px; font-weight: 700; text-decoration: none; }
        .btn-cta.primary { background: var(--rq-teal-bright); color: var(--rq-navy-deep); }
        .btn-cta.primary:hover { background: #7ae7d9; color: var(--rq-navy-deep); }
        .btn-cta.outline { color: #fff; border: 1.5px solid rgba(255,255,255,.4); }
        .btn-cta.outline:hover { background: #fff; color: var(--rq-navy); }

        .welcome-box {
            margin-top: 30px; max-width: 520px; padding: 22px 24px; border-radius: 16px;
            background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.18); backdrop-filter: blur(6px);
        }
        .welcome-box h3 { color: #fff; font-size: 1.25rem; margin-bottom: 4px; }
        .welcome-box p { color: #d6e4f3; margin: 0 0 14px; }
        .welcome-box .role-tag { background: var(--rq-teal-bright); color: var(--rq-navy-deep); padding: 2px 10px; border-radius: 20px; font-weight: 800; font-size: .8rem; text-transform: capitalize; }

        .home-section { padding: 84px 0 10px; }
        .home-section h2 { font-size: 2rem; font-weight: 800; }
        .home-section .intro { color: var(--rq-muted); max-width: 560px; }

        .feature {
            height: 100%; padding: 28px 26px; background: #fff; border: 1px solid var(--rq-border);
            border-radius: 16px; box-shadow: var(--rq-shadow); transition: transform .18s ease, box-shadow .18s ease;
        }
        .feature:hover { transform: translateY(-4px); box-shadow: var(--rq-shadow-lift); }
        .feature .ic { width: 52px; height: 52px; border-radius: 14px; display: grid; place-items: center; font-size: 1.5rem; margin-bottom: 18px;
            color: var(--tone); background: var(--tone-soft); }
        .feature h4 { font-size: 1.15rem; font-weight: 800; margin-bottom: 8px; }
        .feature p { color: var(--rq-muted); margin: 0; line-height: 1.65; }

        .flow { list-style: none; padding: 0; margin: 40px 0 0; display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; counter-reset: step; }
        .flow li { position: relative; padding: 22px 20px 20px; background: #fff; border: 1px solid var(--rq-border); border-radius: 14px; counter-increment: step; }
        .flow li::before { content: counter(step); display: grid; place-items: center; width: 34px; height: 34px; border-radius: 50%;
            background: var(--rq-navy); color: #fff; font-weight: 800; margin-bottom: 14px; }
        .flow li:not(:last-child)::after { content: ""; position: absolute; top: 38px; left: calc(100% + 1px); width: 17px; height: 2px; background: var(--rq-border-strong); }
        .flow h5 { font-size: 1rem; font-weight: 800; margin-bottom: 4px; }
        .flow p { margin: 0; color: var(--rq-muted); font-size: .9rem; }

        .home-footer { margin-top: 90px; background: var(--rq-navy-deep); color: #9fb4cd; padding: 34px 0; }
        .home-footer .rq-brand-name { font-size: 1.3rem; }
        .home-footer a { color: #cfe0f2; text-decoration: none; margin-left: 18px; font-weight: 600; }
        .home-footer a:hover { color: var(--rq-teal-bright); }

        @media (max-width: 991.98px) {
            .flow { grid-template-columns: repeat(2, 1fr); }
            .flow li::after { display: none; }
        }
        @media (max-width: 575.98px) {
            .home-hero { padding: 130px 0 80px; }
            .flow { grid-template-columns: 1fr; }
        }
    </style>
</head>

<body>

<header class="home-hero">
    <div class="container">

        <nav class="home-nav container" aria-label="Top navigation">
            <a class="rq-brand" href="index.php">
                <div class="rq-brand-name">ResQ<span>Link</span></div>
                <div class="rq-brand-tag">CONNECT • SUPPORT • REBUILD</div>
            </a>
            <div class="nav-actions">
                <?php if ($isLoggedIn && $dashboardLink !== ''): ?>
                    <a href="<?= htmlspecialchars($dashboardLink) ?>" class="btn-nav solid">Dashboard</a>
                <?php elseif (!$isLoggedIn): ?>
                    <a href="auth/login.php" class="btn-nav ghost">Login</a>
                    <a href="auth/signup.php" class="btn-nav solid">Sign Up</a>
                <?php endif; ?>
            </div>
        </nav>

        <h1>Welcome to ResQLink</h1>

        <p class="lead">
            A Smart Community Disaster Response and Resource Coordination System.
            Connecting people in need with volunteers and essential relief resources
            during emergencies.
        </p>

        <?php if ($isLoggedIn): ?>

            <div class="welcome-box">
                <h3>Hello, <?= htmlspecialchars($_SESSION['name']) ?>!</h3>
                <p>
                    You are logged in as
                    <span class="role-tag"><?= htmlspecialchars($_SESSION['role']) ?></span>
                </p>

                <div class="d-flex flex-wrap gap-2">
                    <?php if ($dashboardLink !== ''): ?>
                        <a href="<?= htmlspecialchars($dashboardLink) ?>" class="btn-cta primary">
                            <i class="bi bi-grid-1x2-fill"></i> Go to Dashboard
                        </a>
                    <?php endif; ?>
                    <a href="auth/logout.php" class="btn-cta outline">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </a>
                </div>
            </div>

        <?php else: ?>

            <div class="home-actions">
                <a href="auth/login.php" class="btn-cta primary"><i class="bi bi-box-arrow-in-right"></i> Login</a>
                <a href="auth/signup.php" class="btn-cta outline"><i class="bi bi-person-plus"></i> Sign Up</a>
            </div>

        <?php endif; ?>

    </div>
</header>

<section class="home-section">
    <div class="container">
        <h2>Our Main Features</h2>
        <p class="intro">Supporting communities through organized disaster response.</p>

        <div class="row g-4 mt-1">
            <div class="col-md-4">
                <div class="feature tone-blue">
                    <div class="ic"><i class="bi bi-clipboard2-pulse"></i></div>
                    <h4>Relief Requests</h4>
                    <p>People affected by disasters can request food, water, medicine and shelter.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature tone-teal">
                    <div class="ic"><i class="bi bi-person-badge"></i></div>
                    <h4>Volunteer Support</h4>
                    <p>Volunteers can receive assignments and track relief delivery activities.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature tone-violet">
                    <div class="ic"><i class="bi bi-box-seam"></i></div>
                    <h4>Resource Management</h4>
                    <p>Administrators can manage relief resources, approve requests and coordinate assignments.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="home-section">
    <div class="container">
        <h2>How relief moves through ResQLink</h2>
        <p class="intro">Every request follows the same four steps, from the first call for help to the final delivery.</p>

        <ol class="flow">
            <li><h5>Request</h5><p>A requester describes what is needed, how many people are affected and how urgent it is.</p></li>
            <li><h5>Approve</h5><p>The admin reviews requests by priority score and approves the ones that qualify.</p></li>
            <li><h5>Assign</h5><p>Stock is matched with an active volunteer, and the volunteer is notified.</p></li>
            <li><h5>Deliver</h5><p>The volunteer confirms delivery and the admin is notified right away.</p></li>
        </ol>
    </div>
</section>

<footer class="home-footer">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="rq-brand-name"><span style="color:#fff">ResQ</span><span style="color:var(--rq-teal-bright)">Link</span></div>
            <small>&copy; <?= date('Y') ?> ResQLink. All Rights Reserved.</small>
        </div>
        <div>
            <?php if (!$isLoggedIn): ?>
                <a href="auth/login.php">Login</a>
                <a href="auth/signup.php">Sign Up</a>
            <?php elseif ($dashboardLink !== ''): ?>
                <a href="<?= htmlspecialchars($dashboardLink) ?>">Dashboard</a>
            <?php endif; ?>
        </div>
    </div>
</footer>

</body>
</html>
