
<?php require_once __DIR__ . '/../../includes/config.php'; require_role('seeker');
$uid = current_user()['id'];
if($_SERVER['REQUEST_METHOD']==='POST'){
  $advisor_email = trim($_POST['advisor_email'] ?? '');
  $stmt = $pdo->prepare("SELECT id FROM users WHERE email=? AND role='advisor'");
  $stmt->execute([$advisor_email]);
  $aid = $stmt->fetchColumn();
  if(!$aid){ flash('Advisor not found'); header('Location: /seeker/preferences.php'); exit; }
  $ins = $pdo->prepare("INSERT INTO advisor_messages (seeker_id, advisor_id, subject, message) VALUES (?,?,?,?)");
  $ins->execute([$uid, $aid, $_POST['subject'], $_POST['message']]);
  flash('Message sent to advisor'); header('Location: /seeker/preferences.php'); exit;
}
header('Location: /seeker/preferences.php');
