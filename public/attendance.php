<?php
// attendance.php 出欠管理ページ

// --- セッションと認証 ---
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['logged_in'])) { header('Location: login.php'); exit; }
$username = $_SESSION['username'] ?? '';
$role     = $_SESSION['role'] ?? 'member';
$user_id  = $_SESSION['user_id'] ?? 0;

// --- DB接続 ---
$dsn = 'mysql:host=localhost;dbname=データベース名;charset=utf8mb4';
$user = 'ユーザー名';
$pass = 'パス';
$pdo  = new PDO($dsn, $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

// --- CSRF ---
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
function csrf_ok($t){ return hash_equals($_SESSION['csrf'] ?? '', $t ?? ''); }

// --- 定数 ---
const UNDECIDED_ALLOWED = ['面談','実習','学校行事','体調（経過観察）'];
const UNDECIDED_DENY_KEYWORDS = ['バイト','アルバイト','シフト'];

// --- 締切判定（水曜12:00） ---
function after_deadline($deadline_at){
    $now = new DateTime();
    return $now >= new DateTime($deadline_at);
}

// --- 保存処理 ---
$notice = $errors = [];
if ($_SERVER['REQUEST_METHOD']==='POST' && csrf_ok($_POST['csrf'] ?? '')) {
    $pid     = (int)($_POST['practice_id'] ?? 0);
    $status  = $_POST['status'] ?? '';
    $arrival = trim($_POST['arrival_time'] ?? '');
    $reason  = trim($_POST['reason'] ?? '');
    $note    = trim($_POST['note'] ?? '');

    $p = $pdo->prepare("SELECT * FROM practices WHERE id=?");
    $p->execute([$pid]);
    $practice = $p->fetch();
    if (!$practice) $errors[] = '稽古が存在しません';

    if (!$errors) {
        $locked = after_deadline($practice['deadline_at']) && $role!=='admin';
        if ($locked) $errors[] = '締切を過ぎたため編集できません';

        // バリデーション
        if (!in_array($status,['present','absent','late','undecided'],true))
            $errors[]='不正なステータス';

        if ($status === 'late' && $arrival === '') {
            $errors[] = '遅刻の場合は到着予定を入力してください（例: 18:30 / 5限後）';
        }
        if ($status!=='late') $arrival=null;

        if ($status==='undecided'){
            if (!in_array($reason,UNDECIDED_ALLOWED,true))
                $errors[]='未定は指定理由のみ可';
            foreach(UNDECIDED_DENY_KEYWORDS as $ng){
                if (mb_stripos($reason.' '.$note,$ng)!==false)
                    $errors[]='未定をバイト理由では使えません';
            }
        } else $reason=null;

        // 既存出欠データ
        $q=$pdo->prepare("SELECT * FROM attendance WHERE practice_id=? AND user_id=?");
        $q->execute([$pid,$user_id]);
        $old=$q->fetch();

        // 支払い義務判定
        $required = 1; // デフォルト義務あり
        if ($status==='absent' && !after_deadline($practice['deadline_at'])) {
            $required = 0; // 締切前の欠席なら義務なし
        }

        if(!$errors){
            if($old){
                $u=$pdo->prepare("UPDATE attendance 
                                  SET status=?,arrival_time=?,reason=?,note=?,updated_at=NOW() 
                                  WHERE id=?");
                $u->execute([$status,$arrival,$reason,$note,$old['id']]);
            }else{
                $i=$pdo->prepare("INSERT INTO attendance (practice_id,user_id,status,arrival_time,reason,note) 
                                  VALUES (?,?,?,?,?,?)");
                $i->execute([$pid,$user_id,$status,$arrival,$reason,$note]);
            }

            // payments_in.required を更新 or 新規作成
            $check = $pdo->prepare("SELECT id FROM payments_in WHERE user_id=? AND practice_id=?");
            $check->execute([$user_id, $pid]);
            $exists = $check->fetch();

            if ($exists) {
                $upd = $pdo->prepare("UPDATE payments_in SET required=?, updated_at=NOW() WHERE user_id=? AND practice_id=?");
                $upd->execute([$required, $user_id, $pid]);
            } else {
                $ins = $pdo->prepare("INSERT INTO payments_in (user_id, practice_id, type, amount, status, required)
                                      VALUES (?, ?, 'お稽古代', 1000, '未', ?)");
                $ins->execute([$user_id, $pid, $required]);
            }

            $notice[]='保存しました（支払い義務: '.($required?'あり':'なし').'）';
        }
    }
}elseif($_SERVER['REQUEST_METHOD']==='POST'){
    $errors[]='CSRF不正';
}

// --- 一覧 ---
$rows=$pdo->query("
  SELECT p.*,
         (SELECT status FROM attendance a WHERE a.practice_id=p.id AND a.user_id={$user_id} LIMIT 1) AS my_status,
         (SELECT arrival_time FROM attendance a WHERE a.practice_id=p.id AND a.user_id={$user_id} LIMIT 1) AS my_arrival,
         (SELECT reason FROM attendance a WHERE a.practice_id=p.id AND a.user_id={$user_id} LIMIT 1) AS my_reason,
         (SELECT note FROM attendance a WHERE a.practice_id=p.id AND a.user_id={$user_id} LIMIT 1) AS my_note,
         (SELECT required FROM payments_in pi WHERE pi.practice_id=p.id AND pi.user_id={$user_id} ORDER BY pi.id DESC LIMIT 1) AS my_required
  FROM practices p
  WHERE p.practice_date >= CURDATE() - INTERVAL 14 DAY
  ORDER BY p.practice_date ASC
")->fetchAll();

function h($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
?>

<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <title>日本舞踊研究会会員サイト</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    :root { color-scheme: light dark; }
    body { font-family: system-ui, sans-serif; margin:0; background:#f7f7f8; }
  </style>
</head>

<?php include __DIR__.'/header.php'; ?>
<main style="max-width:960px;margin:16px auto;font-family:system-ui;">
  <h1>出欠管理</h1>
  <?php foreach($notice as $n):?><p style="color:green;"><?=h($n)?></p><?php endforeach;?>
  <?php foreach($errors as $e):?><p style="color:red;"><?=h($e)?></p><?php endforeach;?>

  <?php if($role==='admin'): ?>
    <section style="margin:20px 0;padding:12px;border:1px solid #ddd;border-radius:8px;">
      <h2>CSVエクスポート</h2>
      <form method="get" action="attendance_export.php" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
        <label>開始日 <input type="date" name="from" required></label>
        <label>終了日 <input type="date" name="to" required></label>
        <button type="submit">CSV出力</button>
      </form>
    </section>
  <?php endif; ?>

  <table style="border-collapse:collapse;width:100%;background:#fff;">
    <thead><tr>
      <th>日付</th><th>開始</th><th>出欠</th>
    </tr></thead>
    <tbody>
    <?php foreach($rows as $r):
      $locked=after_deadline($r['deadline_at']) && $role!=='admin';
      $s=$r['my_status']??''; $req=(int)($r['my_required']??1);
      ?>
      <tr>
        <td><?= (new DateTime($r['practice_date']))->format('m/d') ?></td>
        <td><?=h(substr($r['start_time'],0,5))?></td>
        
        <td>
          <?php if($locked): ?>
            <?= ['present'=>'出席','absent'=>'欠席','late'=>'遅刻','undecided'=>'未定'][$s]??'未入力' ?>
            <?php if($s==='late' && $r['my_arrival']):?> （到着 <?=h($r['my_arrival'])?>）<?php endif;?>
            <?php if($s==='undecided' && $r['my_reason']):?> （理由 <?=h($r['my_reason'])?>）<?php endif;?>
          <?php else: ?>
            <form method="post">
              <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
              <input type="hidden" name="practice_id" value="<?= (int)$r['id'] ?>">
              <?php $chk=function($v)use($s){return $s===$v?'checked':'';}; ?>
              <label><input type="radio" name="status" value="present" <?=$chk('present')?>>出席</label>
              <label><input type="radio" name="status" value="absent" <?=$chk('absent')?>>欠席</label>
              <label>
                <input type="radio" name="status" value="late" <?=$chk('late')?>>遅刻
                <input type="text" name="arrival_time" placeholder="例: 18:30 / 5限後" 
                       value="<?=h($r['my_arrival'] ?? '')?>" style="margin-left:6px;">
              </label>
              <label>
                <input type="radio" name="status" value="undecided" <?=$chk('undecided')?>>未定
                <select name="reason">
                  <option value="">理由を選択</option>
                  <?php foreach(UNDECIDED_ALLOWED as $opt): ?>
                    <option value="<?=h($opt)?>" <?=($r['my_reason']??'')===$opt?'selected':''?>><?=h($opt)?></option>
                  <?php endforeach;?>
                </select>
              </label>
              <input type="text" name="note" placeholder="メモ" value="<?=h($r['my_note']??'')?>">
              <button type="submit">保存</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach;?>
    </tbody>
  </table>
</main>
</html>
