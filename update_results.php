<?php
session_start();
// 1. Security Check: Kick out non-admins
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: index.php");
    exit();
}

require 'config.php';

$edit_match = null;

// 2. Handle Form Submissions (Delete, Add, Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_match_id'])) {
        $match_id = filter_var($_POST['delete_match_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($match_id === false) {
            $error_message = "Invalid match selected.";
        } else {
            try {
                $stmt = $pdo->prepare("DELETE FROM matches WHERE id = ?");
                $stmt->execute([$match_id]);
                $success_message = "Match deleted successfully!";
            } catch (PDOException $e) {
                $error_message = "Could not delete the match.";
            }
        }
    } elseif (isset($_POST['save_match'])) {
        $edit_match_id = null;
        if (!empty($_POST['edit_match_id'])) {
            $parsed_id = filter_var($_POST['edit_match_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($parsed_id === false) {
                $error_message = "Invalid match selected for editing.";
            } else {
                $edit_match_id = $parsed_id;
            }
        }

        $home_team = filter_var($_POST['home_team'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $away_team = filter_var($_POST['away_team'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $home_score_raw = trim($_POST['home_score'] ?? '');
        $away_score_raw = trim($_POST['away_score'] ?? '');
        $match_date_raw = trim($_POST['match_date'] ?? '');

        $home_score = null;
        $away_score = null;
        $match_date = null;

        if (!isset($error_message)) {
            if ($home_team === false || $away_team === false) {
                $error_message = "Please select valid Home and Away teams.";
            } elseif ($home_team === $away_team) {
                $error_message = "A team cannot play against itself. Please select different teams.";
            } else {
                $timestamp = strtotime($match_date_raw);
                if ($match_date_raw === '' || $timestamp === false) {
                    $error_message = "Please enter a valid match date and time.";
                } else {
                    $match_date = date('Y-m-d H:i:s', $timestamp);
                }
            }
        }

        if (!isset($error_message)) {
            if ($home_score_raw === '' && $away_score_raw === '') {
                $home_score = null;
                $away_score = null;
            } elseif ($home_score_raw !== '' && $away_score_raw !== '') {
                $valid_home = filter_var($home_score_raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
                $valid_away = filter_var($away_score_raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
                if ($valid_home === false || $valid_away === false) {
                    $error_message = "Enter valid non-negative scores for both teams, or leave both blank for an upcoming fixture.";
                } else {
                    $home_score = $valid_home;
                    $away_score = $valid_away;
                }
            } else {
                $error_message = "Enter valid non-negative scores for both teams, or leave both blank for an upcoming fixture.";
            }
        }

        if (!isset($error_message)) {
            try {
                if ($edit_match_id !== null) {
                    $stmt = $pdo->prepare("UPDATE matches SET home_team_id = ?, away_team_id = ?, home_score = ?, away_score = ?, match_date = ? WHERE id = ?");
                    $stmt->execute([$home_team, $away_team, $home_score, $away_score, $match_date, $edit_match_id]);
                    $success_message = "Match updated successfully!";
                    $edit_match = null;
                } else {
                    $stmt = $pdo->prepare("INSERT INTO matches (home_team_id, away_team_id, home_score, away_score, match_date) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$home_team, $away_team, $home_score, $away_score, $match_date]);
                    $success_message = "Match saved successfully!";
                }
            } catch (PDOException $e) {
                $error_message = "Could not save match. Please check the selected teams and try again.";
            }
        }

        if (isset($error_message) && $edit_match_id !== null) {
            $edit_match = [
                'id'           => $edit_match_id,
                'home_team_id' => $home_team ?: '',
                'away_team_id' => $away_team ?: '',
                'home_score'   => $home_score_raw,
                'away_score'   => $away_score_raw,
                'match_date'   => $match_date_raw,
            ];
        }
    }
} elseif (isset($_GET['edit'])) {
    $edit_id = filter_var($_GET['edit'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($edit_id !== false) {
        $stmt = $pdo->prepare("SELECT id, home_team_id, away_team_id, home_score, away_score, match_date FROM matches WHERE id = ?");
        $stmt->execute([$edit_id]);
        $found_match = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($found_match) {
            $edit_match = $found_match;
        } else {
            $error_message = "Match not found.";
        }
    }
}

// 3. Fetch all teams to populate the dropdown menus
$stmt = $pdo->query("SELECT id, name FROM teams ORDER BY name ASC");
$teams = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 4. Fetch all matches for the management table
$stmt = $pdo->query("SELECT m.id, m.match_date, m.home_score, m.away_score,
                            t1.name AS home_name, t2.name AS away_name
                     FROM matches m
                     JOIN teams t1 ON m.home_team_id = t1.id
                     JOIN teams t2 ON m.away_team_id = t2.id
                     ORDER BY m.match_date DESC");
$matches = $stmt->fetchAll(PDO::FETCH_ASSOC);

$form_match_date = '';
if ($edit_match && !empty($edit_match['match_date'])) {
    $ts = strtotime($edit_match['match_date']);
    if ($ts !== false) {
        $form_match_date = date('Y-m-d\TH:i', $ts);
    }
}

include 'header.php';
?>

<main>
    <section>
        <h2><?php echo $edit_match ? 'Edit Match Result' : 'Add Match / Fixture'; ?></h2>

        <?php if (isset($success_message)): ?>
            <p style="color: #00e676;"><?php echo htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <?php if (isset($error_message)): ?>
            <p style="color: #ff4c4c;"><?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <form action="update_results.php" method="post">
            <?php if ($edit_match): ?>
                <input type="hidden" name="edit_match_id" value="<?php echo (int)$edit_match['id']; ?>">
            <?php endif; ?>

            <!-- Home Team Dropdown -->
            <label for="home_team">Home Team:</label>
            <select name="home_team" id="home_team" required>
                <option value="">-- Select Home Team --</option>
                <?php foreach ($teams as $team): ?>
                    <option value="<?php echo (int)$team['id']; ?>" <?php if ($edit_match && (int)$edit_match['home_team_id'] === (int)$team['id']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($team['name'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="home_score">Home Score (optional — leave both scores blank for an upcoming fixture):</label>
            <input type="number" name="home_score" id="home_score" min="0" value="<?php echo ($edit_match && $edit_match['home_score'] !== null && $edit_match['home_score'] !== '') ? htmlspecialchars((string)$edit_match['home_score'], ENT_QUOTES, 'UTF-8') : ''; ?>">

            <!-- Away Team Dropdown -->
            <label for="away_team">Away Team:</label>
            <select name="away_team" id="away_team" required>
                <option value="">-- Select Away Team --</option>
                <?php foreach ($teams as $team): ?>
                    <option value="<?php echo (int)$team['id']; ?>" <?php if ($edit_match && (int)$edit_match['away_team_id'] === (int)$team['id']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($team['name'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="away_score">Away Score:</label>
            <input type="number" name="away_score" id="away_score" min="0" value="<?php echo ($edit_match && $edit_match['away_score'] !== null && $edit_match['away_score'] !== '') ? htmlspecialchars((string)$edit_match['away_score'], ENT_QUOTES, 'UTF-8') : ''; ?>">

            <label for="match_date">Match Date & Time:</label>
            <input type="datetime-local" name="match_date" id="match_date" value="<?php echo htmlspecialchars($form_match_date, ENT_QUOTES, 'UTF-8'); ?>" required>

            <input type="submit" name="save_match" value="<?php echo $edit_match ? 'Update Match' : 'Save Match'; ?>">
            <?php if ($edit_match): ?>
                <a href="update_results.php" style="margin-left: 12px; color: #ffcc00; text-decoration: none; font-weight: bold;">Cancel</a>
            <?php endif; ?>
        </form>
    </section>

    <section>
        <h2>Existing Matches &amp; Fixtures</h2>
        <table>
            <thead>
                <tr>
                    <th>Date &amp; Time</th>
                    <th>Home Team</th>
                    <th>Score</th>
                    <th>Away Team</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($matches) > 0): ?>
                    <?php foreach ($matches as $match): ?>
                        <tr>
                            <td><?php echo date('Y-m-d H:i', strtotime($match['match_date'])); ?></td>
                            <td><?php echo htmlspecialchars($match['home_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <?php
                                if ($match['home_score'] !== null && $match['away_score'] !== null) {
                                    echo (int)$match['home_score'] . " - " . (int)$match['away_score'];
                                } else {
                                    echo "vs";
                                }
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($match['away_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <a href="update_results.php?edit=<?php echo (int)$match['id']; ?>" style="display: inline-block; background-color: #ffcc00; color: #121212; padding: 5px 10px; font-size: 14px; font-weight: bold; text-decoration: none; border-radius: 4px; margin-right: 6px; text-transform: uppercase;">Edit</a>
                                <form action="update_results.php" method="post" style="display:inline;">
                                    <input type="hidden" name="delete_match_id" value="<?php echo (int)$match['id']; ?>">
                                    <input type="submit" value="Delete" onclick="return confirm('Are you sure you want to delete this match?');" style="background-color: #dc3545; color: #fff; padding: 5px 10px; font-size: 14px;">
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align: center;">No matches recorded yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</main>
<?php include 'footer.php'; ?>
