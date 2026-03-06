<?php
require_once 'includes/config.php';
$pageTitle = 'Register';
if (isLoggedIn()) redirect('index.php');
$errors = [];
$data = ['username'=>'','email'=>''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm'] ?? '';
        $data = ['username'=>$username,'email'=>$email];
        if (strlen($username) < 3 || strlen($username) > 50) $errors[] = 'Username must be 3-50 characters.';
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) $errors[] = 'Username: letters, numbers, underscores only.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
        if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';
        if (empty($errors)) {
            $db = getDB();
            $check = $db->prepare("SELECT id FROM users WHERE username=? OR email=?");
            $check->execute([$username,$email]);
            if ($check->fetch()) {
                $errors[] = 'Username or email already in use.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $colors = ['#ff4d6d','#4d79ff','#22c55e','#f59e0b','#8b5cf6','#06b6d4','#ec4899'];
                $color = $colors[array_rand($colors)];
                $stmt = $db->prepare("INSERT INTO users (username,email,password_hash,role_id,avatar_color) VALUES (?,?,?,3,?)");
                $stmt->execute([$username,$email,$hash,$color]);
                $uid = $db->lastInsertId();
                $_SESSION['user_id'] = $uid;
                $_SESSION['username'] = $username;
                $_SESSION['role'] = 'user';
                redirect('index.php','Welcome to DebateHub, '.htmlspecialchars($username).'!','success');
            }
        }
    }
}
include 'includes/header.php';
?>
<div style="min-height:calc(100vh - 64px);display:flex;align-items:center;justify-content:center;padding:2rem;">
  <div style="width:100%;max-width:460px;">
    <div class="card" style="padding:2.5rem;">
      <div style="text-align:center;margin-bottom:2rem;">
        <div style="font-size:2rem;margin-bottom:0.5rem;">&#x2694;</div>
        <div style="font-family:'Syne',sans-serif;font-size:1.6rem;font-weight:800;letter-spacing:-0.03em;">Join DebateHub</div>
        <div style="color:var(--muted);font-size:0.9rem;margin-top:0.3rem;">Create your account and start debating</div>
      </div>
      <?php foreach ($errors as $e): ?>
        <div class="alert alert-error">&#x274C; <?php echo htmlspecialchars($e); ?></div>
      <?php endforeach; ?>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRF(); ?>">
        <div class="form-row">
          <div class="form-group">
            <label>Username *</label>
            <input type="text" name="username" value="<?php echo htmlspecialchars($data['username']); ?>" placeholder="alex_chen" required maxlength="50">
          </div>
          <div class="form-group">
            <label>Email *</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($data['email']); ?>" placeholder="you@example.com" required>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Password *</label>
            <input type="password" name="password" placeholder="Min. 8 characters" required>
          </div>
          <div class="form-group">
            <label>Confirm Password *</label>
            <input type="password" name="confirm" placeholder="Repeat password" required>
          </div>
        </div>
        <div class="form-group" style="margin-bottom:1.5rem;">
          <div style="display:flex;align-items:flex-start;gap:0.6rem;">
            <input type="checkbox" name="terms" id="terms" required style="width:auto;margin-top:3px;">
            <label for="terms" style="font-size:0.82rem;color:var(--muted);">I agree to the <a href="#" style="color:var(--accent);">Terms of Service</a></label>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Create Account</button>
      </form>
      <div style="text-align:center;margin-top:1.25rem;font-size:0.85rem;color:var(--muted);">
        Already have an account? <a href="login.php" style="color:var(--accent);font-weight:500;">Sign in</a>
      </div>
    </div>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
