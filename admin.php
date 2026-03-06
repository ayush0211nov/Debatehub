<?php
require_once 'includes/config.php';
$pageTitle = 'Admin Panel';
requireRole('admin');
$db = getDB();

// Handle actions
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!validateCSRF($_POST['csrf_token']??'')) redirect('admin.php','Invalid request.','error');
    $action = $_POST['action'] ?? '';
    
    if ($action === 'approve_debate') {
        $id = (int)($_POST['debate_id']??0);
        $db->prepare("UPDATE debates SET status='scheduled' WHERE id=? AND status='pending'")->execute([$id]);
        redirect('admin.php','Debate approved!','success');
    }
    if ($action === 'reject_debate') {
        $id = (int)($_POST['debate_id']??0);
        $db->prepare("UPDATE debates SET status='cancelled' WHERE id=? AND status='pending'")->execute([$id]);
        redirect('admin.php','Debate rejected.','info');
    }
    if ($action === 'set_live') {
        $id = (int)($_POST['debate_id']??0);
        $db->prepare("UPDATE debates SET status='live' WHERE id=?")->execute([$id]);
        redirect('admin.php','Debate set to LIVE!','success');
    }
    if ($action === 'close_debate') {
        $id = (int)($_POST['debate_id']??0);
        $db->prepare("UPDATE debates SET status='completed' WHERE id=?")->execute([$id]);
        // Award points
        $deb = $db->prepare("SELECT * FROM debates WHERE id=?"); $deb->execute([$id]); $deb=$deb->fetch();
        if ($deb) {
            $pv=$db->query("SELECT COUNT(*) FROM votes WHERE debate_id=$id AND side='pro'")->fetchColumn();
            $cv=$db->query("SELECT COUNT(*) FROM votes WHERE debate_id=$id AND side='con'")->fetchColumn();
            if ($pv>$cv && $deb['pro_user_id']) { $db->prepare("UPDATE users SET wins=wins+1,points=points+100 WHERE id=?")->execute([$deb['pro_user_id']]); $db->prepare("UPDATE users SET losses=losses+1,points=points+10 WHERE id=?")->execute([$deb['con_user_id']]); }
            elseif ($cv>$pv && $deb['con_user_id']) { $db->prepare("UPDATE users SET wins=wins+1,points=points+100 WHERE id=?")->execute([$deb['con_user_id']]); $db->prepare("UPDATE users SET losses=losses+1,points=points+10 WHERE id=?")->execute([$deb['pro_user_id']]); }
        }
        redirect('admin.php','Debate closed & points awarded!','success');
    }
    if ($action === 'toggle_user') {
        $id = (int)($_POST['user_id']??0);
        $db->prepare("UPDATE users SET is_active = NOT is_active WHERE id=? AND role_id=3")->execute([$id]);
        redirect('admin.php','User status updated.','info');
    }
}

// Stats
$totalUsers     = $db->query("SELECT COUNT(*) FROM users WHERE is_active=1")->fetchColumn();
$totalDebates   = $db->query("SELECT COUNT(*) FROM debates")->fetchColumn();
$liveCount      = $db->query("SELECT COUNT(*) FROM debates WHERE status='live'")->fetchColumn();
$pendingCount   = $db->query("SELECT COUNT(*) FROM debates WHERE status='pending'")->fetchColumn();
$totalVotes     = $db->query("SELECT COUNT(*) FROM votes")->fetchColumn();
$totalComments  = $db->query("SELECT COUNT(*) FROM comments")->fetchColumn();

$pendingDebates = $db->query("SELECT d.*,c.name AS cat_name,u.username AS creator FROM debates d JOIN categories c ON c.id=d.category_id JOIN users u ON u.id=d.creator_id WHERE d.status='pending' ORDER BY d.created_at DESC")->fetchAll();
$liveDebates    = $db->query("SELECT d.*,c.name AS cat_name,u.username AS creator FROM debates d JOIN categories c ON c.id=d.category_id JOIN users u ON u.id=d.creator_id WHERE d.status='live' ORDER BY d.start_time DESC")->fetchAll();
$recentUsers    = $db->query("SELECT u.*,r.name AS role_name FROM users u JOIN roles r ON r.id=u.role_id ORDER BY u.created_at DESC LIMIT 10")->fetchAll();
$recentDebates  = $db->query("SELECT d.*,c.name AS cat_name,u.username AS creator FROM debates d JOIN categories c ON c.id=d.category_id JOIN users u ON u.id=d.creator_id ORDER BY d.created_at DESC LIMIT 10")->fetchAll();

// Activity chart (last 7 days)
$chartData = [];
for ($i=6;$i>=0;$i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $count = $db->query("SELECT COUNT(*) FROM debates WHERE DATE(created_at)='$date'")->fetchColumn();
    $chartData[] = ['date'=>date('D',strtotime($date)), 'count'=>(int)$count];
}
$maxCount = max(array_column($chartData,'count') ?: [1]);

