<?php
// --- schedule.php : 予定の作成・管理 ---
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['logged_in'])) { header('Location: login.php'); exit; }

$role = $_SESSION['role'] ?? 'member';

$dsn = 'mysql:host=localhost;dbname=データベース名;charset=utf8mb4';
$user = 'ユーザー名';
$pass = 'パス';
$pdo = new PDO($dsn, $user, $pass, [
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

// CSRF
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
function csrf_ok($t){ return hash_equals($_SESSION['csrf'] ?? '', $t ?? ''); }

$notice = $errors = [];

// 締切計算（水曜12:00）
function compute_deadline_for_week($practiceDate){
  $d = new DateTime($practiceDate);
  $dow = (int)$d->format('N'); // Mon=1..Sun=7
  $diff = 3 - $dow; // 水曜との差
  $deadline = (clone $d)->modify("$diff days")->setTime(12,0,0);
  return $deadline;
}

/* =========================
   単発追加 (admin only)
   ========================= */
if ($role === 'admin' && ($_POST['action'] ?? '') === 'add_one' && csrf_ok($_POST['csrf'] ?? '')) {
  $date = $_POST['practice_date'] ?? '';
  $time = $_POST['start_time'] ?? '18:00';
  $etype = $_POST['event_type'] ?? 'その他';

  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $errors[] = '日付が不正です';
  if (!preg_match('/^\d{2}:\d{2}$/', $time)) $errors[] = '時刻が不正です';

  if (!$errors) {
    $deadline = compute_deadline_for_week($date);
    $sql = "INSERT INTO practices (event_type, practice_date, start_time, deadline_at)
            VALUES (?,?,?,?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$etype, $date, "$time:00", $deadline->format('Y-m-d H:i:s')]);

    $practice_id = $pdo->lastInsertId();

    // 稽古なら部員全員分のお稽古代1000円を追加
    if ($etype === '稽古') {
      $users = $pdo->query("SELECT id FROM users WHERE role='member'")->fetchAll();
      $ins = $pdo->prepare("INSERT INTO payments_in (user_id, practice_id, type, amount, status, required)
                            VALUES (?,?,?,?, '未', 1)");
      foreach ($users as $u) {
        $ins->execute([$u['id'], $practice_id, 'お稽古代', 1000]);
      }
    }

    $notice[] = '予定を追加しました';
  }
}
/* =========================
   月次自動生成（admin only）
   ========================= */
if ($role === 'admin' && ($_POST['action'] ?? '') === 'gen_month' && csrf_ok($_POST['csrf'] ?? '')) {
  $ym   = $_POST['yearmonth'] ?? ''; // 例: 2025-10
  $time = $_POST['start_time'] ?? '18:00';

  if (!preg_match('/^\d{4}-\d{2}$/', $ym)) $errors[] = '年月が不正です';
  if (!preg_match('/^\d{2}:\d{2}$/', $time)) $errors[] = '時刻が不正です';

  if (!$errors) {
    $first = new DateTime("{$ym}-01");
    $cur = clone $first;
    $cur->modify('first friday of this month');
    $end = (clone $first)->modify('last day of this month');

    $ins = $pdo->prepare("INSERT INTO practices (event_type, practice_date, start_time, deadline_at)
                          VALUES (?,?,?,?)");

    while ($cur <= $end) {
      $date = $cur->format('Y-m-d');
      $deadline = compute_deadline_for_week($date);

      // 重複チェック
      $ex = $pdo->prepare("SELECT 1 FROM practices WHERE practice_date=?");
      $ex->execute([$date]);
      if (!$ex->fetch()) {
        $ins->execute(['稽古', $date, "$time:00", $deadline->format('Y-m-d H:i:s')]);
        $practice_id = $pdo->lastInsertId();

        // 部員全員分のお稽古代
        $users = $pdo->query("SELECT id FROM users WHERE role='member'")->fetchAll();
        $pstmt = $pdo->prepare("INSERT INTO payments_in (user_id, practice_id, type, amount, status, required)
                                VALUES (?,?,?,?, '未', 1)");
        foreach ($users as $u) {
          $pstmt->execute([$u['id'], $practice_id, 'お稽古代', 1000]);
        }
      }
      $cur->modify('+7 days');
    }
    $notice[] = $ym.' の金曜を自動生成しました';
  }
}

/* =========================
   削除 (admin only)
   ========================= */
if ($role === 'admin' && ($_POST['action'] ?? '') === 'delete' && csrf_ok($_POST['csrf'] ?? '')) {
  $id = (int)($_POST['id'] ?? 0);
  $pdo->prepare("DELETE FROM practices WHERE id=?")->execute([$id]);
  $notice[] = '削除しました';
}

/* =========================
   一覧取得
   ========================= */
$list = $pdo->query("
  SELECT * FROM practices
  WHERE practice_date >= CURDATE() - INTERVAL 14 DAY
  ORDER BY practice_date ASC
")->fetchAll();

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <title>予定管理</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body { font-family: system-ui, sans-serif; margin:0; background:#f7f7f8; }
    main { max-width:960px; margin:16px auto; padding:0 12px; }
    table { border-collapse:collapse; width:100%; margin-top:12px; }
    th,td { border:1px solid #ccc; padding:6px; text-align:left; }
  </style>
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>

<main>
  <h1>予定一覧</h1>

  <?php foreach ($notice as $n): ?><p style="color:green;"><?=h($n)?></p><?php endforeach; ?>
  <?php foreach ($errors as $e): ?><p style="color:red;"><?=h($e)?></p><?php endforeach; ?>

  <?php if ($role==='admin'): ?>
  <section style="margin:16px 0;padding:12px;border:1px solid #ddd;border-radius:8px;">
    <h2>単発追加</h2>
    <form method="post">
      <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
      <input type="hidden" name="action" value="add_one">
      <label>日付 <input type="date" name="practice_date" required></label>
      <label>開始 <input type="time" name="start_time" value="18:00" required></label>
      <label>種類 
        <select name="event_type">
          <option value="稽古">稽古</option>
          <option value="合宿">合宿</option>
          <option value="つぼみ会">つぼみ会</option>
          <option value="その他">その他</option>
        </select>
      </label>
      <button type="submit">追加</button>
    </form>
  </section>
  <section style="margin:16px 0;padding:12px;border:1px solid #ddd;border-radius:8px;">
  <h2>月次自動生成（その月の金曜）</h2>
  <form method="post" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
    <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
    <input type="hidden" name="action" value="gen_month">
    <label>年月 <input type="month" name="yearmonth" required></label>
    <label>開始 <input type="time" name="start_time" value="18:00" required></label>
    <button type="submit">自動生成</button>
  </form>
</section>
  <?php endif; ?>
  

  <section>
    <h2>一覧</h2>
    <table>
      <thead>
        <tr>
          <th>ID</th><th>種類</th><th>日付</th><th>開始</th><th>締切</th>
          <?php if ($role==='admin'): ?><th>操作</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($list as $row): ?>
        <tr>
          <td><?= (int)$row['id'] ?></td>
          <td><?= h($row['event_type']) ?></td>
          <td><?= h($row['practice_date']) ?></td>
          <td><?= h(substr($row['start_time'],0,5)) ?></td>
          <td><?= h((new DateTime($row['deadline_at']))->format('Y-m-d H:i')) ?></td>
          <?php if ($role==='admin'): ?>
          <td>
            <form method="post" onsubmit="return confirm('削除しますか？');">
              <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
              <button type="submit">削除</button>
            </form>
          </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>
</main>
</body>
</html>