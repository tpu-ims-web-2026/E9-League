<?php
session_start();
require 'config.php';

$step = 1; // Default to the first step (verification)
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ACTION 1: Verify the account exists and store its ID safely in $_SESSION
    if (isset($_POST['verify_account'])) {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Please enter a valid username and email address.";
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND email = ?");
            $stmt->execute([$username, $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                $_SESSION['reset_user_id'] = (int)$user['id'];
                $step = 2; // Identity verified, move to password reset
            } else {
                $error_message = "No account matches that username and email combination.";
            }
        }
    }
    // ACTION 2: Save the new password using the server-side session ID only
    elseif (isset($_POST['reset_password'])) {
        $verified_user_id = $_SESSION['reset_user_id'] ?? null;
        $new_password = $_POST['new_password'] ?? '';

        if ($verified_user_id === null) {
            $error_message = "Verification expired. Please verify your identity again.";
            $step = 1;
        } elseif (strlen($new_password) < 6) {
            $error_message = "New password must be at least 6 characters long.";
            $step = 2;
        } else {
            // Hash the new password securely
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $verified_user_id]);

            unset($_SESSION['reset_user_id']);
            $step = 3; // Success state
        }
    }
}

include 'header.php';
?>

<main>
    <section class="card card-narrow">
        <div class="section-header">
            <div>
                <h2>Reset Password</h2>
                <p class="section-subtitle">Verify your account details to choose a new password.</p>
            </div>
        </div>

        <?php if (isset($error_message)): ?>
            <p class="alert-error"><?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <!-- STEP 1: Verification Form -->
        <?php if ($step === 1): ?>
            <form action="forgot_password.php" method="post">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>" required>

                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" required>

                <div class="form-actions">
                    <input type="submit" name="verify_account" value="Verify Identity" style="width: 100%;">
                </div>
            </form>

        <!-- STEP 2: New Password Form -->
        <?php elseif ($step === 2): ?>
            <p class="alert-success">Identity verified! Enter your new password below.</p>
            <form action="forgot_password.php" method="post">
                <label for="new_password">New Password (min 6 characters)</label>
                <input type="password" id="new_password" name="new_password" minlength="6" required>

                <div class="form-actions">
                    <input type="submit" name="reset_password" value="Update Password" style="width: 100%;">
                </div>
            </form>

        <!-- STEP 3: Success Message -->
        <?php elseif ($step === 3): ?>
            <p class="alert-success">Your password has been successfully reset.</p>
            <a href="login.php" class="btn" style="width: 100%;">Return to Login</a>
        <?php endif; ?>

    </section>
</main>

<?php include 'footer.php'; ?>
