<?php
require_once 'includes/config.php';
$db = getDB();

echo "<h2>Admin Users in Database:</h2><pre>";
$users = $db->query("SELECT id, username, email, password_hash, role_id FROM users WHERE role_id=1 OR email LIKE '%admin%'")->fetchAll();
print_r($users);

echo "\n\nTest Password Verification:\n";
$testHash = '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
$testPassword = 'password';
$result = password_verify($testPassword, $testHash);
echo "Password 'password' matches hash: " . ($result ? 'YES' : 'NO') . "\n";

?>
</pre>
