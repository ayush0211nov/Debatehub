<?php
require_once 'includes/config.php';
$pageTitle = 'Search';
$db = getDB();
$q = trim($_GET['q'] ?? '');
$results = [];
if (strlen($q) >= 2) {
    $stmt = $db->prepare("SELECT d.*,c.name AS cat_name,c.icon AS cat_icon FROM debates d JOIN categories c ON c.id=d.category_id WHERE d.title LIKE ? OR d.description LIKE ? ORDER BY d.created_at DESC LIMIT 20");
    $stmt->execute(["%$q%","%$q%"]);
    $results = $stmt->fetchAll();
}
include 'includes/header.php';
?>
<div class="page-wrap" style="max-width:760px;">
  <div class="page-header"><div class="section-title">Search Debates</div></div>
  <form method="GET" class="search-row" style="margin-bottom:2rem;">
    <input type="text" name="q" value="<?php echo htmlspecialchars($q);?>" placeholder="Search debates by title or description..." style="flex:1;margin:0;" autofocus>
    <button type="submit" class="btn btn-primary">Search</button>
  </form>
  <?php if($q && empty($results)):?>
  <div class="empty-state"><div class="empty-state-icon">&#128269;</div><div>No results for "<?php echo htmlspecialchars($q);?>"</div></div>
  <?php elseif(!empty($results)):?>
  <div style="color:var(--muted);font-size:0.85rem;margin-bottom:1rem;"><?php echo count($results);?> result<?php echo count($results)!=1?'s':'';?> for "<?php echo htmlspecialchars($q);?>"</div>
  <div style="display:flex;flex-direction:column;gap:0.75rem;">
    <?php foreach($results as $d):?>
    <div class="card" style="display:flex;align-items:center;gap:1rem;">
      <div style="flex:1;">
        <div style="display:flex;align-items:center;gap:0.5rem;margin-bottom:0.3rem;"><?php echo statusBadge($d['status']);?><span class="category-tag"><?php echo htmlspecialchars($d['cat_icon'].' '.$d['cat_name']);?></span></div>
        <div style="font-family:'Syne',sans-serif;font-weight:700;margin-bottom:0.3rem;"><a href="debate.php?id=<?php echo $d['id'];?>" style="color:var(--text);text-decoration:none;"><?php echo htmlspecialchars($d['title']);?></a></div>
        <div style="font-size:0.83rem;color:var(--muted);"><?php echo htmlspecialchars(substr($d['description'],0,120));?>...</div>
      </div>
      <a href="debate.php?id=<?php echo $d['id'];?>" class="btn btn-outline btn-sm">View</a>
    </div>
    <?php endforeach;?>
  </div>
  <?php endif;?>
</div>
<?php include 'includes/footer.php';?>
