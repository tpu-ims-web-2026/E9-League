<?php
session_start();
require 'db_connect.php';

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
$search_query = "";
$search_params = [];
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search_term = trim($_GET['search']);
    // We search if the term matches either the Home team OR the Away team
    $search_query = "WHERE t1.name LIKE ? OR t2.name LIKE ?";
    $search_params = ["%$search_term%", "%$search_term%"];
}

// 3. Build the SQL Query
// We JOIN the teams table twice (t1 for home, t2 for away) to fetch the actual team names
$sql = "SELECT m.match_date, m.home_score, m.away_score, 
               t1.name AS home_name, t1.id AS home_id, 
               t2.name AS away_name, t2.id AS away_id
        FROM matches m
        JOIN teams t1 ON m.home_team_id = t1.id
        JOIN teams t2 ON m.away_team_id = t2.id
        $search_query
        ORDER BY ";
        
// 4. Pin the favourite team to the top
if ($fav_team_id) {
    // This evaluates to 1 if it's the favourite team, and 0 if it isn't. 
    // Sorting by DESC pushes the 1s to the very top!
    $sql .= "(t1.id = " . intval($fav_team_id) . " OR t2.id = " . intval($fav_team_id) . ") DESC, ";
}

$sql .= "m.match_date DESC"; // After pinning favourites, sort the rest by newest date

$stmt = $pdo->prepare($sql);
$stmt->execute($search_params);
$matches = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'header.php';
?>

<main>
    <section>
        <h2>League Fixtures & Results</h2>
        
        <!-- The Search Form[cite: 4] -->
        <form action="fixture.php" method="get" style="margin-bottom: 20px;">
            <input type="text" name="search" placeholder="Search for a team..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
            <button type="submit" style="padding: 5px 15px;">Search</button>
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
                            <td><?php echo htmlspecialchars($match['home_name']); ?></td>
                            <td>
                                <!-- If scores exist, show them. Otherwise show 'vs' for upcoming matches -->
                                <?php 
                                if ($match['home_score'] !== null && $match['away_score'] !== null) {
                                    echo $match['home_score'] . " - " . $match['away_score'];
                                } else {
                                    echo "vs";
                                }
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($match['away_name']); ?></td>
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