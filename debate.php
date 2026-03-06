<?php
require_once 'includes/config.php';
$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('debates.php', 'Debate not found.', 'error');

$db = getDB();
$stmt = $db->prepare("SELECT d.*, c.name AS cat_name, c.icon AS cat_icon, u.username AS creator_name, pu.username AS pro_name, pu.avatar_color AS pro_color, cu.username AS con_name, cu.avatar_color AS con_color, (SELECT COUNT(*) FROM votes WHERE debate_id=d.id AND side='pro') AS pro_votes, (SELECT COUNT(*) FROM votes WHERE debate_id=d.id AND side='con') AS con_votes FROM debates d JOIN categories c ON c.id=d.category_id JOIN users u ON u.id=d.creator_id LEFT JOIN users pu ON pu.id=d.pro_user_id LEFT JOIN users cu ON cu.id=d.con_user_id WHERE d.id=?");
$stmt->execute([$id]);
$debate = $stmt->fetch();
if (!$debate) redirect('debates.php', 'Debate not found.', 'error');

$pageTitle = $debate['title'];
$tv = $debate['pro_votes'] + $debate['con_votes'];
$proPct = $tv > 0 ? round($debate['pro_votes']/$tv*100) : 50;
$conPct = 100 - $proPct;

// Check if user voted
$userVote = null;
if (isLoggedIn()) {
    $vs = $db->prepare("SELECT side FROM votes WHERE debate_id=? AND user_id=?");
    $vs->execute([$id, $_SESSION['user_id']]);
    $vr = $vs->fetch();
    $userVote = $vr ? $vr['side'] : null;
}

// Handle vote submission
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['vote'])) {
    requireLogin();
    if (!validateCSRF($_POST['csrf_token'] ?? '')) redirect("debate.php?id=$id", 'Invalid request.', 'error');
    if ($debate['status'] !== 'live') redirect("debate.php?id=$id", 'Voting is only open for live debates.', 'error');
    if ($userVote) redirect("debate.php?id=$id", 'You already voted!', 'error');
    $side = $_POST['vote'] === 'pro' ? 'pro' : 'con';
    $ins = $db->prepare("INSERT INTO votes (debate_id, user_id, side) VALUES (?,?,?)");
    $ins->execute([$id, $_SESSION['user_id'], $side]);
    redirect("debate.php?id=$id", 'Vote recorded! Thank you.', 'success');
}

// Handle comment
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['comment'])) {
    requireLogin();
    if (!validateCSRF($_POST['csrf_token'] ?? '')) redirect("debate.php?id=$id", 'Invalid request.', 'error');
    $content = trim($_POST['comment']);
    if (strlen($content) > 0 && strlen($content) <= 500) {
        $ins = $db->prepare("INSERT INTO comments (debate_id, user_id, content) VALUES (?,?,?)");
        $ins->execute([$id, $_SESSION['user_id'], $content]);
        redirect("debate.php?id=$id", 'Comment posted!', 'success');
    }
}

// Handle argument submission
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['argument'])) {
    requireLogin();
    if (!validateCSRF($_POST['csrf_token'] ?? '')) redirect("debate.php?id=$id", 'Invalid.', 'error');
    $uid = $_SESSION['user_id'];
    $side = ($uid == $debate['pro_user_id']) ? 'pro' : (($uid == $debate['con_user_id']) ? 'con' : null);
    if (!$side) redirect("debate.php?id=$id", 'You are not a participant.', 'error');
    if ($debate['status'] !== 'live') redirect("debate.php?id=$id", 'Debate is not live.', 'error');
    $content = trim($_POST['argument']);
    if (strlen($content) >= 10) {
        $ins = $db->prepare("INSERT INTO arguments (debate_id, user_id, side, round_num, content) VALUES (?,?,?,?,?)");
        $ins->execute([$id, $uid, $side, $debate['round'], $content]);
        redirect("debate.php?id=$id", 'Argument submitted!', 'success');
    }
}