$tab = $_GET['tab'] ?? 'overview';
include 'includes/header.php';
?>
<div class="page-wrap">
  <div class="page-header">
    <div class="section-label">Admin</div>
    <div class="section-title">Platform Dashboard</div>
  </div>

  <!-- METRICS -->
  <div class="col-3" style="margin-bottom:2rem;">
    <div class="metric-card"><div class="metric-icon">&#128101;</div><div class="metric-val"><?php echo number_format($totalUsers);?></div><div class="metric-label">Total Users</div></div>
    <div class="metric-card"><div class="metric-icon">&#x2694;&#xFE0F;</div><div class="metric-val"><?php echo number_format($totalDebates);?></div><div class="metric-label">Total Debates</div></div>
    <div class="metric-card"><div class="metric-icon">&#128308;</div><div class="metric-val"><?php echo $liveCount;?></div><div class="metric-label">Live Now</div></div>
    <div class="metric-card"><div class="metric-icon">&#8987;</div><div class="metric-val"><?php echo $pendingCount;?></div><div class="metric-label">Pending Approval</div><?php if($pendingCount>0) echo '<div class="metric-change warn">Needs review</div>';?></div>
    <div class="metric-card"><div class="metric-icon">&#128499;&#65039;</div><div class="metric-val"><?php echo number_format($totalVotes);?></div><div class="metric-label">Total Votes</div></div>
    <div class="metric-card"><div class="metric-icon">&#128172;</div><div class="metric-val"><?php echo number_format($totalComments);?></div><div class="metric-label">Comments</div></div>
  </div>

  <!-- TABS -->
  <div class="tabs">
    <a href="?tab=overview" class="tab <?php echo $tab==='overview'?'active':'';?>">Overview</a>
    <a href="?tab=pending" class="tab <?php echo $tab==='pending'?'active':'';?>">Pending <?php if($pendingCount>0) echo "($pendingCount)";?></a>
    <a href="?tab=live" class="tab <?php echo $tab==='live'?'active':'';?>">Live Debates</a>
    <a href="?tab=debates" class="tab <?php echo $tab==='debates'?'active':'';?>">All Debates</a>
    <a href="?tab=users" class="tab <?php echo $tab==='users'?'active':'';?>">Users</a>
  </div>

  <?php if ($tab === 'overview'): ?>
  <!-- Activity Chart -->
  <div class="card" style="margin-bottom:1.5rem;">
    <div class="card-title">&#128200; Debate Activity — Last 7 Days</div>
    <div style="display:flex;align-items:flex-end;gap:0.5rem;height:100px;margin:1rem 0 0.5rem;">
      <?php foreach($chartData as $day): $h=$maxCount>0?round($day['count']/$maxCount*90)+10:10;?>
      <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:0.3rem;">
        <div style="font-size:0.68rem;color:var(--muted);"><?php echo $day['count'];?></div>
        <div style="width:100%;border-radius:5px 5px 0 0;background:linear-gradient(180deg,var(--accent),rgba(255,77,109,0.3));height:<?php echo $h;?>px;"></div>
      </div>
      <?php endforeach;?>
    </div>
    <div style="display:flex;gap:0.5rem;">
      <?php foreach($chartData as $day):?><div style="flex:1;text-align:center;font-size:0.68rem;color:var(--muted);"><?php echo $day['date'];?></div><?php endforeach;?>
    </div>
  </div>
  <?php endif;?>

  <?php if ($tab === 'pending'): ?>
  <div class="card">
    <div class="card-title">Pending Approvals</div>
    <?php if(empty($pendingDebates)): ?><div class="empty-state"><div class="empty-state-icon">&#10003;</div><div>All clear! No pending debates.</div></div>
    <?php else: ?>
    <table class="admin-table">
      <thead><tr><th>Title</th><th>Category</th><th>Created by</th><th>Date</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach($pendingDebates as $d):?>
        <tr>
          <td><a href="debate.php?id=<?php echo $d['id'];?>" style="color:var(--accent);"><?php echo htmlspecialchars($d['title']);?></a></td>
          <td><?php echo htmlspecialchars($d['cat_name']);?></td>
          <td><?php echo htmlspecialchars($d['creator']);?></td>
          <td><?php echo timeAgo($d['created_at']);?></td>
          <td>
            <form method="POST" style="display:inline;">
              <input type="hidden" name="csrf_token" value="<?php echo generateCSRF();?>">
              <input type="hidden" name="action" value="approve_debate">
              <input type="hidden" name="debate_id" value="<?php echo $d['id'];?>">
              <button type="submit" class="btn btn-success btn-sm">Approve</button>
            </form>
            <form method="POST" style="display:inline;margin-left:0.4rem;">
              <input type="hidden" name="csrf_token" value="<?php echo generateCSRF();?>">
              <input type="hidden" name="action" value="reject_debate">
              <input type="hidden" name="debate_id" value="<?php echo $d['id'];?>">
              <button type="submit" class="btn btn-danger btn-sm">Reject</button>
            </form>
          </td>
        </tr>
        <?php endforeach;?>
      </tbody>
    </table>
    <?php endif;?>
  </div>
  <?php endif;?>

  <?php if ($tab === 'live'): ?>
  <div class="card">
    <div class="card-title">&#128308; Live Debates</div>
    <?php if(empty($liveDebates)): ?><div class="empty-state"><div>No live debates right now.</div></div>
    <?php else: ?>
    <table class="admin-table">
      <thead><tr><th>Title</th><th>Category</th><th>Creator</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach($liveDebates as $d):?>
        <tr>
          <td><a href="debate.php?id=<?php echo $d['id'];?>" style="color:var(--accent);"><?php echo htmlspecialchars($d['title']);?></a></td>
          <td><?php echo htmlspecialchars($d['cat_name']);?></td>
          <td><?php echo htmlspecialchars($d['creator']);?></td>
          <td>
            <form method="POST" style="display:inline;">
              <input type="hidden" name="csrf_token" value="<?php echo generateCSRF();?>">
              <input type="hidden" name="action" value="close_debate">
              <input type="hidden" name="debate_id" value="<?php echo $d['id'];?>">
              <button type="submit" class="btn btn-danger btn-sm">Close &amp; Award Points</button>
            </form>
          </td>
        </tr>
        <?php endforeach;?>
      </tbody>
    </table>
    <?php endif;?>
  </div>
  <?php endif;?>

  <?php if ($tab === 'debates'): ?>
  <div class="card">
    <div class="card-title">All Recent Debates</div>
    <table class="admin-table">
      <thead><tr><th>Title</th><th>Category</th><th>Status</th><th>Creator</th><th>Date</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach($recentDebates as $d):?>
        <tr>
          <td><a href="debate.php?id=<?php echo $d['id'];?>" style="color:var(--accent);"><?php echo htmlspecialchars(substr($d['title'],0,40));?>...</a></td>
          <td><?php echo htmlspecialchars($d['cat_name']);?></td>
          <td><?php echo statusBadge($d['status']);?></td>
          <td><?php echo htmlspecialchars($d['creator']);?></td>
          <td><?php echo timeAgo($d['created_at']);?></td>
          <td>
            <?php if($d['status']==='scheduled'):?>
            <form method="POST" style="display:inline;">
              <input type="hidden" name="csrf_token" value="<?php echo generateCSRF();?>">
              <input type="hidden" name="action" value="set_live">
              <input type="hidden" name="debate_id" value="<?php echo $d['id'];?>">
              <button type="submit" class="btn btn-success btn-sm">Set Live</button>
            </form>
            <?php elseif($d['status']==='live'):?>
            <form method="POST" style="display:inline;">
              <input type="hidden" name="csrf_token" value="<?php echo generateCSRF();?>">
              <input type="hidden" name="action" value="close_debate">
              <input type="hidden" name="debate_id" value="<?php echo $d['id'];?>">
              <button type="submit" class="btn btn-danger btn-sm">Close</button>
            </form>
            <?php endif;?>
          </td>
        </tr>
        <?php endforeach;?>
      </tbody>
    </table>
  </div>
  <?php endif;?>

  <?php if ($tab === 'users'): ?>
  <div class="card">
    <div class="card-title">Recent Users</div>
    <table class="admin-table">
      <thead><tr><th>User</th><th>Role</th><th>Points</th><th>W/L</th><th>Joined</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach($recentUsers as $u):?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:0.6rem;">
              <div class="user-avatar" style="width:32px;height:32px;font-size:0.75rem;background:<?php echo htmlspecialchars($u['avatar_color']);?>;"><?php echo strtoupper(substr($u['username'],0,1));?></div>
              <div>
                <a href="profile.php?id=<?php echo $u['id'];?>" style="color:var(--text);font-weight:600;"><?php echo htmlspecialchars($u['username']);?></a>
                <div style="font-size:0.75rem;color:var(--muted);"><?php echo htmlspecialchars($u['email']);?></div>
              </div>
            </div>
          </td>
          <td><span class="badge-pill"><?php echo ucfirst($u['role_name']);?></span></td>
          <td><?php echo number_format($u['points']);?></td>
          <td><?php echo $u['wins'].'/'.$u['losses'];?></td>
          <td><?php echo date('M j, Y',strtotime($u['created_at']));?></td>
          <td>
            <?php if($u['role_name']==='user' && $u['id']!=$_SESSION['user_id']):?>
            <form method="POST" style="display:inline;">
              <input type="hidden" name="csrf_token" value="<?php echo generateCSRF();?>">
              <input type="hidden" name="action" value="toggle_user">
              <input type="hidden" name="user_id" value="<?php echo $u['id'];?>">
              <button type="submit" class="btn <?php echo $u['is_active']?'btn-danger':'btn-success';?> btn-sm"><?php echo $u['is_active']?'Suspend':'Activate';?></button>
            </form>
            <?php endif;?>
          </td>
        </tr>
        <?php endforeach;?>
      </tbody>
    </table>
  </div>
  <?php endif;?>
</div>
<?php include 'includes/footer.php';?>
