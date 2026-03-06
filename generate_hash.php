<?php
$password = 'password';
$hash = password_hash($password, PASSWORD_BCRYPT);
echo "<h2>Generated Password Hash</h2>";
echo "<p><strong>Password:</strong> password</p>";
echo "<p><strong>Hash:</strong> <code style='background: #1c1c27; padding: 10px; border-radius: 5px; display: block; margin-top: 10px;'>$hash</code></p>";

echo "<h2>Verification Test</h2>";
$verify = password_verify($password, $hash);
echo "<p>Does 'password' match this hash? <strong>" . ($verify ? 'YES ✅' : 'NO ❌') . "</strong></p>";

echo "<h2>SQL to Update Database</h2>";
echo "<p>Run this SQL command in your database:</p>";
echo "<pre style='background: #1c1c27; padding: 15px; border-radius: 5px; overflow-x: auto;'>";
echo "UPDATE users SET password_hash = '" . $hash . "' WHERE email = 'admin@debatehub.com';\n";
echo "UPDATE users SET password_hash = '" . $hash . "' WHERE email IN ('marcus@example.com', 'alex@example.com', 'sofia@example.com', 'mod@debatehub.com');\n";
echo "</pre>";
?>
