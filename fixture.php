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
    <section class="card">
        <div class="section-header">
            <div>
                <h2>League Fixtures &amp; Results</h2>
                <p class="section-subtitle">Search by club name. Logged-in members see their favourite team pinned first.</p>
            </div>
        </div>

        <!-- The Search Form -->
        <form action="fixture.php" method="get" class="search-bar">
            <input type="text" name="search" placeholder="Search for a team..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search'], ENT_QUOTES, 'UTF-8') : ''; ?>">
            <button type="submit">Search</button>
            <?php if (isset($_GET['search']) && trim($_GET['search']) !== ''): ?>
                <a href="fixture.php" class="btn-secondary">Clear</a>
            <?php endif; ?>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th class="col-left">Date &amp; Time</th>
                        <th>Home Team</th>
                        <th>Score</th>
                        <th>Away Team</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($matches) > 0): ?>
                        <?php foreach ($matches as $match): ?>
                            <?php
                            $is_fav = ($fav_team_id && ($match['home_id'] == $fav_team_id || $match['away_id'] == $fav_team_id));
                            ?>
                            <tr class="<?php echo $is_fav ? 'fav-row' : ''; ?>">
                                <td class="col-left">
                                    <?php echo date('M j, Y · H:i', strtotime($match['match_date'])); ?>
                                    <?php if ($is_fav): ?>
                                        <span class="fav-tag">Favourite</span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?php echo htmlspecialchars($match['home_name'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                                <td>
                                    <?php if ($match['home_score'] !== null && $match['away_score'] !== null): ?>
                                        <span class="score-pill"><?php echo (int)$match['home_score'] . " - " . (int)$match['away_score']; ?></span>
                                    <?php else: ?>
                                        <span class="vs-pill">Upcoming</span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?php echo htmlspecialchars($match['away_name'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="empty-cell">No matches found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<?php include 'footer.php'; ?>
