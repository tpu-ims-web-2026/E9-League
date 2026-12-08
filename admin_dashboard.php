<?php
session_start();
// If the user is not logged in, OR if their role is not 'admin', kick them out!
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: index.php");
    exit();
}
?>
<?php include 'header.php'; ?>
        <main>
            <section class="card">
                <div class="section-header">
                    <div>
                        <h2>Admin Dashboard</h2>
                        <p class="section-subtitle">Manage registered clubs, logos, fixtures, and match results.</p>
                    </div>
                </div>

                <div class="admin-grid">
                    <a href="update_results.php" class="admin-tile">
                        <div class="admin-tile-title">Update Results &amp; Fixtures</div>
                        <div class="admin-tile-desc">Schedule upcoming matches, enter scores, edit results, or remove fixtures.</div>
                    </a>
                    <a href="manage_teams.php" class="admin-tile">
                        <div class="admin-tile-title">Manage Teams &amp; Logos</div>
                        <div class="admin-tile-desc">Add new teams, upload validated club logos (max 1 MB), rename, or delete teams.</div>
                    </a>
                </div>
            </section>
        </main>
<?php include 'footer.php'; ?>
