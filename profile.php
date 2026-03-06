<?php
require_once 'includes/config.php';
$pageTitle = 'Profile';
$db = getDB();

$viewId = isset($_GET['id']) ? (int)$_GET['id'] : (isLoggedIn() ? $_SESSION['user_id'] : 0);
if (!$viewId) redirect('login.php');

$user = $db->prepare("SELECT u.*,r.name AS role_name FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? AND u.is_active=1");
$user->execute([$viewId]);
$user = $user->fetch();
if (!$user) redirect('index.php','User not found.','error');

$pageTitle = $user['username']."'s Profile";
$isOwn = isLoggedIn() && $_SESSION['user_id'] == $viewId;

// Follow/unfollow
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['follow_action']) && isLoggedIn()) {
    requireLogin();
    if (!validateCSRF($_POST['csrf_token']??'')) redirect("profile.php?id=$viewId",'Invalid.','error');
    $myId = $_SESSION['user_id'];
    if ($myId != $viewId) {
        $chk = $db->prepare("SELECT 1 FROM followers WHERE follower_id=? AND following_id=?");
        $chk->execute([$myId,$viewId]);
        if ($chk->fetch()) {
            $db->prepare("DELETE FROM followers WHERE follower_id=? AND following_id=?")->execute([$myId,$viewId]);
            redirect("profile.php?id=$viewId",'Unfollowed.','info');
        } else {
            $db->prepare("INSERT INTO followers (follower_id,following_id) VALUES (?,?)")->execute([$myId,$viewId]);
            redirect("profile.php?id=$viewId",'Now following '.htmlspecialchars($user['username']).'!','success');
        }
    }
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['update_profile']) && $isOwn) {
    if (!validateCSRF($_POST['csrf_token']??'')) redirect("profile.php",'Invalid.','error');
    $bio = trim($_POST['bio']??'');
    $db->prepare("UPDATE users SET bio=? WHERE id=?")->execute([substr($bio,0,300),$viewId]);
    redirect("profile.php",'Profile updated!','success');
}

$followerCount  = (int)$db->prepare("SELECT COUNT(*) FROM followers WHERE following_id=?")->execute([$viewId]) ? $db->query("SELECT COUNT(*) FROM followers WHERE following_id=$viewId")->fetchColumn() : 0;
$followingCount = (int)$db->query("SELECT COUNT(*) FROM followers WHERE follower_id=$viewId")->fetchColumn();

$isFollowing = false;
if (isLoggedIn() && !$isOwn) {
    $chk = $db->prepare("SELECT 1 FROM followers WHERE follower_id=? AND following_id=?");
    $chk->execute([$_SESSION['user_id'],$viewId]);
    $isFollowing = (bool)$chk->fetch();
}

$debates = $db->prepare("SELECT d.*,c.name AS cat_name,c.icon AS cat_icon,(SELECT COUNT(*) FROM votes WHERE debate_id=d.id AND side='pro') AS pv,(SELECT COUNT(*) FROM votes WHERE debate_id=d.id AND side='con') AS cv FROM debates d JOIN categories c ON c.id=d.category_id WHERE (d.pro_user_id=? OR d.con_user_id=? OR d.creator_id=?) AND d.status!='pending' ORDER BY d.created_at DESC LIMIT 9");
$debates->execute([$viewId,$viewId,$viewId]);
$debates = $debates->fetchAll();

