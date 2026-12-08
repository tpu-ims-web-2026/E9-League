<?php
session_start();
// Security Check: If they are not logged in at all, kick them to the login page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require 'db_connect.php';
$user_id = $_SESSION['user_id'];

// Handle the form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['favourite_team'])) {
    $fav_team_id = $_POST['favourite_team'];
    
    try {
        // Update the favourite_team_id column for this specific user
        $stmt = $pdo->prepare("UPDATE users SET favourite_team_id = ? WHERE id = ?");
        $stmt->execute([$fav_team_id, $user_id]);
        $success_message = "Favourite team updated successfully!";
    } catch(PDOException $e) {
        $error_message = "Database error: " . $e->getMessage();
    }
}

// Fetch the user's current favourite team so we can pre-select it in the dropdown
$stmt = $pdo->prepare("SELECT favourite_team_id FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$current_fav_id = $user['favourite_team_id'];

// Fetch all teams to populate the dropdown menu
$stmt = $pdo->query("SELECT id, name FROM teams ORDER BY name ASC");
$teams = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'header.php';
?>

<main>
    <section>
        <h2>Update Preferences</h2>
        
        <?php if (isset($success_message)) echo "<p style='color: green;'>$success_message</p>"; ?>
        <?php if (isset($error_message)) echo "<p style='color: red;'>$error_message</p>"; ?>

        <form action="" method="post">
            <label for="favourite_team">Favourite Team:</label>
            <select id="favourite_team" name="favourite_team" required>
                <option value="">-- Choose your team --</option>
                <?php foreach ($teams as $team): ?>
                    <!-- If the team matches the user's favourite, add the 'selected' attribute -->
                    <option value="<?php echo $team['id']; ?>" <?php if ($current_fav_id == $team['id']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($team['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select><br><br>

            <input type="submit" value="Update Preferences">
        </form>
    </section>
</main>
<?php include 'footer.php'; ?>