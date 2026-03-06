<?php
require_once 'includes/config.php';
requireRole('admin');
if (!validateCSRF($_POST['csrf_token']??'')) redirect('admin.php','Invalid request.','error');
$db = getDB();
$action = $_POST['action'] ?? '';
$debateId = (int)($_POST['debate_id'] ?? 0);
if ($action === 'close_debate' && $debateId) {
    $db->prepare("UPDATE debates SET status='completed' WHERE id=?")->execute([$debateId]);
    $deb = $db->prepare("SELECT * FROM debates WHERE id=?"); $deb->execute([$debateId]); $deb=$deb->fetch();
    if ($deb) {
        $pv=$db->query("SELECT COUNT(*) FROM votes WHERE debate_id=$debateId AND side='pro'")->fetchColumn();
        $cv=$db->query("SELECT COUNT(*) FROM votes WHERE debate_id=$debateId AND side='con'")->fetchColumn();
        if ($pv>$cv && $deb['pro_user_id']) { $db->prepare("UPDATE users SET wins=wins+1,points=points+100 WHERE id=?")->execute([$deb['pro_user_id']]); }
        elseif ($cv>$pv && $deb['con_user_id']) { $db->prepare("UPDATE users SET wins=wins+1,points=points+100 WHERE id=?")->execute([$deb['con_user_id']]); }
    }
    redirect("debate.php?id=$debateId",'Debate closed.','success');
}
redirect('admin.php','Action completed.','info');
