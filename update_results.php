<?php
session_start();
// 1. Security Check: Kick out non-admins
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

require 'db_connect.php';

// 2. Handle the Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $home_team = $_POST['home_team'];
    $away_team = $_POST['away_team'];
    $home_score = $_POST['home_score'];
    $away_score = $_POST['away_score'];
    $match_date = $_POST['match_date'];

    // Validation: A team cannot play against itself
    if ($home_team === $away_team) {
        $error_message = "A team cannot play against itself. Please select different teams.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO matches (home_team_id, away_team_id, home_score, away_score, match_date) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$home_team, $away_team, $home_score, $away_score, $match_date]);
            $success_message = "Match result added successfully!";
        } catch(PDOException $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    }
}

// 3. Fetch all teams to populate the dropdown menus
$stmt = $pdo->query("SELECT id, name FROM teams ORDER BY name ASC");
$teams = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'header.php';
?>

<main>
    <section>
        <h2>Add Match Result</h2>
        
        <?php if (isset($success_message)) echo "<p style='color: green;'>$success_message</p>"; ?>
        <?php if (isset($error_message)) echo "<p style='color: red;'>$error_message</p>"; ?>

        <form action="" method="post">
            
            <!-- Home Team Dropdown -->
            <label for="home_team">Home Team:</label>
            <select name="home_team" id="home_team" required>
                <option value="">-- Select Home Team --</option>
                <?php foreach ($teams as $team): ?>
                    <option value="<?php echo $team['id']; ?>"><?php echo htmlspecialchars($team['name']); ?></option>
                <?php endforeach; ?>
            </select><br><br>

            <label for="home_score">Home Score:</label>
            <input type="number" name="home_score" id="home_score" min="0" required><br><br>

            <!-- Away Team Dropdown -->
            <label for="away_team">Away Team:</label>
            <select name="away_team" id="away_team" required>
                <option value="">-- Select Away Team --</option>
                <?php foreach ($teams as $team): ?>
                    <option value="<?php echo $team['id']; ?>"><?php echo htmlspecialchars($team['name']); ?></option>
                <?php endforeach; ?>
            </select><br><br>

            <label for="away_score">Away Score:</label>
            <input type="number" name="away_score" id="away_score" min="0" required><br><br>

            <label for="match_date">Match Date & Time:</label>
            <input type="datetime-local" name="match_date" id="match_date" required><br><br>

            <input type="submit" value="Save Result">
        </form>
    </section>
</main>
<?php include 'footer.php'; ?>