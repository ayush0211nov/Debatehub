<?php
require_once 'includes/config.php';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Session Debug</title>
    <style>body { font-family: Arial; padding: 20px; background: #0a0a0f; color: #e8e8f0; }</style>
</head>
<body>
<h2>Session Debug Info</h2>
<pre style="background: #1c1c27; padding: 15px; border-radius: 8px; overflow-x: auto;">
<?php
echo "=== SESSION CONTENTS ===\n";
print_r($_SESSION);
echo "\n=== FUNCTIONS ===\n";
echo "isLoggedIn(): " . (isLoggedIn() ? 'TRUE' : 'FALSE') . "\n";
echo "isAdmin(): " . (isAdmin() ? 'TRUE' : 'FALSE') . "\n";
echo "isModerator(): " . (isModerator() ? 'TRUE' : 'FALSE') . "\n";
if (isLoggedIn()) {
    echo "\nLogged in as: " . $_SESSION['username'] . " (Role: " . $_SESSION['role'] . ")\n";
}
?>
</pre>
<hr>
<a href="index.php">Back to Home</a> | <a href="logout.php">Logout</a>
</body>
</html>
