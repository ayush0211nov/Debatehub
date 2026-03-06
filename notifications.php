<?php
require_once 'includes/config.php';
$pageTitle = 'Notifications';
requireLogin();
$db = getDB();
$uid = $_SESSION['user_id'];

// Mark all as read
$db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$uid]);

$notifs = $db->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50");
$notifs->execute([$uid]);
$notifs = $notifs->fetchAll();

include 'includes/header.php';
?>
<div class="page-wrap" style="max-width:680px;">
  <div class="page-header">
    <div class="section-label">Inbox</div>
    <div class="section-title">Notifications</div>
  </div>
  <?php if(empty($notifs)):?>
  <div class="empty-state"><div class="empty-state-icon">&#128276;</div><div>No notifications yet. Start debating to get notified!</div></div>
  <?php else:?>
  <div style="display:flex;flex-direction:column;gap:0.6rem;">
    <?php foreach($notifs as $n):?>
    <div class="card" style="display:flex;align-items:center;gap:1rem;padding:1rem 1.25rem;<?php echo !$n['is_read']?'border-color:rgba(255,77,109,0.3);':'';?>">
      <div style="font-size:1.3rem;">&#128276;</div>
      <div style="flex:1;">
        <div style="font-size:0.9rem;"><?php echo htmlspecialchars($n['message']);?></div>
        <div style="font-size:0.75rem;color:var(--muted);margin-top:0.2rem;"><?php echo timeAgo($n['created_at']);?></div>
      </div>
      <?php if($n['link']):?><a href="<?php echo htmlspecialchars($n['link']);?>" class="btn btn-ghost btn-sm">View</a><?php endif;?>
    </div>
    <?php endforeach;?>
  </div>
  <?php endif;?>
</div>
<?php include 'includes/footer.php';?>
