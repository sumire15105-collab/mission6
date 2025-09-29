<?php
// DB 接続設定
$dsn = 'mysql:dbname=データベース名;host=localhost';
$user = 'ユーザー名';
$password = 'パス';
$pdo = new PDO($dsn, $user, $password, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_WARNING));
// 4-1 で書いた 「// DB 接続設定」 のコードの下に続けて記載する。
$sql = "DROP TABLE IF EXISTS posts;"
        ."CREATE TABLE posts"
        ." ("
        ."id INT AUTO_INCREMENT PRIMARY KEY,"
        ."username VARCHAR(50) NOT NULL,"
        ."user_id VARCHAR(100) DEFAULT NULL,"
        ."category VARCHAR(50) NOT NULL,"
        ."body  TEXT NOT NULL,"
        ."created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,"
        ."deleted   TINYINT(1) NOT NULL DEFAULT 0"
        .");";
 
$stmt = $pdo->query($sql);
echo "テーブルを作成しました";
?>