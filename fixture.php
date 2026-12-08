<?php
session_start();
require 'config.php';

// 1. Get the current user's favourite team (if they are logged in)
$fav_team_id = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT favourite_team_id FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        $fav_team_id = $user['favourite_team_id'];
    }
}

// 2. Handle the Search feature
$where = "";
$params = [];
if (isset($_GET['search']) && trim($_GET['search']) !== '') {
    $search_term = trim($_GET['search']);
    $where = "WHERE t1.name LIKE ? OR t2.name LIKE ?";
    $params[] = "%$search_term%";
    $params[] = "%$search_term%";
}

// 3. Build ORDER BY (pin favourite team first using bound parameters)
$order_by = "m.match_date DESC";
if ($fav_team_id !== null) {
    $order_by = "(t1.id = ? OR t2.id = ?) DESC, m.match_date DESC";
    $params[] = (int)$fav_team_id;
    $params[] = (int)$fav_team_id;
}

// 4. Fetch matches with a fully prepared statement
$sql = "SELECT m.match_date, m.home_score, m.away_score,
               t1.name AS home_name, t1.id AS home_id,
               t2.name AS away_name, t2.id AS away_id
        FROM matches m
        JOIN teams t1 ON m.home_team_id = t1.id
        JOIN teams t2 ON m.away_team_id = t2.id
        $where
        ORDER BY $order_by";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$matches = $stmt->fetchAll();

include 'header.php';
?>

<main>
    <section>
        <h2>League Fixtures & Results</h2>
        
        <!-- The Search Form -->
        <form action="fixture.php" method="get" style="margin-bottom: 20px;">
            <input type="text" name="search" placeholder="Search for a team..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search'], ENT_QUOTES, 'UTF-8') : ''; ?>">
            <button type="submit" style="padding: 5px 15px;">Search</button>
            <?php if (isset($_GET['search']) && trim($_GET['search']) !== ''): ?>
                <a href="fixture.php" style="margin-left: 10px; color: #ffcc00; text-decoration: none; font-weight: bold;">Clear</a>
            <?php endif; ?>
        </form>

        <table>
            <thead>
                <tr>
                    <th>Date & Time</th>
                    <th>Home Team</th>
                    <th>Score</th>
                    <th>Away Team</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($matches) > 0): ?>
                    <?php foreach ($matches as $match): ?>
                        <?php 
                        // Visual Bonus: Highlight the row yellow if it features the user's favourite team
                        $is_fav = ($fav_team_id && ($match['home_id'] == $fav_team_id || $match['away_id'] == $fav_team_id));
                        $row_style = $is_fav ? "background-color: #fff3cd; color: #121212; font-weight: bold;" : "";
                        ?>
                        <tr style="<?php echo $row_style; ?>">
                            <td><?php echo date('Y-m-d H:i', strtotime($match['match_date'])); ?></td>
                            <td><?php echo htmlspecialchars($match['home_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <!-- If scores exist, show them. Otherwise show 'vs' for upcoming matches -->
                                <?php 
                                if ($match['home_score'] !== null && $match['away_score'] !== null) {
                                    echo (int)$match['home_score'] . " - " . (int)$match['away_score'];
                                } else {
                                    echo "vs";
                                }
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($match['away_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center;">No matches found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</main>
<?php include 'footer.php'; ?>