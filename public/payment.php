<?php
// --- payment.php : 支払い管理 ---
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['logged_in'])) { header('Location: login.php'); exit; }

$role    = $_SESSION['role'] ?? 'member';
$user_id = $_SESSION['user_id'] ?? 0;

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

/* ▼ 入金一覧取得 ▼ */
if ($role === 'admin') {
    // 管理者は全員分
    $in_sql = "SELECT p.*, u.username AS member_name, pr.practice_date, pr.event_type
               FROM payments_in p
               JOIN users u ON p.user_id = u.id
               LEFT JOIN practices pr ON p.practice_id = pr.id
               ORDER BY pr.practice_date DESC, p.updated_at DESC";
    $in = $pdo->query($in_sql)->fetchAll();
} else {
    // 一般部員は自分だけ
    $in_sql = "SELECT p.*, pr.practice_date, pr.event_type
               FROM payments_in p
               LEFT JOIN practices pr ON p.practice_id = pr.id
               WHERE p.user_id = ?
               ORDER BY pr.practice_date DESC, p.updated_at DESC";
    $stmt = $pdo->prepare($in_sql);
    $stmt->execute([$user_id]);
    $in = $stmt->fetchAll();
}

/* ▼ 重複除去（user_id × practice_id ごとに最新だけ） ▼ */
$filtered = [];
foreach ($in as $row) {
    $key = $row['user_id'].'-'.$row['practice_id'];
    if (!isset($filtered[$key]) || $filtered[$key]['updated_at'] < $row['updated_at']) {
        $filtered[$key] = $row;
    }
}
$in = array_values($filtered);
// 入金データ追加（admin）
if ($role === 'admin' && ($_POST['action'] ?? '') === 'add_in' && csrf_ok($_POST['csrf'] ?? '')) {
    $user_id   = (int)($_POST['user_id'] ?? 0);
    $type      = trim($_POST['type'] ?? '');
    $amount    = (int)($_POST['amount'] ?? 0);
    $note      = trim($_POST['note'] ?? '');

    if ($user_id && $type && $amount > 0) {
        $sql = "INSERT INTO payments_in (user_id, type, amount, status, required, note)
                VALUES (?,?,?,?,?,?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id, $type, $amount, '未', 1, $note]);
        $notice[] = "入金データを追加しました";
    } else {
        $errors[] = "入力が不正です";
    }
}

/* ▼ 立替一覧取得 ▼ */
if ($role === 'admin') {
    $out_sql = "SELECT o.*, u.username AS payer_name
                FROM payments_out o
                JOIN users u ON o.user_id = u.id
                ORDER BY o.created_at DESC";
    $out_list = $pdo->query($out_sql)->fetchAll();
} else {
    $out_sql = "SELECT o.*, u.username AS payer_name
                FROM payments_out o
                JOIN users u ON o.user_id = u.id
                WHERE o.user_id = ?
                ORDER BY o.created_at DESC";
    $stmt = $pdo->prepare($out_sql);
    $stmt->execute([$user_id]);
    $out_list = $stmt->fetchAll();
}

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>


