<?php
require_once 'includes/config.php';
$pageTitle = 'Browse Debates';
$db = getDB();
$status = $_GET['status'] ?? '';
$category = (int)($_GET['category'] ?? 0);
$search = trim($_GET['q'] ?? '');
$page = max(1,(int)($_GET['page'] ?? 1));
$perPage = 9; $offset = ($page-1)*$perPage;
$where=['1=1']; $params=[];
if($status && in_array($status,['pending','scheduled','live','completed','cancelled'])){$where[]='d.status=?';$params[]=$status;}
if($category){$where[]='d.category_id=?';$params[]=$category;}
if($search){$where[]='(d.title LIKE ? OR d.description LIKE ?)';$params[]="%$search%";$params[]="%$search%";}
$w=implode(' AND ',$where);
$cs=$db->prepare("SELECT COUNT(*) FROM debates d WHERE $w"); $cs->execute($params); $total=(int)$cs->fetchColumn(); $totalPages=ceil($total/$perPage);
$p2=array_merge($params,[$perPage,$offset]);
$st=$db->prepare("SELECT d.*,c.name AS cat_name,c.icon AS cat_icon,u.username AS creator_name,pu.username AS pro_name,cu.username AS con_name,(SELECT COUNT(*) FROM votes WHERE debate_id=d.id AND side='pro') AS pro_votes,(SELECT COUNT(*) FROM votes WHERE debate_id=d.id AND side='con') AS con_votes FROM debates d JOIN categories c ON c.id=d.category_id JOIN users u ON u.id=d.creator_id LEFT JOIN users pu ON pu.id=d.pro_user_id LEFT JOIN users cu ON cu.id=d.con_user_id WHERE $w ORDER BY FIELD(d.status,'live','scheduled','pending','completed','cancelled'),d.created_at DESC LIMIT ? OFFSET ?");
$st->execute($p2); $debates=$st->fetchAll();
$cats=$db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
include 'includes/header.php';
?>
<div class="page-wrap">
  <div class="page-header">
    <div class="page-header-row">
      <div><div class="section-label">Browse</div><div class="section-title">All Debates</div></div>
      <?php if(isLoggedIn()):?><a href="create_debate.php" class="btn btn-primary">+ New Debate</a><?php else:?><a href="login.php" class="btn btn-primary">Login to Debate</a><?php endif;?>
    </div>
    <form method="GET" class="search-row" style="margin-top:1.25rem;">
      <input type="text" name="q" value="<?php echo htmlspecialchars($search);?>" placeholder="Search debates..." style="flex:1;margin:0;">
      <?php if($status) echo '<input type="hidden" name="status" value="'.htmlspecialchars($status).'">'; ?>
      <button type="submit" class="btn btn-ghost">Search</button>
      <?php if($search):?><a href="debates.php" class="btn btn-ghost">Clear</a><?php endif;?>
    </form>
    <div class="filter-row" style="margin-top:1rem;">
      <a href="debates.php" class="filter-chip<?php echo !$status?' active':'';?>">All</a>
      <?php foreach(['live'=>'&#128308; Live','scheduled'=>'Scheduled','completed'=>'Completed','pending'=>'Pending'] as $s=>$l):?>
      <a href="?status=<?php echo $s;?>" class="filter-chip<?php echo $status===$s?' active':'';?>"><?php echo $l;?></a>
      <?php endforeach;?>
    </div>
    <div class="filter-row">
      <a href="debates.php<?php echo $status?'?status='.$status:'';?>" class="filter-chip<?php echo !$category?' active':'';?>">All Categories</a>
      <?php foreach($cats as $cat):?>
      <a href="?category=<?php echo $cat['id'];?><?php echo $status?'&status='.$status:'';?>" class="filter-chip<?php echo $category==$cat['id']?' active':'';?>"><?php echo htmlspecialchars($cat['icon'].' '.$cat['name']);?></a>
      <?php endforeach;?>
    </div>
  </div>
  <?php if(empty($debates)):?>
  <div class="empty-state">
    <div class="empty-state-icon">&#x2694;</div>
    <div style="font-family:'Syne',sans-serif;font-size:1.2rem;font-weight:700;margin-bottom:0.5rem;">No debates found</div>
    <div style="margin-bottom:1.5rem;">Try adjusting your filters or start a new debate!</div>
    <?php if(isLoggedIn()):?><a href="create_debate.php" class="btn btn-primary">Create Debate</a><?php endif;?>
  </div>
  <?php else:?>
  <div style="color:var(--muted);font-size:0.85rem;margin-bottom:1rem;">Showing <?php echo count($debates);?> of <?php echo $total;?> debate<?php echo $total!=1?'s':'';?></div>
  <div class="debates-grid">
    <?php foreach($debates as $d):
      $tv=$d['pro_votes']+$d['con_votes'];
      $proPct=$tv>0?round($d['pro_votes']/$tv*100):50;
      $conPct=100-$proPct;
    ?>
    <div class="card debate-card">
      <div class="debate-card-top"><?php echo statusBadge($d['status']);?><span class="category-tag"><?php echo htmlspecialchars($d['cat_icon'].' '.$d['cat_name']);?></span></div>
      <div class="debate-title"><?php echo htmlspecialchars($d['title']);?></div>
      <div class="debate-desc"><?php echo htmlspecialchars($d['description']);?></div>
      <?php if($tv>0):?>
      <div class="vote-bar"><div class="vote-bar-track"><div class="vote-bar-fill pro" style="width:<?php echo $proPct;?>%"></div></div><div class="vote-labels"><span class="pro-label">PRO <?php echo $proPct;?>%</span><span class="con-label">CON <?php echo $conPct;?>%</span></div></div>
      <?php else:?><div style="font-size:0.79rem;color:var(--muted);"><?php echo $d['status']==='scheduled'?'Starts: '.date('M j, g:i A',strtotime($d['start_time'])):'No votes yet';?></div><?php endif;?>
      <div class="debate-footer">
        <div class="participants-info">
          <div class="avatars">
            <?php if($d['pro_name']):?><div class="avatar-sm" style="background:var(--pro);"><?php echo strtoupper(substr($d['pro_name'],0,1));?></div><?php endif;?>
            <?php if($d['con_name']):?><div class="avatar-sm" style="background:var(--con);"><?php echo strtoupper(substr($d['con_name'],0,1));?></div><?php endif;?>
          </div>
          <?php echo $tv;?> vote<?php echo $tv!=1?'s':'';?>
        </div>
        <a href="debate.php?id=<?php echo $d['id'];?>" class="btn btn-outline btn-sm"><?php echo $d['status']==='live'?'Watch Live':'View';?></a>
      </div>
    </div>
    <?php endforeach;?>
  </div>
  <?php if($totalPages>1):?>
  <div style="display:flex;justify-content:center;gap:0.5rem;margin-top:2rem;">
    <?php for($i=1;$i<=$totalPages;$i++):?><a href="?page=<?php echo $i;?><?php echo $status?'&status='.$status:'';?><?php echo $category?'&category='.$category:'';?>" class="btn <?php echo $i==$page?'btn-primary':'btn-ghost';?> btn-sm"><?php echo $i;?></a><?php endfor;?>
  </div>
  <?php endif;?>
  <?php endif;?>
</div>
<?php include 'includes/footer.php';?>
