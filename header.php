<?php
// Start the session only if it hasn't been started yet
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>League Fixtures</title>
    <!-- Since all files are in the main folder now, this CSS link works everywhere -->
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <script src="script.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
</head>
<body>
    <!-- Page Transition Overlay -->
    <div id="transition-overlay">
        <h1 class="transition-text">GOAL!</h1>
        <img src="https://cdn-icons-png.flaticon.com/512/53/53283.png" class="transition-ball" alt="ball">
    </div>
    <header>
        <h1>League Fixtures</h1>
        <nav>
            <a href="index.php">Home</a>
            <a href="fixture.php">Fixtures</a>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="member_dashboard.php">User Preferences</a>
                
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <!-- Admin links are updated to point to the main folder -->
                    <a href="admin_dashboard.php">Admin Dashboard</a>
                <?php endif; ?>
                
                <a href="logout.php">Logout</a>

            <?php else: ?>
                <a href="register.php">Register</a>
                <a href="login.php">Login</a>
            <?php endif; ?>
        </nav>
    </header>