<?php
session_start(); // This must be called before using $_SESSION
require 'config.php';

$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "Please enter both username and password.";
    } else {
        $stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verify the user exists and the password matches the hash
        if ($user && password_verify($password, $user['password'])) {
            // Regenerate session ID on login to prevent session fixation
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role']; // 'admin' or 'member'

            // Redirect to the home page
            header("Location: index.php");
            exit();
        } else {
            $error = "Invalid username or password.";
        }
    }
}
?>

<?php include 'header.php'; ?>
        <main>
            <section class="card card-narrow">
                <div class="section-header">
                    <div>
                        <h2>Welcome Back</h2>
                        <p class="section-subtitle">Sign in to manage preferences or league data.</p>
                    </div>
                </div>

                <?php if (isset($_GET['registered'])): ?>
                    <p class="alert-success">Registration successful! You can now log in.</p>
                <?php endif; ?>
                <?php if (isset($error)): ?>
                    <p class="alert-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>

                <form action="login.php" method="post">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>" required>

                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>

                    <div class="form-actions">
                        <input type="submit" value="Login" style="width: 100%;">
                    </div>

                    <div class="form-footer-link">
                        <a href="forgot_password.php">Forgot your password?</a>
                    </div>
                </form>
            </section>
        </main>
<?php include 'footer.php'; ?>
