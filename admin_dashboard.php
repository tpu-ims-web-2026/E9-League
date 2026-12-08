<?php
session_start();
// If the user is not logged in, OR if their role is not 'admin', kick them out!
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}
// If they pass the check, the rest of the page will load normally
?>
<?php include 'header.php'; ?>
        <main>
            <section>
                <h2>Admin Dashboard</h2>
                <p>Welcome to the management panel. Here you can manage league fixtures, results, standings, and teams.</p>
            </section>
            <section>
                <h2>Admin Actions</h2>
                <ul>
                    <li><a href="update_results.php">Update Results</a></li>
                    <li><a href="manage_teams.php">Manage Teams</a></li>
                </ul>
            </section>
        </main>
<?php include 'footer.php'; ?>