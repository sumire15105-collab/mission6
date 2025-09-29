<?php
// --- 共通ヘッダー (header.php) ---

// セッション開始（既に開始されている場合は無視）
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ログインしてなければ login.php にリダイレクト
if (empty($_SESSION['logged_in'])) {
    header('Location: login.php');
    exit;
}

// ユーザー名を取得（未定義なら空文字）
$username = $_SESSION['username'] ?? '';
?>
<header>
  <div class="bar">
    <a class="brand" href="index.php">日本舞踊研究会会員サイト</a>
    <a href="board.php">掲示板</a>
    <a href="attendance.php">出欠</a>
    <a href="payment.php">支払い</a>
    <a href="schedule.php">予定</a>
    <span class="user">
      <?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?> さん ｜ 
      <a href="login.php">ログアウト</a>
    </span>
  </div>
</header>

<style>
header {
  background:#f5f5f5;
  border-bottom:1px solid #ddd;
}
.bar {
  max-width:960px;
  margin:0 auto;
  padding:12px 16px;
  display:flex;
  align-items:center;
  gap:16px;
  justify-content:space-between; /* 左右を分ける */
}
.brand {
  font-weight:700;
  font-size:18px;
  text-decoration:none;
  color:#333;
}
.user {
  font-size:14px;
  display:inline-block; /* 改行せず横に並べる */
}
</style>
