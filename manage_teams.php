<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: index.php");
    exit();
}

require 'config.php';

/**
 * Validate and store an uploaded team logo (image MIME type, max 1 MB).
 */
function handle_logo_upload(array $file): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['path' => null, 'error' => 'Please select a team logo image to upload.'];
    }

    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['path' => null, 'error' => 'Logo file must be 1 MB or smaller.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['path' => null, 'error' => 'Please upload a valid image file.'];
    }

    if (($file['size'] ?? 0) > 1048576) {
        return ['path' => null, 'error' => 'Logo file must be 1 MB or smaller.'];
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        return ['path' => null, 'error' => 'Invalid file upload.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed_types = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed_types[$mime])) {
        return ['path' => null, 'error' => 'Invalid file type. Only JPG, PNG, GIF, and WEBP images are allowed.'];
    }

    if (!is_dir('uploads')) {
        mkdir('uploads', 0755, true);
    }

    $target_file = 'uploads/team_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowed_types[$mime];

    if (!move_uploaded_file($file['tmp_name'], $target_file)) {
        return ['path' => null, 'error' => 'Sorry, there was an error saving your uploaded file.'];
    }

    return ['path' => $target_file, 'error' => null];
}

/**
 * Remove a local team logo stored inside uploads/.
 */
function delete_local_logo(?string $path): void
{
    if ($path !== null && strpos($path, 'uploads/') === 0 && is_file($path)) {
        @unlink($path);
    }
}

