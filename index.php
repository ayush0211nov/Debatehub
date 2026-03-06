<?php
require_once 'includes/config.php';
$pageTitle = 'Home';

$db = getDB();

// Stats
$totalUsers   = $db->query("SELECT COUNT(*) FROM users WHERE is_active=1")->fetchColumn();
$totalDebates = $db->query("SELECT COUNT(*) FROM debates")->fetchColumn();
$liveDebates  = $db->query("SELECT COUNT(*) FROM debates WHERE status='live'")->fetchColumn();
$totalVotes   = $db->query("SELECT COUNT(*) FROM votes")->fetchColumn();

// Recent live debates
$liveStmt = $db->query("
    SELECT d.*, c.name AS cat_name, c.icon AS cat_icon,
           pu.username AS pro_name, cu.username AS con_name,
           (SELECT COUNT(*) FROM votes WHERE debate_id=d.id AND side='pro') AS pro_votes,
           (SELECT COUNT(*) FROM votes WHERE debate_id=d.id AND side='con') AS con_votes
    FROM debates d
    JOIN categories c ON c.id=d.category_id
    LEFT JOIN users pu ON pu.id=d.pro_user_id
    LEFT JOIN users cu ON cu.id=d.con_user_id
    WHERE d.status IN ('live','scheduled')
    ORDER BY FIELD(d.status,'live','scheduled'), d.start_time ASC
    LIMIT 6
");
$featuredDebates = $liveStmt->fetchAll();

include 'includes/header.php';
?>

<!-- HERO -->
<div style="min-height:calc(100vh - 64px);display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:3rem 2rem;position:relative;overflow:hidden;">
  <div style="position:absolute;inset:0;pointer-events:none;background:radial-gradient(ellipse 80% 60% at 50% 0%,rgba(255,77,109,0.12),transparent 70%),radial-gradient(ellipse 60% 50% at 80% 100%,rgba(77,121,255,0.1),transparent 60%);"></div>

  <?php if ($liveDebates > 0): ?>
  <div style="display:inline-flex;align-items:center;gap:0.5rem;padding:0.35rem 1rem;border-radius:100px;border:1px solid rgba(255,77,109,0.3);background:rgba(255,77,109,0.08);font-size:0.8rem;font-weight:500;color:var(--accent);margin-bottom:1.5rem;animation:pulse 3s ease infinite;">
    <span style="width:6px;height:6px;border-radius:50%;background:var(--accent);animation:blink 1.2s ease infinite;display:inline-block;"></span>
    <?= $liveDebates ?> Active Debate<?= $liveDebates>1?'s':'' ?> Right Now
  </div>
  <?php endif; ?>

  <h1 style="font-family:'Syne',sans-serif;font-size:clamp(3rem,8vw,6rem);font-weight:800;line-height:0.95;letter-spacing:-0.04em;margin-bottom:1.5rem;">
    <span style="display:block;">Where Ideas</span>
    <span style="display:block;color:var(--accent);">Clash &amp;</span>
    <span style="display:block;">Truth Wins</span>
  </h1>

  <p style="max-width:520px;font-size:1.05rem;color:var(--muted);line-height:1.7;margin-bottom:2.5rem;">
    Join structured debates on topics that matter. Argue your case, vote on outcomes, and rise through the rankings.
  </p>

  <div style="display:flex;gap:1rem;flex-wrap:wrap;justify-content:center;margin-bottom:3.5rem;">
    <?php if (isLoggedIn()): ?>
      <a href="create_debate.php" class="btn btn-primary" style="font-size:1rem;padding:0.75rem 2rem;">Start a Debate &rarr;</a>
    <?php else: ?>
      <a href="register.php" class="btn btn-primary" style="font-size:1rem;padding:0.75rem 2rem;">Join Now &rarr;</a>
    <?php endif; ?>
    <a href="debates.php" class="btn btn-ghost" style="font-size:1rem;padding:0.75rem 2rem;">Browse Debates</a>
  </div>

  <div style="display:flex;gap:3rem;flex-wrap:wrap;justify-content:center;">
    <?php foreach([
      [$totalUsers,  'Registered Debaters'],
      [$totalDebates,'Total Debates'],
      [$totalVotes,  'Votes Cast'],
      [48,           'Categories'],
    ] as [$num,$label]): ?>
    <div style="text-align:center;">
      <div style="font-family:'Syne',sans-serif;font-size:1.9rem;font-weight:800;"><?= number_format($num) ?></div>
      <div style="font-size:0.78rem;color:var(--muted);margin-top:0.2rem;"><?= $label ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- FEATURED DEBATES -->
<?php if (!empty($featuredDebates)): ?>
<div class="page-wrap" style="padding-top:1rem;">
  <div class="section-label">Featured</div>
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;">
    <div class="section-title">Live &amp; Upcoming Debates</div>
    <a href="debates.php" class="btn btn-ghost btn-sm">View All &rarr;</a>
  </div>
  <div class="debates-grid">
    <?php foreach ($featuredDebates as $d):
      $total = $d['pro_votes'] + $d['con_votes'];
      $proPct = $total > 0 ? round($d['pro_votes']/$total*100) : 50;
      $conPct = 100 - $proPct;
    ?>
    <div class="card debate-card">
      <div class="debate-card-top">
        <?= statusBadge($d['status']) ?>
        <span class="category-tag"><?= sanitize($d['cat_icon'].' '.$d['cat_name']) ?></span>
      </div>
      <div class="debate-title"><?= sanitize($d['title']) ?></div>
      <div class="debate-desc"><?= sanitize($d['description']) ?></div>
      <?php if ($total > 0): ?>
      <div class="vote-bar">
        <div class="vote-bar-track"><div class="vote-bar-fill pro" style="width:<?= $proPct ?>%"></div></div>
        <div class="vote-labels"><span class="pro-label">PRO <?= $proPct ?>%</span><span class="con-label">CON <?= $conPct ?>%</span></div>
      </div>
      <?php else: ?>
      <div style="font-size:0.79rem;color:var(--muted);">Voting opens when debate starts</div>
      <?php endif; ?>
      <div class="debate-footer">
        <div class="participants-info">
          <div class="avatars">
            <?php if ($d['pro_name']): ?><div class="avatar-sm" style="background:var(--pro);"><?= strtoupper(substr($d['pro_name'],0,1)) ?></div><?php endif; ?>
            <?php if ($d['con_name']): ?><div class="avatar-sm" style="background:var(--con);"><?= strtoupper(substr($d['con_name'],0,1)) ?></div><?php endif; ?>
          </div>
          <?= $total ?> vote<?= $total!=1?'s':'' ?>
        </div>
        <a href="debate.php?id=<?= $d['id'] ?>" class="btn btn-outline btn-sm"><?= $d['status']==='live'?'Watch Live':'View' ?></a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<!-- FEATURES -->
<div class="page-wrap">
  <div class="section-label">Why DebateHub</div>
  <div class="section-title">Built for serious debate</div>
  <div class="col-3" style="margin-top:2rem;">
    <?php foreach([
      ['&#127919;','Structured Rounds','Opening arguments, rebuttals, and closing statements — timed and organized for maximum clarity.'],
      ['&#128499;&#65039;','Live Audience Voting','Real-time vote tallying with anti-duplicate protection. See who is winning as debate unfolds.'],
      ['&#127942;','Ranking &amp; Badges','Climb the leaderboard with wins, earn badges like Debate Master and Rising Star.'],
      ['&#128737;&#65039;','Moderated Platform','Admin approval workflow, moderators, and reporting keep debates constructive.'],
      ['&#128197;','Scheduling System','Schedule debates in advance. Get notified when your debate is about to start.'],
      ['&#128276;','Smart Notifications','Stay informed with debate approvals, follow alerts, replies, and voting results.'],
    ] as [$icon,$title,$desc]): ?>
    <div class="card" style="transition:all 0.22s;">
      <div style="font-size:1.7rem;margin-bottom:0.9rem;"><?= $icon ?></div>
      <div style="font-family:'Syne',sans-serif;font-weight:700;margin-bottom:0.5rem;"><?= $title ?></div>
      <div style="font-size:0.83rem;color:var(--muted);line-height:1.6;"><?= $desc ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<style>
@keyframes pulse{0%,100%{box-shadow:0 0 0 0 rgba(255,77,109,0.2);}50%{box-shadow:0 0 0 8px rgba(255,77,109,0);}}
@keyframes blink{0%,100%{opacity:1;}50%{opacity:0.2;}}
</style>

<?php include 'includes/footer.php'; ?>
