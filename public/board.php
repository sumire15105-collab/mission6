<?php
session_start();
if (empty($_SESSION['logged_in'])) {
    header('Location: login.php');
    exit;
}
$username = $_SESSION['username'] ?? '';
$role     = $_SESSION['role'] ?? 'member'; // 'admin' or 'member'

// ===== DB接続 =====
$dsn = 'mysql:dbname=データベース名;host=localhost;charset=utf8mb4';
$user = 'ユーザー名';
$password = 'パス';
try {
    $pdo = new PDO($dsn, $user, $password, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_WARNING]);
} catch (Throwable $e) {
    exit('DB接続エラー: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}
// HTMLエスケープ用の関数（未定義エラー防止）
function h($s) {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
// ===== カテゴリ定義 =====
$CATEGORIES = [
    'practice' => '日々のお稽古（デフォルト）',
    'tsubomi'  => 'つぼみ会',
    'camp'     => '合宿',
    'festival' => '文化祭',
    'talk'     => '雑談',
];
// ===== 新規投稿 =====
$errors = [];
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='create') {
    $cat  = $_POST['category'] ?? 'practice';
    $body = trim($_POST['body'] ?? '');

    if (!array_key_exists($cat, $CATEGORIES)) $errors[] = '不正なカテゴリです。';
    if ($body==='') $errors[] = '本文を入力してください。';

    if (!$errors) {
        $stmt = $pdo->prepare("INSERT INTO posts (username, user_id, category, body)
                               VALUES (:u, :uid, :c, :b)");
        $stmt->execute([
            ':u'   => $username,
            ':uid' => $_SESSION['user_id'] ?? null,
            ':c'   => $cat,
            ':b'   => $body,
        ]);
        header('Location: board.php?cat='.urlencode($cat).'&posted=1');
        exit;
    }
}


// ===== 削除 =====
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='delete') {
    $id = (int)($_POST['id'] ?? 0);
        if ($id>0) {
            $get = $pdo->prepare("SELECT id, username FROM posts WHERE id=:id AND deleted=0");
            $get->execute([':id'=>$id]);
            if ($row = $get->fetch(PDO::FETCH_ASSOC)) {
                $can = ($role==='admin') || ($row['username']===$username);
                if ($can) {
                    $pdo->prepare("UPDATE posts SET deleted=1 WHERE id=:id")->execute([':id'=>$id]);
                    header('Location: board.php?deleted=1');
                    exit;
                } else {
                    $errors[] = '削除権限がありません。';
                }
            } else {
                $errors[] = '投稿が見つかりません。';
            }
        }
    }

// ===== 表示カテゴリ =====
$currentCat = $_GET['cat'] ?? 'practice';
if (!array_key_exists($currentCat, $CATEGORIES)) $currentCat = 'practice';

// ===== 一覧取得 =====
$list = $pdo->prepare("
  SELECT id, username, category, body, created_at
  FROM posts
  WHERE deleted=0 AND category=:c
  ORDER BY created_at DESC, id DESC
  LIMIT 100
");
$list->execute([':c'=>$currentCat]);
$posts = $list->fetchAll(PDO::FETCH_ASSOC);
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
    main { max-width:980px; margin:16px auto; padding:0 12px 24px; }
    .pillbar { display:flex; gap:8px; flex-wrap:wrap; margin:12px 0 20px; }
    .pillbar a { text-decoration:none; padding:6px 10px; border-radius:999px; background:#e5e7eb; color:#111827; }
    .pillbar a.active { background:#111827; color:#fff; }
    .card { background:#fff; border:1px solid #e5e7eb; border-radius:12px; padding:14px; margin:12px 0; }
    .meta { color:#6b7280; font-size:13px; margin-bottom:8px; }
    .body { white-space:pre-wrap; word-wrap:break-word; }
    .row { display:flex; gap:8px; align-items:center; }
    .right { margin-left:auto; }
    .btn { border:1px solid #d1d5db; background:#f9fafb; padding:6px 12px; border-radius:8px; cursor:pointer; }
    .btn.danger { border-color:#fecaca; background:#fee2e2; }
    .errors { background:#fef2f2; color:#991b1b; border:1px solid #fecaca; padding:10px; border-radius:8px; margin:10px 0; }
    .notice { background:#ecfeff; color:#164e63; border:1px solid #a5f3fc; padding:10px; border-radius:8px; margin:10px 0; }
    form.post { background:#ffffff; border:1px solid #e5e7eb; border-radius:12px; padding:14px; }
    select, textarea { width:100%; padding:8px 10px; border:1px solid #d1d5db; border-radius:8px; font:inherit; background:#fff; }
    textarea { min-height:120px; }
    .grid { display:grid; grid-template-columns:1fr; gap:10px; }
  </style>
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main>
  <?php if ($errors): ?>
    <div class="errors">
      <?php foreach ($errors as $e) echo '<div>'.h($e).'</div>'; ?>
    </div>
  <?php endif; ?>
  <?php if (isset($_GET['posted'])): ?>
    <div class="notice">投稿しました。</div>
  <?php endif; ?>
  <?php if (isset($_GET['deleted'])): ?>
    <div class="notice">削除しました。</div>
  <?php endif; ?>

  <div class="pillbar">
    <?php foreach ($CATEGORIES as $key=>$label): ?>
      <a class="<?php echo $key===$currentCat?'active':''; ?>" href="?cat=<?php echo urlencode($key); ?>">
        <?php echo h($label); ?>
      </a>
    <?php endforeach; ?>
  </div>

  <section class="card">
    <h2 style="margin:0 0 10px">新規投稿</h2>
    <form method="post" class="post">
      <input type="hidden" name="action" value="create">
            <div class="grid">
        <label>カテゴリ
          <select name="category">
            <?php foreach ($CATEGORIES as $key=>$label): ?>
              <option value="<?php echo h($key); ?>" <?php echo $key===$currentCat?'selected':''; ?>>
                <?php echo h($label); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>本文
          <textarea name="body" placeholder="本文を入力" required></textarea>
        </label>
        <div class="row">
          <button class="btn" type="submit">投稿する</button>
        </div>
      </div>
    </form>
  </section>

  <section>
    <?php if (!$posts): ?>
      <p class="meta">まだ投稿がありません。</p>
    <?php else: ?>
      <?php foreach ($posts as $p): ?>
        <article class="card">
          <div class="row meta">
            <div><?php echo h($CATEGORIES[$p['category']] ?? $p['category']); ?></div>
            <div class="right"><?php echo h($p['created_at']); ?></div>
          </div>
          <div class="meta">投稿者：<?php echo h($p['username']); ?></div>
          <div class="body"><?php echo nl2br(h($p['body'])); ?></div>
          <div class="row" style="margin-top:8px">
            <div class="right">
              <?php if ($role==='admin' || $p['username']===$username): ?>
                <form method="post" onsubmit="return confirm('この投稿を削除しますか？');" style="display:inline">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>">
                  <button class="btn danger" type="submit">削除</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
</main>
</body>
</html>