$edit_team = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Delete Team
    if (isset($_POST['delete_team_id'])) {
        $team_id_to_delete = filter_var($_POST['delete_team_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($team_id_to_delete === false) {
            $error_message = "Invalid team selected.";
        } else {
            try {
                $stmt = $pdo->prepare("SELECT logo_path FROM teams WHERE id = ?");
                $stmt->execute([$team_id_to_delete]);
                $existing = $stmt->fetch(PDO::FETCH_ASSOC);

                // Note: If a team has matches linked to it, SQL will block deletion
                // via the foreign key constraint to protect match history.
                $stmt = $pdo->prepare("DELETE FROM teams WHERE id = ?");
                $stmt->execute([$team_id_to_delete]);

                if ($existing && $stmt->rowCount() > 0) {
                    delete_local_logo($existing['logo_path']);
                }
                $success_message = "Team deleted successfully!";
            } catch (PDOException $e) {
                $error_message = "Cannot delete this team. It might have matches attached to it!";
            }
        }
    }
    // 2. Update Team
    elseif (($_POST['action'] ?? '') === 'update_team') {
        $edit_team_id = filter_var($_POST['edit_team_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $team_name = trim($_POST['team_name'] ?? '');

        if ($edit_team_id === false) {
            $error_message = "Invalid team selected for editing.";
        } else {
            $stmt = $pdo->prepare("SELECT id, name, logo_path FROM teams WHERE id = ?");
            $stmt->execute([$edit_team_id]);
            $current_team = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$current_team) {
                $error_message = "Team not found.";
            } elseif ($team_name === '') {
                $error_message = "Team name is required.";
                $edit_team = $current_team;
                $edit_team['name'] = $team_name;
            } elseif (mb_strlen($team_name) > 100) {
                $error_message = "Team name must be 100 characters or fewer.";
                $edit_team = $current_team;
                $edit_team['name'] = $team_name;
            } else {
                $has_new_logo = isset($_FILES['team_logo']) && $_FILES['team_logo']['error'] !== UPLOAD_ERR_NO_FILE;
                $new_logo_path = null;

                if ($has_new_logo) {
                    $upload = handle_logo_upload($_FILES['team_logo']);
                    if ($upload['error'] !== null) {
                        $error_message = $upload['error'];
                        $edit_team = $current_team;
                        $edit_team['name'] = $team_name;
                    } else {
                        $new_logo_path = $upload['path'];
                    }
                }

                if (!isset($error_message)) {
                    try {
                        if ($new_logo_path !== null) {
                            $stmt = $pdo->prepare("UPDATE teams SET name = ?, logo_path = ? WHERE id = ?");
                            $stmt->execute([$team_name, $new_logo_path, $edit_team_id]);
                            delete_local_logo($current_team['logo_path']);
                        } else {
                            $stmt = $pdo->prepare("UPDATE teams SET name = ? WHERE id = ?");
                            $stmt->execute([$team_name, $edit_team_id]);
                        }
                        $success_message = "Team updated successfully!";
                        $edit_team = null;
                    } catch (PDOException $e) {
                        if ($new_logo_path !== null) {
                            delete_local_logo($new_logo_path);
                        }
                        $error_message = "Could not update team. A team with that name may already exist.";
                        $edit_team = $current_team;
                        $edit_team['name'] = $team_name;
                    }
                }
            }
        }
    }
    // 3. Add Team
    elseif (isset($_POST['team_name'])) {
        $team_name = trim($_POST['team_name'] ?? '');

        if ($team_name === '') {
            $error_message = "Team name is required.";
        } elseif (mb_strlen($team_name) > 100) {
            $error_message = "Team name must be 100 characters or fewer.";
        } else {
            $upload = handle_logo_upload($_FILES['team_logo'] ?? []);

            if ($upload['error'] !== null) {
                $error_message = $upload['error'];
            } else {
                try {
                    $stmt = $pdo->prepare("INSERT INTO teams (name, logo_path) VALUES (?, ?)");
                    $stmt->execute([$team_name, $upload['path']]);
                    $success_message = "Team added successfully!";
                } catch (PDOException $e) {
                    delete_local_logo($upload['path']);
                    $error_message = "Could not add team. A team with that name may already exist.";
                }
            }
        }
    }
} elseif (isset($_GET['edit'])) {
    $edit_id = filter_var($_GET['edit'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($edit_id !== false) {
        $stmt = $pdo->prepare("SELECT id, name, logo_path FROM teams WHERE id = ?");
        $stmt->execute([$edit_id]);
        $found_team = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($found_team) {
            $edit_team = $found_team;
        } else {
            $error_message = "Team not found.";
        }
    }
}
?>
<?php include 'header.php'; ?>

        <main>
            <section class="card">
                <div class="section-header">
                    <div>
                        <h2><?php echo $edit_team ? 'Edit Team' : 'Add a New Team'; ?></h2>
                        <p class="section-subtitle">Logos are validated server-side (JPG, PNG, GIF, WEBP — max 1 MB).</p>
                    </div>
                </div>

                <?php if (isset($success_message)): ?>
                    <p class="alert-success"><?php echo htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>
                <?php if (isset($error_message)): ?>
                    <p class="alert-error"><?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>

                <form action="manage_teams.php" method="post" enctype="multipart/form-data">
                    <?php if ($edit_team): ?>
                        <input type="hidden" name="action" value="update_team">
                        <input type="hidden" name="edit_team_id" value="<?php echo (int)$edit_team['id']; ?>">
                    <?php endif; ?>

                    <label for="team_name">Team Name</label>
                    <input type="text" id="team_name" name="team_name" maxlength="100" value="<?php echo $edit_team ? htmlspecialchars($edit_team['name'], ENT_QUOTES, 'UTF-8') : ''; ?>" required>

                    <?php if ($edit_team && !empty($edit_team['logo_path'])): ?>
                        <div class="current-logo-box">
                            <img src="<?php echo htmlspecialchars($edit_team['logo_path'], ENT_QUOTES, 'UTF-8'); ?>" alt="Current Logo">
                            <span>Current Team Logo</span>
                        </div>
                    <?php endif; ?>

                    <label for="team_logo">
                        <?php echo $edit_team ? 'Replace Team Logo (optional, JPG, PNG, GIF, WEBP — max 1 MB)' : 'Upload Team Logo (JPG, PNG, GIF, WEBP — max 1 MB)'; ?>
                    </label>
                    <input type="file" id="team_logo" name="team_logo" accept=".jpg,.jpeg,.png,.gif,.webp,image/jpeg,image/png,image/gif,image/webp" <?php echo $edit_team ? '' : 'required'; ?>>

                    <div class="form-actions">
                        <input type="submit" value="<?php echo $edit_team ? 'Update Team' : 'Add Team'; ?>">
                        <?php if ($edit_team): ?>
                            <a href="manage_teams.php" class="btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="card">
                <div class="section-header">
                    <div>
                        <h2>Existing Teams</h2>
                        <p class="section-subtitle">Edit team names/logos or remove unused teams.</p>
                    </div>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Logo</th>
                                <th class="col-left">Team Name</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->query("SELECT id, name, logo_path FROM teams ORDER BY name ASC");
                            $teams = $stmt->fetchAll(PDO::FETCH_ASSOC);

                            foreach ($teams as $team):
                            ?>
                            <tr>
                                <td>
                                    <?php if (!empty($team['logo_path'])): ?>
                                        <img src="<?php echo htmlspecialchars($team['logo_path'], ENT_QUOTES, 'UTF-8'); ?>" alt="Logo" class="team-logo">
                                    <?php else: ?>
                                        <span class="team-avatar"><?php echo htmlspecialchars(strtoupper(mb_substr($team['name'], 0, 2)), ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="col-left"><strong><?php echo htmlspecialchars($team['name'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                                <td>
                                    <div class="actions-cell">
                                        <a href="manage_teams.php?edit=<?php echo (int)$team['id']; ?>" class="btn-edit">Edit</a>
                                        <form action="manage_teams.php" method="post" class="inline-form">
                                            <input type="hidden" name="delete_team_id" value="<?php echo (int)$team['id']; ?>">
                                            <input type="submit" value="Delete" class="btn-delete" onclick="return confirm('Are you sure you want to delete this team?');">
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
<?php include 'footer.php'; ?>
