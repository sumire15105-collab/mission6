<?php
// login.php — Mission6: ログイン & 会員登録ページ
// ------------------------------------------------------------
// 仕様
//  - 新規登録フォームで users テーブルにINSERT（roleも保存）
// - ログインフォームで users テーブルから認証
// - 管理者を選んだ場合は追加の質問に正解しなければ登録できない
//  - 成功時は index.php へ遷移
// ------------------------------------------------------------

session_start();

// DB接続設定
$dsn = 'mysql:dbname=データベース名;host=localhost';
$user = 'ユーザー名';
$password = 'パス';
$pdo = new PDO($dsn, $user, $password, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_WARNING));
try {
    $pdo = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
} catch (PDOException $e) {
    exit('DB接続エラー: ' . $e->getMessage());
}

$errors = [];
$mode   = $_POST['mode'] ?? 'login'; // login or register

// ログイン処理
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $mode === 'login') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $errors[] = 'ユーザー名とパスワードを入力してください。';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['logged_in'] = true;
            $_SESSION['user_id']   = $user['id']; 
            $_SESSION['username']  = $username;
            $_SESSION['role']      = $user['role'];
            header('Location: index.php');
            exit;
        } else {
            $errors[] = 'ユーザー名またはパスワードが違います。';
        }
    }
}

// 新規登録処理
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $mode === 'register') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? 'member';
    $user_id = $pdo->lastInsertId();

    if ($username === '' || $password === '') {
        $errors[] = 'ユーザー名とパスワードを入力してください。';
    }

    // 管理者を選んだ場合は質問の答えチェック
    if ($role === 'admin') {
        $admin_answer = trim($_POST['admin_answer'] ?? '');
        if ($admin_answer !== '3189') { // 正解は3189（例）
            $errors[] = '管理者用質問の答えが正しくありません。';
        }
    }

    if (!$errors) {
        // 重複チェック
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
        $stmt->execute([$username]);
        if ($stmt->fetchColumn() > 0) {
            $errors[] = 'そのユーザー名は既に使われています。';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (username, password, role) VALUES (?, ?, ?)');
            $stmt->execute([$username, $hash, $role]);
            $_SESSION['logged_in'] = true;
            $_SESSION['user_id']   = $user_id;
            $_SESSION['username']  = $username;
            $_SESSION['role']      = $role;
            header('Location: login.php');
            exit;
        }
    }
}

function h($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <title>日本舞踊研究会会員サイト</title>
  <style>
    body { font-family: sans-serif; padding:20px; }
    .tab-btn { margin-right:10px; }
    form { margin-top:20px; }
    .error { color:red; }
    #admin-question { display:none; margin-top:10px; }
  </style>
  <script>
    function switchTab(mode) {
      document.getElementById('mode').value = mode;
      document.getElementById('form-title').innerText = (mode === 'login') ? 'ログイン' : '新規登録';
      document.getElementById('submit-btn').innerText = (mode === 'login') ? 'ログイン' : '登録';
      document.getElementById('role-field').style.display = (mode === 'register') ? 'block' : 'none';
    }

    function toggleAdminQuestion(value) {
      document.getElementById('admin-question').style.display = (value === 'admin') ? 'block' : 'none';
    }
  </script>
</head>
<body>
    <h1>日本舞踊研究会会員サイト</h1>
  <h2 id="form-title">ログイン</h2>

  <button class="tab-btn" onclick="switchTab('login')">ログイン</button>
  <button class="tab-btn" onclick="switchTab('register')">新規登録</button>

  <?php if ($errors): ?>
    <div class="error">
      <ul>
        <?php foreach ($errors as $e): ?>
          <li><?php echo h($e); ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" action="">
    <input type="hidden" id="mode" name="mode" value="<?php echo h($mode); ?>">
    <div>
      <label for="username">ユーザー名:</label>
      <input id="username" name="username" type="text" required>
    </div>
    <div>
      <label for="password">パスワード:</label>
      <input id="password" name="password" type="password" required>
    </div>

    <div id="role-field" style="display:<?php echo ($mode==='register')?'block':'none'; ?>;">
      <label>権限:</label>
      <label><input type="radio" name="role" value="member" checked onclick="toggleAdminQuestion(this.value)"> 一般ユーザー</label>
      <label><input type="radio" name="role" value="admin" onclick="toggleAdminQuestion(this.value)"> 管理者</label>
      <div id="admin-question">
        <label for="admin_answer">管理者用質問:***は？</label>
        <input id="admin_answer" name="admin_answer" type="text">
      </div>
    </div>

    <div>
      <button id="submit-btn" type="submit">ログイン</button>
    </div>
  </form>
</body>
</html>

