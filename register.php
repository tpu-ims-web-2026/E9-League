<?php
require 'db_connect.php';

// Check if the form was submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];

    // SECURITY: Never save plain text passwords. We hash them.
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    try {
        // By default, the database makes everyone a 'member'
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$username, $email, $hashed_password]);
        
        // Redirect to login page after successful registration
        header("Location: login.php");
        exit();
    } catch(PDOException $e) {
        $error = "Error: Username or Email might already exist.";
    }
}
?>

<?php include 'header.php'; ?>
        <main>
            <section>
                <h2>Registration Form</h2>
                <form action="register.php" method="post">
                    <label for="username">Username:</label>
                    <input type="text" id="username" name="username" required><br><br>

                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required><br><br>

                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required><br><br>

                    <input type="submit" value="Register">
                </form>
            </section>
        </main>
<?php include 'footer.php'; ?>