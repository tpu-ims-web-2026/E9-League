<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

require 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Check if this is a DELETE request
    if (isset($_POST['delete_team_id'])) {
        $team_id_to_delete = $_POST['delete_team_id'];
        
        try {
            // Note: If a team has matches linked to it, SQL will block the deletion 
            // to protect your match history (Foreign Key Constraint).
            $stmt = $pdo->prepare("DELETE FROM teams WHERE id = ?");
            $stmt->execute([$team_id_to_delete]);
            $success_message = "Team deleted successfully!";
        } catch(PDOException $e) {
            $error_message = "Cannot delete this team. It might have matches attached to it!";
        }
    } 
    // Otherwise, it is an ADD TEAM request
    elseif (isset($_POST['team_name'])) {
        $team_name = $_POST['team_name'];
        $target_dir = "uploads/";
        $file_name = basename($_FILES["team_logo"]["name"]);
        $target_file = $target_dir . time() . "_" . $file_name;

        if (move_uploaded_file($_FILES["team_logo"]["tmp_name"], $target_file)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO teams (name, logo_path) VALUES (?, ?)");
                $stmt->execute([$team_name, $target_file]);
                $success_message = "Team added successfully!";
            } catch(PDOException $e) {
                $error_message = "Database error: " . $e->getMessage();
            }
        } else {
            $error_message = "Sorry, there was an error uploading your file.";
        }
    }
}
?>
<?php include 'header.php'; ?>

        <main>
            <section>
                <h2>Add a New Team</h2>
                <!-- Display messages here -->
                <?php if (isset($success_message)) echo "<p style='color: green;'>$success_message</p>"; ?>
                <?php if (isset($error_message)) echo "<p style='color: red;'>$error_message</p>"; ?>

                <form action="" method="post" enctype="multipart/form-data">
                    <label for="team_name">Team Name:</label>
                    <input type="text" id="team_name" name="team_name" required><br></br>
                    
                    <label for="team_logo">Upload Team Logo (JPG/PNG):</label>
                    <input type="file" id="team_logo" name="team_logo" accept="image/*" required><br></br>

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
                            <img src="<?php echo htmlspecialchars($team['logo_path']); ?>" alt="Logo" style="width: 30px; height: 30px;">
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($team['name']); ?></td>
                    <td>
                        <!-- This small form safely sends the ID of the team to delete -->
                        <form action="" method="post" style="display:inline;">
                            <input type="hidden" name="delete_team_id" value="<?php echo $team['id']; ?>">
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