<?php
require_once 'includes/config.php';
$db = getDB();

$password = 'password';
$hash = password_hash($password, PASSWORD_BCRYPT);

// Update all demo users with the correct password hash
$users = ['admin@debatehub.com', 'marcus@example.com', 'alex@example.com', 'sofia@example.com', 'mod@debatehub.com'];

echo "<h2>Updating Password Hashes</h2>";
foreach ($users as $email) {
    $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
    $stmt->execute([$hash, $email]);
    echo "<p>✅ Updated: $email</p>";
}

echo "<h2>Verification</h2>";
$verify = password_verify($password, $hash);
echo "<p>Password 'password' now matches: <strong>" . ($verify ? 'YES ✅' : 'NO ❌') . "</strong></p>";

echo "<h2>You can now log in with:</h2>";
echo "<ul>";
echo "<li><strong>Admin:</strong> admin@debatehub.com / password</li>";
echo "<li><strong>User:</strong> marcus@example.com / password</li>";
echo "<li><strong>Moderator:</strong> mod@debatehub.com / password</li>";
echo "</ul>";

echo "<p><a href='login.php'>Go to Login Page</a></p>";
?>
