<?php
require_once 'includes/config.php';
$pageTitle = 'Login';
if (isLoggedIn()) redirect('index.php');
$errors = [];
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        if (empty($email) || empty($password)) {
            $errors[] = 'Please fill in all fields.';
        } else {
            $db = getDB();
            $stmt = $db->prepare("SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id=u.role_id WHERE u.email=? AND u.is_active=1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            if ($user && password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id']  = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role']     = $user['role_name'];
                $redirect = $_GET['redirect'] ?? 'index.php';
                redirect($redirect, 'Welcome back, '.$user['username'].'!', 'success');
            } else {
                $errors[] = 'Invalid email or password.';
            }
        }
    }
}
include 'includes/header.php';
?>
<div style="min-height:calc(100vh - 64px);display:flex;align-items:center;justify-content:center;padding:2rem;">
  <div style="width:100%;max-width:420px;">
    <div class="card" style="padding:2.5rem;">
      <div style="text-align:center;margin-bottom:2rem;">
        <div style="font-size:2rem;margin-bottom:0.5rem;">&#128274;</div>
        <div style="font-family:'Syne',sans-serif;font-size:1.6rem;font-weight:800;letter-spacing:-0.03em;">Welcome back</div>
        <div style="color:var(--muted);font-size:0.9rem;margin-top:0.3rem;">Sign in to your DebateHub account</div>
      </div>
      <?php foreach ($errors as $e): ?>
        <div class="alert alert-error">&#x274C; <?php echo htmlspecialchars($e); ?></div>
      <?php endforeach; ?>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRF(); ?>">
        <div class="form-group">
          <label>Email address</label>
          <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" placeholder="you@example.com" required autofocus>
        </div>
        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" placeholder="Your password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Sign In</button>
      </form>
      <div style="text-align:center;margin-top:1rem;font-size:0.82rem;color:var(--muted);">
        <strong>Demo login:</strong> admin@debatehub.com / password
      </div>
      <div style="text-align:center;margin-top:0.75rem;font-size:0.85rem;color:var(--muted);">
        Don't have an account? <a href="register.php" style="color:var(--accent);font-weight:500;">Create one</a>
      </div>
    </div>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
