<?php
require 'db_connect.php';
include 'header.php';

// 2. Fetch all teams from the database (NOW INCLUDING THE LOGO)
$stmt = $pdo->query("SELECT id, name, logo_path FROM teams");
$teams = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Set up the array to track stats
$standings = [];
foreach ($teams as $team) {
    $standings[$team['id']] = [
        'name' => $team['name'],
        'logo_path' => $team['logo_path'], // <-- WE ADDED THIS LINE
        'played' => 0, 'won' => 0, 'drawn' => 0, 'lost' => 0, 'points' => 0
    ];
}

// 4. Fetch all matches that have been played (where score is not NULL)
$stmt = $pdo->query("SELECT home_team_id, away_team_id, home_score, away_score FROM matches WHERE home_score IS NOT NULL");
$matches = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 5. Loop through each match and calculate the points!
foreach ($matches as $match) {
    $home_id = $match['home_team_id'];
    $away_id = $match['away_team_id'];
    $home_goals = $match['home_score'];
    $away_goals = $match['away_score'];

    // Increase 'played' count for both teams
    $standings[$home_id]['played']++;
    $standings[$away_id]['played']++;

    // Determine the winner
    if ($home_goals > $away_goals) {
        $standings[$home_id]['won']++;
        $standings[$home_id]['points'] += 3; // 3 points for a win
        $standings[$away_id]['lost']++;
    } elseif ($away_goals > $home_goals) {
        $standings[$away_id]['won']++;
        $standings[$away_id]['points'] += 3;
        $standings[$home_id]['lost']++;
    } else {
        $standings[$home_id]['drawn']++;
        $standings[$away_id]['drawn']++;
        $standings[$home_id]['points'] += 1; // 1 point for a draw
        $standings[$away_id]['points'] += 1;
    }
}

// 6. Sort the standings array by points (highest to lowest)
usort($standings, function($a, $b) {
    return $b['points'] <=> $a['points'];
});
?>


        <main>
            <section>
                <h2>Current Standings</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Position</th>
                            <th>Team</th>
                            <th>Played</th>
                            <th>Won</th>
                            <th>Drawn</th>
                            <th>Lost</th>
                            <th>Points</th>
                        </tr>
                    </thead>
                    <tbody>
            <?php 
            $position = 1;
            foreach ($standings as $teamStat): 
                // Check for 1st place BEFORE we alter the number
                $logo_class = ($position == 1) ? "champion-logo" : "";
            ?>
                <tr>
                    <td><?php echo $position; ?></td>
                    <td>
                        <?php if (!empty($teamStat['logo_path'])): ?>
                            <img src="<?php echo htmlspecialchars($teamStat['logo_path']); ?>" alt="Logo" class="<?php echo $logo_class; ?>" style="width: 25px; height: 25px; vertical-align: middle; margin-right: 10px;">
                        <?php endif; ?>
                        
                        <?php echo htmlspecialchars($teamStat['name']); ?>
                    </td>
                    <td><?php echo $teamStat['played']; ?></td>
                    <td><?php echo $teamStat['won']; ?></td>
                    <td><?php echo $teamStat['drawn']; ?></td>
                    <td><?php echo $teamStat['lost']; ?></td>
                    <td><strong><?php echo $teamStat['points']; ?></strong></td>
                </tr>
            <?php 
            // NOW we increase the position for the next team
            $position++; 
            endforeach; 
            ?>
        </tbody>
                </table>
            </section>
        </main>
<?php include 'footer.php'; ?>