<?php
// includes/header.php
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$notifCount = 0;
if (isLoggedIn()) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$_SESSION['user_id']]);
        $notifCount = (int)$stmt->fetchColumn();
    } catch(Exception $e) { $notifCount = 0; }
}
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle).' — ' : ''; echo SITE_NAME; ?></title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
</head>
<body>
<nav>
  <a href="<?php echo BASE_URL; ?>/index.php" class="nav-logo">&#x2694; DebateHub</a>
  <div class="nav-links">
    <a href="<?php echo BASE_URL; ?>/index.php" class="<?php echo $currentPage==='index'?'active':''; ?>">Home</a>
    <a href="<?php echo BASE_URL; ?>/debates.php" class="<?php echo $currentPage==='debates'?'active':''; ?>">Debates</a>
    <a href="<?php echo BASE_URL; ?>/debates.php?status=live" class="live-link">&#128308; Live</a>
    <a href="<?php echo BASE_URL; ?>/leaderboard.php" class="<?php echo $currentPage==='leaderboard'?'active':''; ?>">Rankings</a>
    <?php if (isLoggedIn()): ?>
    <a href="<?php echo BASE_URL; ?>/profile.php" class="<?php echo $currentPage==='profile'?'active':''; ?>">Profile</a>
    <?php endif; ?>
    <?php if (isAdmin()): ?>
    <a href="<?php echo BASE_URL; ?>/admin.php" class="<?php echo $currentPage==='admin'?'active':''; ?>">Admin</a>
    <?php endif; ?>
  </div>
  <div class="nav-right">
    <button class="btn btn-ghost btn-sm" onclick="toggleTheme()">&#127763;</button>
    <?php if (isLoggedIn()): ?>
      <a href="<?php echo BASE_URL; ?>/notifications.php" class="btn btn-ghost btn-sm notif-badge">
        &#128276;<?php if ($notifCount > 0) echo '<span class="notif-dot"></span>'; ?>
      </a>
      <a href="<?php echo BASE_URL; ?>/profile.php" class="btn btn-ghost btn-sm"><?php echo sanitize($_SESSION['username']); ?></a>
      <a href="<?php echo BASE_URL; ?>/logout.php" class="btn btn-ghost btn-sm">Logout</a>
    <?php else: ?>
      <a href="<?php echo BASE_URL; ?>/login.php" class="btn btn-ghost btn-sm">Login</a>
      <a href="<?php echo BASE_URL; ?>/register.php" class="btn btn-primary btn-sm">Sign Up</a>
    <?php endif; ?>
  </div>
</nav>
<?php if ($flash): ?>
<div style="max-width:1200px;margin:1rem auto;padding:0 2rem;">
  <div class="alert alert-<?php echo $flash['type']; ?>">
    <?php echo $flash['type']==='success'?'&#x2705;':($flash['type']==='error'?'&#x274C;':'&#x2139;&#xFE0F;'); ?>
    <?php echo sanitize($flash['msg']); ?>
  </div>
</div>
<?php endif; ?>
