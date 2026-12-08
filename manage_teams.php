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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if this is a DELETE request
    if (isset($_POST['delete_team_id'])) {
        $team_id_to_delete = filter_var($_POST['delete_team_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($team_id_to_delete === false) {
            $error_message = "Invalid team selected.";
        } else {
            try {
                // Note: If a team has matches linked to it, SQL will block the deletion
                // to protect your match history (Foreign Key Constraint).
                $stmt = $pdo->prepare("DELETE FROM teams WHERE id = ?");
                $stmt->execute([$team_id_to_delete]);
                $success_message = "Team deleted successfully!";
            } catch (PDOException $e) {
                $error_message = "Cannot delete this team. It might have matches attached to it!";
            }
        }
    }
    // Otherwise, it is an ADD TEAM request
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
                    if (is_file($upload['path'])) {
                        @unlink($upload['path']);
                    }
                    $error_message = "Could not add team. A team with that name may already exist.";
                }
            }
        }
    }
}
?>
<?php include 'header.php'; ?>

        <main>
            <section>
                <h2>Add a New Team</h2>
                <!-- Display messages here -->
                <?php if (isset($success_message)): ?>
                    <p style="color: #00e676;"><?php echo htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>
                <?php if (isset($error_message)): ?>
                    <p style="color: #ff4c4c;"><?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>

                <form action="manage_teams.php" method="post" enctype="multipart/form-data">
                    <label for="team_name">Team Name:</label>
                    <input type="text" id="team_name" name="team_name" maxlength="100" required>

                    <label for="team_logo">Upload Team Logo (JPG, PNG, GIF, WEBP — max 1 MB):</label>
                    <input type="file" id="team_logo" name="team_logo" accept=".jpg,.jpeg,.png,.gif,.webp,image/jpeg,image/png,image/gif,image/webp" required>

                    <input type="submit" value="Add Team">
                </form>
            </section>
            <section>
                <h2>Existing Teams</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Logo</th>
                            <th>Team Name</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Fetch all current teams to display them
                        $stmt = $pdo->query("SELECT id, name, logo_path FROM teams ORDER BY name ASC");
                        $teams = $stmt->fetchAll(PDO::FETCH_ASSOC);

                        foreach ($teams as $team):
                        ?>
                        <tr>
                            <td>
                                <?php if (!empty($team['logo_path'])): ?>
                                    <img src="<?php echo htmlspecialchars($team['logo_path'], ENT_QUOTES, 'UTF-8'); ?>" alt="Logo" style="width: 30px; height: 30px;">
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($team['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <!-- This small form safely sends the ID of the team to delete -->
                                <form action="manage_teams.php" method="post" style="display:inline;">
                                    <input type="hidden" name="delete_team_id" value="<?php echo (int)$team['id']; ?>">
                                    <input type="submit" value="Delete" onclick="return confirm('Are you sure you want to delete this team?');" style="background-color: #dc3545; padding: 5px 10px; font-size: 14px;">
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        </main>
<?php include 'footer.php'; ?>
