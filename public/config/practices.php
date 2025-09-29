<?php
// DB 接続設定
$dsn = 'mysql:dbname=データベース名;host=localhost';
$user = 'ユーザー名';
$password = 'パス';
$pdo = new PDO($dsn, $user, $password, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_WARNING));
// 4-1 で書いた 「// DB 接続設定」 のコードの下に続けて記載する。
$pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
$pdo->exec("DROP TABLE IF EXISTS practices");
$pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
$sql = "CREATE TABLE practices" 
  ."("
  ."id INT AUTO_INCREMENT PRIMARY KEY,"
  ."event_type ENUM('稽古','合宿','つぼみ会','その他') DEFAULT 'その他',"
  ."practice_date DATE NOT NULL,"         /* 稽古日（金曜想定）*/
  ."start_time TIME NOT NULL DEFAULT '18:00:00',"
  ."deadline_at DATETIME NOT NULL,"       /*その週の水曜 12:00*/
  ."created_at DATETIME DEFAULT CURRENT_TIMESTAMP"
  .")";

$stmt = $pdo->query($sql);
echo "テーブルを作成しました";
?>