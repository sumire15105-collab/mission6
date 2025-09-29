<?php
session_start();
if (empty($_SESSION['logged_in'])) {
    header('Location: login.php');
    exit;
}
$username = $_SESSION['username'] ?? '';
$current  = basename($_SERVER['PHP_SELF']); // 例: "index.php"

function active($file, $current) {
    return $file === $current ? ' class="active"' : '';
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <title>日本舞踊研究会会員サイト</title>
  <style>
    :root { color-scheme: light dark; }
    body { font-family: system-ui, sans-serif; margin:0; background:#f7f7f8; }
    header { background:#f5f5f5; border-bottom:1px solid #ddd;}
    header a { color:#333; text-decoration:none; padding:6px 10px; border-radius:6px;}
    header a:hover { background:rgba(0,0,0,.05);}
    main { max-width:960px; margin:24px auto; padding:0 16px; }
  </style>
</head>
<body>
    <?php include __DIR__ . '/header.php'; ?>
<main>
<p>ようこそ！下のメニューから各ページへ移動できます。</p>
<ul>
  <li><a href="board.php">掲示板を見る</a></li>
  <li><a href="attendance.php">出欠の確認・登録</a></li>
  <li><a href="payment.php">支払い状況</a></li>
  <li><a href="schedule.php">スケジュール</a></li>
</ul>
</body>
</html>
