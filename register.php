<?php
require 'config.php';

$username = '';
$email = '';

// Check if the form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (mb_strlen($username) < 3 || mb_strlen($username) > 50) {
        $error = "Username must be between 3 and 50 characters.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                $error = "Username or email is already registered.";
            } else {
                // SECURITY: Never save plain text passwords. We hash them.
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // By default, the database makes everyone a 'member'
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
                $stmt->execute([$username, $email, $hashed_password]);

                // Redirect to login page after successful registration
                header("Location: login.php?registered=1");
                exit();
            }
        } catch (PDOException $e) {
            $error = "Username or email is already registered.";
        }
    }
}
?>

<?php include 'header.php'; ?>
        <main>
            <section class="card card-narrow">
                <div class="section-header">
                    <div>
                        <h2>Create Account</h2>
                        <p class="section-subtitle">Join Apex Standings to track your favourite club.</p>
                    </div>
                </div>

                <?php if (isset($error)): ?>
                    <p class="alert-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>

                <form action="register.php" method="post">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" minlength="3" maxlength="50" value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>" required>

                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" required>

                    <label for="password">Password (min 6 characters)</label>
                    <input type="password" id="password" name="password" minlength="6" required>

                    <div class="form-actions">
                        <input type="submit" value="Register" style="width: 100%;">
                    </div>

                    <div class="form-footer-link">
                        Already have an account? <a href="login.php">Sign in</a>
                    </div>
                </form>
            </section>
        </main>
<?php include 'footer.php'; ?>
