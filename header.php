<?php
// Start the session only if it hasn't been started yet
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF'] ?? 'index.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apex Standings — League Fixtures</title>
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <script src="script.js" defer></script>
</head>
<body>
    <header>
        <div class="header-inner">
            <div class="brand">
                <div class="brand-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/>
                        <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/>
                        <path d="M4 22h16"/>
                        <path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/>
                        <path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/>
                        <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>
                    </svg>
                </div>
                <div>
                    <h1><a href="index.php">Apex Standings</a></h1>
                    <span class="brand-sub">League Hub</span>
                </div>
            </div>

            <nav>
                <a href="index.php" class="<?php echo $current_page === 'index.php' ? 'active' : ''; ?>">Standings</a>
                <a href="fixture.php" class="<?php echo $current_page === 'fixture.php' ? 'active' : ''; ?>">Fixtures</a>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="member_dashboard.php" class="<?php echo $current_page === 'member_dashboard.php' ? 'active' : ''; ?>">Preferences</a>

                    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                        <a href="admin_dashboard.php" class="<?php echo in_array($current_page, ['admin_dashboard.php', 'manage_teams.php', 'update_results.php'], true) ? 'active' : ''; ?>">Admin</a>
                    <?php endif; ?>

                    <a href="logout.php">Logout</a>
                    <span class="user-pill">
                        <span class="user-pill-dot"></span>
                        <?php echo htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                <?php else: ?>
                    <a href="register.php" class="<?php echo $current_page === 'register.php' ? 'active' : ''; ?>">Register</a>
                    <a href="login.php" class="<?php echo $current_page === 'login.php' ? 'active' : ''; ?>">Login</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
