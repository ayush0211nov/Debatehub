<?php
require_once 'includes/config.php';
$pageTitle = 'Leaderboard';
$db = getDB();

$period = $_GET['period'] ?? 'all';
$dateFilter = '';
if ($period === 'month') $dateFilter = "AND u.created_at >= DATE_SUB(NOW(),INTERVAL 1 MONTH)";
elseif ($period === 'week') $dateFilter = "AND u.created_at >= DATE_SUB(NOW(),INTERVAL 1 WEEK)";

$leaders = $db->query("SELECT u.id,u.username,u.points,u.wins,u.losses,u.avatar_color, (u.wins+u.losses) AS total_debates, r.name AS role_name FROM users u JOIN roles r ON r.id=u.role_id WHERE u.is_active=1 $dateFilter ORDER BY u.points DESC LIMIT 50")->fetchAll();

$topDebater  = $db->query("SELECT username,wins FROM users WHERE is_active=1 ORDER BY wins DESC LIMIT 1")->fetch();
$mostActive  = $db->query("SELECT username,(wins+losses) AS t FROM users WHERE is_active=1 ORDER BY t DESC LIMIT 1")->fetch();

include 'includes/header.php';
?>
<div class="page-wrap">
  <div class="page-header">
    <div class="page-header-row">
      <div><div class="section-label">Rankings</div><div class="section-title">Leaderboard</div></div>
    </div>
    <div class="tabs" style="margin-top:1rem;">
      <a href="?period=all" class="tab <?php echo $period==='all'?'active':'';?>">All Time</a>
      <a href="?period=month" class="tab <?php echo $period==='month'?'active':'';?>">This Month</a>
      <a href="?period=week" class="tab <?php echo $period==='week'?'active':'';?>">This Week</a>
    </div>
  </div>

  <!-- TOP STATS -->
  <div class="col-3" style="margin-bottom:2rem;">
    <div class="card" style="text-align:center;">
      <div style="font-size:2rem;margin-bottom:0.5rem;">&#127942;</div>
      <div style="font-family:'Syne',sans-serif;font-size:1.5rem;font-weight:800;"><?php echo htmlspecialchars($leaders[0]['username']??'—');?></div>
      <div style="color:var(--muted);font-size:0.8rem;">Top Debater</div>
      <div style="color:var(--gold);font-size:0.85rem;font-weight:600;margin-top:0.3rem;"><?php echo number_format($leaders[0]['points']??0);?> pts</div>
    </div>
    <div class="card" style="text-align:center;">
      <div style="font-size:2rem;margin-bottom:0.5rem;">&#128081;</div>
      <div style="font-family:'Syne',sans-serif;font-size:1.5rem;font-weight:800;"><?php echo htmlspecialchars($topDebater['username']??'—');?></div>
      <div style="color:var(--muted);font-size:0.8rem;">Most Wins</div>
      <div style="color:var(--pro);font-size:0.85rem;font-weight:600;margin-top:0.3rem;"><?php echo $topDebater['wins']??0;?> wins</div>
    </div>
    <div class="card" style="text-align:center;">
      <div style="font-size:2rem;margin-bottom:0.5rem;">&#128293;</div>
      <div style="font-family:'Syne',sans-serif;font-size:1.5rem;font-weight:800;"><?php echo htmlspecialchars($mostActive['username']??'—');?></div>
      <div style="color:var(--muted);font-size:0.8rem;">Most Active</div>
      <div style="color:var(--accent2);font-size:0.85rem;font-weight:600;margin-top:0.3rem;"><?php echo $mostActive['t']??0;?> debates</div>
    </div>
  </div>

  <div style="display:flex;flex-direction:column;gap:0.7rem;">
    <?php $rank=1; foreach($leaders as $l):
      $rankClass = $rank===1?'gold':($rank===2?'silver':($rank===3?'bronze':''));
      $rankIcon  = $rank===1?'&#129351;':($rank===2?'&#129352;':($rank===3?'&#129353;':$rank));
      $winRate   = $l['total_debates']>0 ? round($l['wins']/$l['total_debates']*100) : 0;
    ?>
    <div class="lb-row">
      <div class="lb-rank <?php echo $rankClass;?>"><?php echo $rankIcon;?></div>
      <div class="user-avatar" style="width:44px;height:44px;font-size:1rem;background:<?php echo htmlspecialchars($l['avatar_color']);?>;"><?php echo strtoupper(substr($l['username'],0,1));?></div>
      <div class="lb-info">
        <div class="lb-name"><a href="profile.php?id=<?php echo $l['id'];?>" style="color:var(--text);text-decoration:none;"><?php echo htmlspecialchars($l['username']);?></a></div>
        <div class="lb-badges">
          <?php if($rank===1) echo '<span class="badge-pill special">&#127942; Debate Master</span>'; ?>
          <?php if($l['wins']>=10) echo '<span class="badge-pill special">&#11088; Top Debater</span>'; ?>
          <?php if($l['role_name']==='moderator') echo '<span class="badge-pill">&#128737;&#65039; Mod</span>'; ?>
        </div>
      </div>
      <div class="lb-stats">
        <div class="lb-stat"><div class="lb-stat-num"><?php echo $l['wins'];?></div><div class="lb-stat-label">Wins</div></div>
        <div class="lb-stat"><div class="lb-stat-num"><?php echo $l['losses'];?></div><div class="lb-stat-label">Losses</div></div>
        <div class="lb-stat"><div class="lb-stat-num"><?php echo $winRate;?>%</div><div class="lb-stat-label">Win rate</div></div>
      </div>
      <div class="lb-pts"><?php echo number_format($l['points']);?> pts</div>
    </div>
    <?php $rank++; endforeach;?>
    <?php if(empty($leaders)):?><div class="empty-state"><div class="empty-state-icon">&#127942;</div><div>No rankings yet. Start debating!</div></div><?php endif;?>
  </div>
</div>
<?php include 'includes/footer.php';?>