<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <title>日本舞踊研究会会員サイト</title>
  <style>
    th,td { border:1px solid #ddd; padding:6px; }
  </style>
</head>
<?php include __DIR__ . '/header.php'; ?>

<main style="max-width:960px;margin:16px auto;">
  <h2>支払い管理</h2>
  <?php foreach ($notice as $n): ?><p style="color:#090;"><?=h($n)?></p><?php endforeach; ?>
  <h3>入金（部員から部へ）</h3>

  <?php if ($role==='admin'): ?>
  <section style="margin:16px 0;padding:12px;border:1px solid #ddd;border-radius:8px;">
    <h4>入金データ追加</h4>
    <form method="post">
      <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
      <input type="hidden" name="action" value="add_in">

      <label>ユーザー:
        <select name="user_id" required>
          <?php
          $users = $pdo->query("SELECT id, username FROM users ORDER BY username")->fetchAll();
          foreach ($users as $u) {
              echo '<option value="'.h($u['id']).'">'.h($u['username']).'</option>';
          }
          ?>
        </select>
      </label>

      <label>種類:
        <select name="type" required>
          <option value="月会費">月会費</option>
          <option value="お稽古代">お稽古代</option>
          <option value="合宿費">合宿費</option>
          <option value="つぼみ会費">つぼみ会費</option>
          <option value="その他">その他</option>
        </select>
      </label>

      <label>メモ <input type="text" name="note" placeholder="例: 10月分 / 書籍代"></label>
      <label>金額 <input type="number" name="amount" required></label>

      <button type="submit">追加</button>
    </form>
  </section>
  <?php endif; ?>

  <!-- ▼ここから入金一覧のテーブル -->
  <table style="border-collapse:collapse;width:100%;">
    <thead>
      <tr>
        <th>ID</th>
        <?php if ($role==='admin'): ?><th>部員</th><?php endif; ?>
        <th>種別</th>
        <th>対象</th>
        <th>金額</th>
        <th>状況</th>
        <th>義務</th>
        <?php if ($role==='admin'): ?><th>操作</th><?php endif; ?>
      </tr>
    </thead>
  <tbody>
    <?php foreach ($in as $row): ?>
      <tr>
        <td><?= (int)$row['id'] ?></td>
        <?php if ($role==='admin'): ?>
          <td><?= h($row['member_name']) ?></td>
        <?php endif; ?>
        <td>
          <?= h($row['type']) ?>
          <?php if (!empty($row['note'])): ?>
          <?php endif; ?>
        </td>
        <td>
  <?php if (!empty($row['practice_date'])): ?>
    <?= h($row['event_type']) ?> (<?= (new DateTime($row['practice_date']))->format('m/d') ?>)
  <?php elseif (!empty($row['note'])): ?>
    <?= h($row['note']) ?>
  <?php else: ?>
    ―
  <?php endif; ?>
</td>

        <td><?= h($row['amount']) ?>円</td>
        <td><?= h($row['status']) ?></td>
        <td><?= $row['required'] ? '<span style="color:red;">あり</span>' : '<span style="color:gray;">なし</span>' ?></td>
        <?php if ($role==='admin'): ?>
          <td>
            <form method="post" style="display:inline;">
              <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
              <input type="hidden" name="action" value="update_in">
              <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
              <label>
                状況:
                <select name="status">
                  <option value="未"   <?= $row['status']==='未'?'selected':'' ?>>未</option>
                  <option value="済"   <?= $row['status']==='済'?'selected':'' ?>>済</option>
                  <option value="一部" <?= $row['status']==='一部'?'selected':'' ?>>一部</option>
                </select>
              </label>
              <label>
                義務:
                <input type="checkbox" name="required" value="1" <?= $row['required'] ? 'checked' : '' ?>>
              </label>
              <button type="submit">更新</button>
            </form>
          </td>
        <?php endif; ?>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>


  <h3>立替（部からの出金）</h3>

  <?php if ($role==='member'): ?>
  <!-- member用：立替申請フォーム -->
  <section style="margin:16px 0;padding:12px;border:1px solid #ddd;">
    <h3>立替申請</h3>
    <form method="post" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:8px;">
      <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
      <input type="hidden" name="action" value="add_out">
      <label>用途 <input type="text" name="item" required></label>
      <label>金額 <input type="number" name="amount" required></label>
      <label>日付 <input type="date" name="paid_date" required></label>
      <label>領収書 <input type="file" name="receipt"></label>
      <button type="submit">申請</button>
    </form>
  </section>
  <?php endif; ?>

  <table style="border-collapse:collapse;width:100%;">
    <tbody>
<?php foreach ($out_list as $row): ?>
  <tr>
    <td><?= (int)$row['id'] ?></td>
    <td><?= h($row['payer_name']) ?></td>
    <td><?= h($row['item']) ?></td>
    <td><?= (int)$row['amount'] ?>円</td>
    <td><?= h($row['paid_date']) ?></td>
    <td>
      <?php if ($row['receipt_path']): ?>
        <a href="uploads/<?=h($row['receipt_path'])?>" target="_blank">表示</a>
      <?php else: ?>
        未添付
      <?php endif; ?>
      <!-- 領収書アップロードフォーム -->
      <form method="post" enctype="multipart/form-data" style="display:inline;">
        <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
        <input type="hidden" name="action" value="upload_receipt">
        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
        <input type="file" name="receipt" accept="image/*" required>
        <button type="submit">アップロード</button>
      </form>
    </td>
    <td><?= $row['reimbursed'] ? '済' : '未' ?></td>
    <?php if ($role==='admin'): ?>
      <td>
        <!-- 管理者用の操作-->
        <form method="post" style="display:inline;">
        <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
        <input type="hidden" name="action" value="update_out">
        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
        <label>
        <input type="checkbox" name="reimbursed" value="1" <?= $row['reimbursed'] ? 'checked' : '' ?>>
        精算済
  </label>
  <button type="submit">更新</button>
</form>

      </td>
    <?php endif; ?>
  </tr>
<?php endforeach; ?>
</tbody>
  </table>
</main>