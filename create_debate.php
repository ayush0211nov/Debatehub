<?php
require_once 'includes/config.php';
$pageTitle = 'Create Debate';
requireLogin();
$db = getDB();
$cats = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$users = $db->query("SELECT id,username FROM users WHERE is_active=1 ORDER BY username")->fetchAll();
$errors = [];
$data = ['title'=>'','description'=>'','category_id'=>'','duration_min'=>45,'start_time'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF($_POST['csrf_token'] ?? '')) { $errors[] = 'Invalid form.'; }
    else {
        $data['title']       = trim($_POST['title'] ?? '');
        $data['description'] = trim($_POST['description'] ?? '');
        $data['category_id'] = (int)($_POST['category_id'] ?? 0);
        $data['duration_min']= max(15,min(180,(int)($_POST['duration_min'] ?? 45)));
        $data['start_time']  = trim($_POST['start_time'] ?? '');
        $proId = (int)($_POST['pro_user_id'] ?? 0);
        $conId = (int)($_POST['con_user_id'] ?? 0);

        if (strlen($data['title']) < 10) $errors[] = 'Title must be at least 10 characters.';
        if (strlen($data['description']) < 20) $errors[] = 'Description must be at least 20 characters.';
        if (!$data['category_id']) $errors[] = 'Please select a category.';
        if (!$data['start_time']) $errors[] = 'Please set a start time.';
        if ($proId && $conId && $proId === $conId) $errors[] = 'PRO and CON debaters must be different people.';

        if (empty($errors)) {
            $stmt = $db->prepare("INSERT INTO debates (title,description,category_id,creator_id,pro_user_id,con_user_id,status,start_time,duration_min) VALUES (?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$data['title'],$data['description'],$data['category_id'],$_SESSION['user_id'],$proId?:null,$conId?:null,'pending',$data['start_time'],$data['duration_min']]);
            $newId = $db->lastInsertId();
            redirect('debate.php?id='.$newId, 'Debate submitted for admin approval!', 'success');
        }
    }
}
include 'includes/header.php';
?>
<div class="page-wrap" style="max-width:760px;">
  <div class="page-header">
    <div class="section-label">Create</div>
    <div class="section-title">New Debate</div>
    <p class="section-sub">Your debate will be reviewed by an admin before publishing.</p>
  </div>
  <?php foreach($errors as $e): ?><div class="alert alert-error">&#x274C; <?php echo htmlspecialchars($e);?></div><?php endforeach;?>
  <div class="card" style="padding:2rem;">
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?php echo generateCSRF();?>">
      <div class="form-group">
        <label>Debate Title *</label>
        <input type="text" name="title" value="<?php echo htmlspecialchars($data['title']);?>" placeholder="e.g. Should AI be regulated by governments?" required maxlength="200">
        <div class="form-hint">Be clear and specific. Make it a question or clear statement.</div>
      </div>
      <div class="form-group">
        <label>Description *</label>
        <textarea name="description" placeholder="Provide context and background for the debate..." required maxlength="1000"><?php echo htmlspecialchars($data['description']);?></textarea>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Category *</label>
          <select name="category_id" required>
            <option value="">Select category...</option>
            <?php foreach($cats as $c): ?>
            <option value="<?php echo $c['id'];?>" <?php echo $data['category_id']==$c['id']?'selected':'';?>><?php echo htmlspecialchars($c['icon'].' '.$c['name']);?></option>
            <?php endforeach;?>
          </select>
        </div>
        <div class="form-group">
          <label>Duration (minutes)</label>
          <input type="number" name="duration_min" value="<?php echo $data['duration_min'];?>" min="15" max="180" step="15">
        </div>
      </div>
      <div class="form-group">
        <label>Start Date &amp; Time *</label>
        <input type="datetime-local" name="start_time" value="<?php echo htmlspecialchars($data['start_time']);?>" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>PRO Debater (optional)</label>
          <select name="pro_user_id">
            <option value="">Select user...</option>
            <?php foreach($users as $u): ?>
            <option value="<?php echo $u['id'];?>"><?php echo htmlspecialchars($u['username']);?></option>
            <?php endforeach;?>
          </select>
          <div class="form-hint">Person arguing FOR the topic</div>
        </div>
        <div class="form-group">
          <label>CON Debater (optional)</label>
          <select name="con_user_id">
            <option value="">Select user...</option>
            <?php foreach($users as $u): ?>
            <option value="<?php echo $u['id'];?>"><?php echo htmlspecialchars($u['username']);?></option>
            <?php endforeach;?>
          </select>
          <div class="form-hint">Person arguing AGAINST the topic</div>
        </div>
      </div>
      <div style="display:flex;gap:1rem;margin-top:0.5rem;">
        <button type="submit" class="btn btn-primary">Submit for Approval</button>
        <a href="debates.php" class="btn btn-ghost">Cancel</a>
      </div>
    </form>
  </div>
</div>
<?php include 'includes/footer.php';?>
