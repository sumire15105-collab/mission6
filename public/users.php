CREATE TABLE users (
  
);
<?php
// DB 接続設定
$dsn = 'mysql:dbname=データベース名;host=localhost';
$user = 'ユーザー名';
$password = 'パス';
$pdo = new PDO($dsn, $user, $password, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_WARNING));
// 4-1 で書いた 「// DB 接続設定」 のコードの下に続けて記載する。
$sql = "DROP TABLE IF EXISTS users;"
        ."CREATE TABLE users"
        ." ("
        ."id INT AUTO_INCREMENT PRIMARY KEY,"
        ."username VARCHAR(50) ,"
        ."password VARCHAR(255) NOT NULL,"
        ."created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,"
        ."role ENUM('admin', 'member') NOT NULL DEFAULT 'member'"
        .");";
 
$stmt = $pdo->query($sql);
echo $sql;
?>