<?php
require 'config.php';
include 'header.php';

// 1. Fetch all teams from the database
$stmt = $pdo->query("SELECT id, name, logo_path FROM teams");
$teams = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 2. Initialize dynamic standings array (never stored in the database)
$standings = [];
foreach ($teams as $team) {
    $standings[$team['id']] = [
        'name'      => $team['name'],
        'logo_path' => $team['logo_path'],
        'played'    => 0,
        'won'       => 0,
        'drawn'     => 0,
        'lost'      => 0,
        'gf'        => 0,
        'ga'        => 0,
        'gd'        => 0,
        'points'    => 0,
    ];
}

// 3. Fetch all completed matches (where both scores are recorded)
$stmt = $pdo->query("SELECT home_team_id, away_team_id, home_score, away_score
                     FROM matches
                     WHERE home_score IS NOT NULL AND away_score IS NOT NULL");
$matches = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 4. Calculate standings dynamically from match results
foreach ($matches as $match) {
    $home_id = $match['home_team_id'];
    $away_id = $match['away_team_id'];

    if (!isset($standings[$home_id]) || !isset($standings[$away_id])) {
        continue;
    }

    $home_goals = (int)$match['home_score'];
    $away_goals = (int)$match['away_score'];

    $standings[$home_id]['played']++;
    $standings[$away_id]['played']++;

    $standings[$home_id]['gf'] += $home_goals;
    $standings[$home_id]['ga'] += $away_goals;
    $standings[$away_id]['gf'] += $away_goals;
    $standings[$away_id]['ga'] += $home_goals;

    if ($home_goals > $away_goals) {
        $standings[$home_id]['won']++;
        $standings[$home_id]['points'] += 3;
        $standings[$away_id]['lost']++;
    } elseif ($away_goals > $home_goals) {
        $standings[$away_id]['won']++;
        $standings[$away_id]['points'] += 3;
        $standings[$home_id]['lost']++;
    } else {
        $standings[$home_id]['drawn']++;
        $standings[$away_id]['drawn']++;
        $standings[$home_id]['points'] += 1;
        $standings[$away_id]['points'] += 1;
    }
}

foreach ($standings as &$team_row) {
    $team_row['gd'] = $team_row['gf'] - $team_row['ga'];
}
unset($team_row);

// 5. Sort standings by Points DESC, Goal Difference DESC, Goals For DESC, Name ASC
usort($standings, function ($a, $b) {
    if ($b['points'] !== $a['points']) {
        return $b['points'] <=> $a['points'];
    }
    if ($b['gd'] !== $a['gd']) {
        return $b['gd'] <=> $a['gd'];
    }
    if ($b['gf'] !== $a['gf']) {
        return $b['gf'] <=> $a['gf'];
    }
    return strcasecmp($a['name'], $b['name']);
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
                            <th>GD</th>
                            <th>Points</th>
                        </tr>
                    </thead>
                    <tbody>
            <?php if (count($standings) > 0): ?>
                <?php
                $position = 1;
                foreach ($standings as $teamStat):
                    $logo_class = ($position === 1 && $teamStat['played'] > 0) ? "champion-logo" : "";
                    $gd_display = $teamStat['gd'] > 0 ? '+' . $teamStat['gd'] : (string)$teamStat['gd'];
                ?>
                    <tr>
                        <td><?php echo $position; ?></td>
                        <td>
                            <?php if (!empty($teamStat['logo_path'])): ?>
                                <img src="<?php echo htmlspecialchars($teamStat['logo_path'], ENT_QUOTES, 'UTF-8'); ?>" alt="Logo" class="<?php echo $logo_class; ?>" style="width: 25px; height: 25px; vertical-align: middle; margin-right: 10px;">
                            <?php endif; ?>
                            <?php echo htmlspecialchars($teamStat['name'], ENT_QUOTES, 'UTF-8'); ?>
                        </td>
                        <td><?php echo $teamStat['played']; ?></td>
                        <td><?php echo $teamStat['won']; ?></td>
                        <td><?php echo $teamStat['drawn']; ?></td>
                        <td><?php echo $teamStat['lost']; ?></td>
                        <td><?php echo $gd_display; ?></td>
                        <td><strong><?php echo $teamStat['points']; ?></strong></td>
                    </tr>
                <?php
                    $position++;
                endforeach;
                ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" style="text-align: center;">No teams found yet.</td>
                </tr>
            <?php endif; ?>
                    </tbody>
                </table>
            </section>
        </main>
<?php include 'footer.php'; ?>