// Fetch arguments
$args = $db->prepare("SELECT a.*, u.username FROM arguments a JOIN users u ON u.id=a.user_id WHERE a.debate_id=? ORDER BY a.created_at ASC");
$args->execute([$id]);
$arguments = $args->fetchAll();

// Fetch comments
$comStmt = $db->prepare("SELECT c.*, u.username, u.avatar_color FROM comments c JOIN users u ON u.id=c.user_id WHERE c.debate_id=? ORDER BY c.created_at DESC LIMIT 30");
$comStmt->execute([$id]);
$comments = $comStmt->fetchAll();

include 'includes/header.php';
?>
<div class="page-wrap">
  <div style="margin-bottom:1rem;">
    <a href="debates.php" style="color:var(--muted);text-decoration:none;font-size:0.85rem;">&larr; Back to Debates</a>
  </div>

  <div class="live-hero">
    <div class="live-header">
      <div>
        <?php echo statusBadge($debate['status']); ?>
        <span class="category-tag" style="margin-left:0.5rem;"><?php echo htmlspecialchars($debate['cat_icon'].' '.$debate['cat_name']); ?></span>
      </div>
      <?php if ($debate['status'] === 'live'): ?>
      <div style="text-align:center;">
        <div class="countdown-display" id="countdown">LIVE</div>
        <div class="round-label">Round <?php echo $debate['round']; ?></div>
      </div>
      <div class="live-badge"><div class="live-dot"></div> LIVE &mdash; <?php echo $tv; ?> votes</div>
      <?php endif; ?>
    </div>

    <h1 style="font-family:'Syne',sans-serif;font-size:clamp(1.3rem,3vw,2rem);font-weight:800;letter-spacing:-0.03em;margin-bottom:0.75rem;"><?php echo htmlspecialchars($debate['title']); ?></h1>
    <p style="color:var(--muted);font-size:0.92rem;line-height:1.6;margin-bottom:1.5rem;"><?php echo htmlspecialchars($debate['description']); ?></p>

    <div class="debaters-grid">
      <div class="debater-side">
        <?php if ($debate['pro_name']): ?>
        <div class="user-avatar" style="width:64px;height:64px;font-size:1.4rem;background:<?php echo htmlspecialchars($debate['pro_color']??'#22c55e'); ?>;"><?php echo strtoupper(substr($debate['pro_name'],0,1)); ?></div>
        <div class="debater-name-sm"><?php echo htmlspecialchars($debate['pro_name']); ?></div>
        <span class="debater-role pro">PRO</span>
        <?php else: ?>
        <div class="user-avatar" style="width:64px;height:64px;font-size:1.4rem;background:var(--surface2);color:var(--muted);">?</div>
        <div class="debater-name-sm" style="color:var(--muted);">TBD</div>
        <span class="debater-role pro">PRO</span>
        <?php endif; ?>
      </div>
      <div class="vs-text">VS</div>
      <div class="debater-side">
        <?php if ($debate['con_name']): ?>
        <div class="user-avatar" style="width:64px;height:64px;font-size:1.4rem;background:<?php echo htmlspecialchars($debate['con_color']??'#ef4444'); ?>;"><?php echo strtoupper(substr($debate['con_name'],0,1)); ?></div>
        <div class="debater-name-sm"><?php echo htmlspecialchars($debate['con_name']); ?></div>
        <span class="debater-role con">CON</span>
        <?php else: ?>
        <div class="user-avatar" style="width:64px;height:64px;font-size:1.4rem;background:var(--surface2);color:var(--muted);">?</div>
        <div class="debater-name-sm" style="color:var(--muted);">TBD</div>
        <span class="debater-role con">CON</span>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-sidebar">
    <div>
      <!-- ARGUMENTS -->
      <div class="card" style="margin-bottom:1.5rem;">
        <div class="card-title">&#127919; Arguments</div>
        <?php if (empty($arguments)): ?>
        <div style="color:var(--muted);font-size:0.85rem;text-align:center;padding:1rem 0;">No arguments yet. The debate will begin soon.</div>
        <?php else: ?>
        <?php foreach ($arguments as $arg): ?>
        <div class="argument-box <?php echo $arg['side']; ?>">
          <div class="argument-meta">
            <?php echo $arg['side']==='pro'?'&#128994;':'&#128308;'; ?> 
            <?php echo htmlspecialchars($arg['username']); ?> &mdash; 
            <?php echo strtoupper($arg['side']); ?> &middot; 
            Round <?php echo $arg['round_num']; ?> &middot; 
            <?php echo timeAgo($arg['created_at']); ?>
          </div>
          <?php echo nl2br(htmlspecialchars($arg['content'])); ?>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>

        <?php if (isLoggedIn() && $debate['status']==='live' && in_array($_SESSION['user_id'], [$debate['pro_user_id'],$debate['con_user_id']])): ?>
        <div class="divider"></div>
        <div style="font-weight:600;font-size:0.88rem;margin-bottom:0.75rem;">Submit Your Argument</div>
        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?php echo generateCSRF(); ?>">
          <div class="form-group">
            <textarea name="argument" placeholder="Write your argument..." rows="4" maxlength="2000" required></textarea>
          </div>
          <button type="submit" class="btn btn-primary">Submit Argument</button>
        </form>
        <?php endif; ?>
      </div>

      <!-- COMMENTS -->
      <div class="card">
        <div class="card-title">&#128172; Spectator Comments</div>
        <?php if (isLoggedIn()): ?>
        <form method="POST" style="margin-bottom:1rem;">
          <input type="hidden" name="csrf_token" value="<?php echo generateCSRF(); ?>">
          <div style="display:flex;gap:0.6rem;">
            <input type="text" name="comment" placeholder="Add a comment..." maxlength="500" style="flex:1;margin:0;" required>
            <button type="submit" class="btn btn-primary btn-sm">Post</button>
          </div>
        </form>
        <?php endif; ?>
        <?php if (empty($comments)): ?>
        <div style="color:var(--muted);font-size:0.85rem;text-align:center;padding:0.75rem 0;">No comments yet. Be the first!</div>
        <?php else: ?>
        <?php foreach ($comments as $c): ?>
        <div class="comment-item">
          <div class="user-avatar" style="width:32px;height:32px;font-size:0.75rem;background:<?php echo htmlspecialchars($c['avatar_color']); ?>;"><?php echo strtoupper(substr($c['username'],0,1)); ?></div>
          <div class="comment-body">
            <div class="comment-user"><?php echo htmlspecialchars($c['username']); ?> <span class="comment-time">&middot; <?php echo timeAgo($c['created_at']); ?></span></div>
            <div class="comment-text"><?php echo htmlspecialchars($c['content']); ?></div>
          </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- SIDEBAR -->
    <div>
      <!-- VOTE -->
      <?php if ($debate['status']==='live'): ?>
      <div class="card" style="margin-bottom:1rem;">
        <div class="card-title">&#128499;&#65039; Cast Your Vote</div>
        <?php if ($userVote): ?>
        <div class="alert alert-success">You voted <strong><?php echo strtoupper($userVote); ?></strong>!</div>
        <?php elseif (!isLoggedIn()): ?>
        <div style="color:var(--muted);font-size:0.88rem;margin-bottom:1rem;"><a href="login.php" style="color:var(--accent);">Login</a> to vote.</div>
        <?php else: ?>
        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?php echo generateCSRF(); ?>">
          <div class="vote-box">
            <button type="submit" name="vote" value="pro" class="vote-option pro-vote">
              <div style="font-weight:700;color:var(--pro);margin-bottom:0.3rem;">PRO</div>
              <div class="vote-pct pro"><?php echo $proPct; ?>%</div>
              <div style="font-size:0.75rem;color:var(--muted);"><?php echo $debate['pro_votes']; ?> votes</div>
            </button>
            <button type="submit" name="vote" value="con" class="vote-option con-vote">
              <div style="font-weight:700;color:var(--con);margin-bottom:0.3rem;">CON</div>
              <div class="vote-pct con"><?php echo $conPct; ?>%</div>
              <div style="font-size:0.75rem;color:var(--muted);"><?php echo $debate['con_votes']; ?> votes</div>
            </button>
          </div>
        </form>
        <?php endif; ?>
        <?php if ($tv > 0): ?>
        <div class="vote-bar" style="margin-top:1rem;">
          <div class="vote-bar-track"><div class="vote-bar-fill pro" style="width:<?php echo $proPct; ?>%"></div></div>
          <div class="vote-labels"><span class="pro-label">PRO <?php echo $proPct; ?>%</span><span class="con-label">CON <?php echo $conPct; ?>%</span></div>
        </div>
        <?php endif; ?>
      </div>
      <?php elseif ($debate['status']==='completed'): ?>
      <div class="card" style="margin-bottom:1rem;">
        <div class="card-title">&#127942; Final Result</div>
        <div class="vote-bar" style="margin-bottom:0.75rem;">
          <div class="vote-bar-track"><div class="vote-bar-fill pro" style="width:<?php echo $proPct; ?>%"></div></div>
          <div class="vote-labels"><span class="pro-label">PRO <?php echo $proPct; ?>%</span><span class="con-label">CON <?php echo $conPct; ?>%</span></div>
        </div>
        <?php if ($proPct > $conPct): ?>
        <div style="text-align:center;padding:0.75rem;background:rgba(34,197,94,0.1);border-radius:8px;color:var(--pro);font-weight:700;">&#127942; PRO wins! — <?php echo htmlspecialchars($debate['pro_name']??'TBD'); ?></div>
        <?php elseif ($conPct > $proPct): ?>
        <div style="text-align:center;padding:0.75rem;background:rgba(239,68,68,0.1);border-radius:8px;color:var(--con);font-weight:700;">&#127942; CON wins! — <?php echo htmlspecialchars($debate['con_name']??'TBD'); ?></div>
        <?php else: ?>
        <div style="text-align:center;padding:0.75rem;background:var(--surface2);border-radius:8px;color:var(--muted);font-weight:700;">&#129300; It's a tie!</div>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <!-- DEBATE INFO -->
      <div class="card" style="margin-bottom:1rem;">
        <div class="card-title">&#8505;&#65039; Debate Info</div>
        <div style="display:flex;flex-direction:column;gap:0.6rem;font-size:0.85rem;">
          <div style="display:flex;justify-content:space-between;"><span style="color:var(--muted);">Category</span><span><?php echo htmlspecialchars($debate['cat_icon'].' '.$debate['cat_name']); ?></span></div>
          <div style="display:flex;justify-content:space-between;"><span style="color:var(--muted);">Created by</span><a href="profile.php?id=<?php echo $debate['creator_id']; ?>" style="color:var(--accent);"><?php echo htmlspecialchars($debate['creator_name']); ?></a></div>
          <?php if ($debate['start_time']): ?>
          <div style="display:flex;justify-content:space-between;"><span style="color:var(--muted);">Start time</span><span><?php echo date('M j, Y g:i A', strtotime($debate['start_time'])); ?></span></div>
          <?php endif; ?>
          <div style="display:flex;justify-content:space-between;"><span style="color:var(--muted);">Duration</span><span><?php echo $debate['duration_min']; ?> minutes</span></div>
          <div style="display:flex;justify-content:space-between;"><span style="color:var(--muted);">Total votes</span><span><?php echo $tv; ?></span></div>
          <div style="display:flex;justify-content:space-between;"><span style="color:var(--muted);">Comments</span><span><?php echo count($comments); ?></span></div>
        </div>
      </div>

      <?php if (isModerator() && $debate['status']==='live'): ?>
      <div class="card">
        <div class="card-title">&#128737;&#65039; Moderator Tools</div>
        <div style="display:flex;flex-direction:column;gap:0.5rem;">
          <form method="POST" action="admin_action.php">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRF(); ?>">
            <input type="hidden" name="action" value="close_debate">
            <input type="hidden" name="debate_id" value="<?php echo $debate['id']; ?>">
            <button type="submit" class="btn btn-danger btn-sm" style="width:100%;">Close Debate Early</button>
          </form>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include 'includes/footer.php';?>