include 'includes/header.php';
?>
<div class="page-wrap">
  <div class="profile-card">
    <div class="profile-banner"></div>
    <div class="profile-body">
      <div class="profile-meta">
        <div>
          <div class="profile-avatar-wrap">
            <div class="user-avatar" style="width:96px;height:96px;font-size:2rem;background:<?php echo htmlspecialchars($user['avatar_color']);?>;border:4px solid var(--bg);"><?php echo strtoupper(substr($user['username'],0,1));?></div>
          </div>
          <div class="profile-name"><?php echo htmlspecialchars($user['username']);?></div>
          <?php if ($user['role_name']!=='user'): ?><div style="display:inline-flex;margin-top:0.3rem;"><span class="badge-pill special"><?php echo ucfirst($user['role_name']);?></span></div><?php endif;?>
          <div class="profile-bio"><?php echo $user['bio'] ? htmlspecialchars($user['bio']) : '<em>No bio yet.</em>'; ?></div>
          <div style="font-size:0.78rem;color:var(--muted);">Member since <?php echo date('F Y',strtotime($user['created_at']));?></div>
        </div>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
          <?php if (!$isOwn && isLoggedIn()): ?>
          <form method="POST" style="display:inline;">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRF();?>">
            <input type="hidden" name="follow_action" value="1">
            <button type="submit" class="btn <?php echo $isFollowing?'btn-ghost':'btn-outline';?> btn-sm"><?php echo $isFollowing?'Unfollow':'Follow';?></button>
          </form>
          <?php endif;?>
          <?php if ($isOwn): ?>
          <button onclick="document.getElementById('edit-modal').style.display='flex'" class="btn btn-ghost btn-sm">Edit Profile</button>
          <?php endif;?>
        </div>
      </div>
      <div class="divider"></div>
      <div class="profile-stats-row">
        <div class="pstat"><div class="pstat-num"><?php echo $user['wins'];?></div><div class="pstat-label">Wins</div></div>
        <div class="pstat"><div class="pstat-num"><?php echo $user['losses'];?></div><div class="pstat-label">Losses</div></div>
        <div class="pstat"><div class="pstat-num"><?php echo $user['wins']+$user['losses'];?></div><div class="pstat-label">Debates</div></div>
        <div class="pstat"><div class="pstat-num"><?php echo number_format($user['points']);?></div><div class="pstat-label">Points</div></div>
        <div class="pstat"><div class="pstat-num"><?php echo $followerCount;?></div><div class="pstat-label">Followers</div></div>
        <div class="pstat"><div class="pstat-num"><?php echo $followingCount;?></div><div class="pstat-label">Following</div></div>
      </div>
    </div>
  </div>

  <div class="section-label" style="margin-bottom:0.75rem;">Recent Debates</div>
  <?php if(empty($debates)): ?>
  <div class="empty-state"><div class="empty-state-icon">&#x2694;</div><div>No debates yet.</div></div>
  <?php else: ?>
  <div class="debates-grid">
    <?php foreach($debates as $d):
      $tv=$d['pv']+$d['cv'];
      $proPct=$tv>0?round($d['pv']/$tv*100):50;
      $conPct=100-$proPct;
    ?>
    <div class="card debate-card">
      <div class="debate-card-top"><?php echo statusBadge($d['status']);?><span class="category-tag"><?php echo htmlspecialchars($d['cat_icon'].' '.$d['cat_name']);?></span></div>
      <div class="debate-title"><?php echo htmlspecialchars($d['title']);?></div>
      <?php if($tv>0):?><div class="vote-bar"><div class="vote-bar-track"><div class="vote-bar-fill pro" style="width:<?php echo $proPct;?>%"></div></div><div class="vote-labels"><span class="pro-label">PRO <?php echo $proPct;?>%</span><span class="con-label">CON <?php echo $conPct;?>%</span></div></div><?php endif;?>
      <div class="debate-footer"><span style="font-size:0.79rem;color:var(--muted);"><?php echo timeAgo($d['created_at']);?></span><a href="debate.php?id=<?php echo $d['id'];?>" class="btn btn-outline btn-sm">View</a></div>
    </div>
    <?php endforeach;?>
  </div>
  <?php endif;?>
</div>

<!-- Edit Modal -->
<?php if($isOwn):?>
<div id="edit-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.7);z-index:200;align-items:center;justify-content:center;padding:2rem;">
  <div class="card" style="width:100%;max-width:460px;padding:2rem;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;">
      <div style="font-family:'Syne',sans-serif;font-weight:700;">Edit Profile</div>
      <button onclick="document.getElementById('edit-modal').style.display='none'" class="btn btn-ghost btn-sm">&#x2715;</button>
    </div>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?php echo generateCSRF();?>">
      <input type="hidden" name="update_profile" value="1">
      <div class="form-group">
        <label>Bio</label>
        <textarea name="bio" rows="4" maxlength="300" placeholder="Tell the community about yourself..."><?php echo htmlspecialchars($user['bio']??'');?></textarea>
      </div>
      <div style="display:flex;gap:0.75rem;">
        <button type="submit" class="btn btn-primary">Save Changes</button>
        <button type="button" onclick="document.getElementById('edit-modal').style.display='none'" class="btn btn-ghost">Cancel</button>
      </div>
    </form>
  </div>
</div>
<?php endif;?>
<?php include 'includes/footer.php';?>
