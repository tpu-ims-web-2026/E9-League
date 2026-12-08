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

$total_matches_played = 0;
$total_goals = 0;

// 4. Calculate standings dynamically from match results
foreach ($matches as $match) {
    $home_id = $match['home_team_id'];
    $away_id = $match['away_team_id'];

    if (!isset($standings[$home_id]) || !isset($standings[$away_id])) {
        continue;
    }

    $home_goals = (int)$match['home_score'];
    $away_goals = (int)$match['away_score'];

    $total_matches_played++;
    $total_goals += ($home_goals + $away_goals);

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

$total_teams = count($standings);
$leader = ($total_teams > 0 && $standings[0]['played'] > 0) ? $standings[0] : null;

function team_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    if (!$parts || $parts[0] === '') {
        return 'TM';
    }
    if (count($parts) >= 2) {
        return strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
    }
    return strtoupper(mb_substr($parts[0], 0, 2));
}
?>

        <main>
            <section class="stats-grid" aria-label="League Summary">
                <div class="stat-card">
                    <div class="stat-label">League Leader</div>
                    <div class="stat-value gold"><?php echo $leader ? htmlspecialchars($leader['name'], ENT_QUOTES, 'UTF-8') : '—'; ?></div>
                    <div class="stat-meta"><?php echo $leader ? $leader['points'] . ' pts · ' . $leader['won'] . 'W ' . $leader['drawn'] . 'D ' . $leader['lost'] . 'L' : 'No matches played'; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Registered Teams</div>
                    <div class="stat-value"><?php echo $total_teams; ?></div>
                    <div class="stat-meta">Active clubs this season</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Matches Played</div>
                    <div class="stat-value accent"><?php echo $total_matches_played; ?></div>
                    <div class="stat-meta">Completed results</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total Goals</div>
                    <div class="stat-value"><?php echo $total_goals; ?></div>
                    <div class="stat-meta"><?php echo $total_matches_played > 0 ? number_format($total_goals / $total_matches_played, 1) . ' goals / match' : 'Season kickoff'; ?></div>
                </div>
            </section>

            <section class="card">
                <div class="section-header">
                    <div>
                        <h2>Current Standings</h2>
                        <p class="section-subtitle">Calculated live from official match results on every visit.</p>
                    </div>
                    <span class="live-badge">
                        <span class="live-dot"></span>
                        Live Table
                    </span>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Pos</th>
                                <th class="col-left">Team</th>
                                <th>P</th>
                                <th>W</th>
                                <th>D</th>
                                <th>L</th>
                                <th>GD</th>
                                <th>Pts</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($total_teams > 0): ?>
                            <?php
                            $position = 1;
                            foreach ($standings as $teamStat):
                                $rank_class = $position <= 3 ? 'rank-' . $position : '';
                                $logo_class = ($position === 1 && $teamStat['played'] > 0) ? 'team-logo champion-logo' : 'team-logo';
                                $gd = $teamStat['gd'];
                                $gd_class = $gd > 0 ? 'gd-pos' : ($gd < 0 ? 'gd-neg' : 'gd-zero');
                                $gd_display = $gd > 0 ? '+' . $gd : (string)$gd;
                            ?>
                                <tr>
                                    <td><span class="rank-badge <?php echo $rank_class; ?>"><?php echo $position; ?></span></td>
                                    <td class="col-left">
                                        <div class="team-cell">
                                            <?php if (!empty($teamStat['logo_path'])): ?>
                                                <img src="<?php echo htmlspecialchars($teamStat['logo_path'], ENT_QUOTES, 'UTF-8'); ?>" alt="Logo" class="<?php echo $logo_class; ?>">
                                            <?php else: ?>
                                                <span class="team-avatar"><?php echo htmlspecialchars(team_initials($teamStat['name']), ENT_QUOTES, 'UTF-8'); ?></span>
                                            <?php endif; ?>
                                            <span><?php echo htmlspecialchars($teamStat['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        </div>
                                    </td>
                                    <td><?php echo $teamStat['played']; ?></td>
                                    <td><?php echo $teamStat['won']; ?></td>
                                    <td><?php echo $teamStat['drawn']; ?></td>
                                    <td><?php echo $teamStat['lost']; ?></td>
                                    <td><span class="gd-pill <?php echo $gd_class; ?>"><?php echo $gd_display; ?></span></td>
                                    <td><span class="points-pill"><?php echo $teamStat['points']; ?></span></td>
                                </tr>
                            <?php
                                $position++;
                            endforeach;
                            ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="empty-cell">No teams found yet.</td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
<?php include 'footer.php'; ?>
