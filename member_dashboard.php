<?php
session_start();
// Security Check: If they are not logged in at all, kick them to the login page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require 'config.php';
$user_id = $_SESSION['user_id'];

// Handle the form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['favourite_team'])) {
    $fav_team_id = filter_var($_POST['favourite_team'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($fav_team_id === false) {
        $error_message = "Please choose a valid team.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM teams WHERE id = ?");
            $stmt->execute([$fav_team_id]);
            if (!$stmt->fetch()) {
                $error_message = "Selected team was not found.";
            } else {
                // Update the favourite_team_id column for this specific user
                $stmt = $pdo->prepare("UPDATE users SET favourite_team_id = ? WHERE id = ?");
                $stmt->execute([$fav_team_id, $user_id]);
                $success_message = "Favourite team updated successfully!";
            }
        } catch (PDOException $e) {
            $error_message = "Could not update favourite team. Please try again.";
        }
    }
}

// Fetch the user's current favourite team so we can pre-select it in the dropdown
$stmt = $pdo->prepare("SELECT favourite_team_id FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$current_fav_id = $user['favourite_team_id'] ?? null;

// Fetch all teams to populate the dropdown menu
$stmt = $pdo->query("SELECT id, name FROM teams ORDER BY name ASC");
$teams = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'header.php';
?>

<main>
    <section class="card card-narrow">
        <div class="section-header">
            <div>
                <h2>User Preferences</h2>
                <p class="section-subtitle">Your favourite team's matches appear first on the Fixtures page.</p>
            </div>
        </div>

        <?php if (isset($success_message)): ?>
            <p class="alert-success"><?php echo htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <?php if (isset($error_message)): ?>
            <p class="alert-error"><?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <form action="member_dashboard.php" method="post">
            <label for="favourite_team">Favourite Team</label>
            <select id="favourite_team" name="favourite_team" required>
                <option value="">-- Choose your team --</option>
                <?php foreach ($teams as $team): ?>
                    <option value="<?php echo (int)$team['id']; ?>" <?php if ((int)$current_fav_id === (int)$team['id']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($team['name'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <div class="form-actions">
                <input type="submit" value="Update Preferences" style="width: 100%;">
            </div>
        </form>
    </section>
</main>
<?php include 'footer.php'; ?>
