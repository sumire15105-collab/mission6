<?php
// DB 接続設定
$dsn = 'mysql:dbname=データベース名;host=localhost';
$user = 'ユーザー名';
$password = 'パス';
$pdo = new PDO($dsn, $user, $password, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_WARNING));
// 4-1 で書いた 「// DB 接続設定」 のコードの下に続けて記載する。
$sql = "DROP TABLE IF EXISTS attendance;"
    ."CREATE TABLE attendance"
  ."("
  ."id INT AUTO_INCREMENT PRIMARY KEY,"
  ."practice_id INT NOT NULL,"         
  ."user_id INT NOT NULL,"
  ."status ENUM('present','absent','late','undecided') NOT NULL,"       
  ."arrival_time VARCHAR(50) NULL,"
  ."reason VARCHAR(255) NULL,"
  ."note VARCHAR(255) NULL,"
  ."fee_due TINYINT(1) NOT NULL DEFAULT 0,"
  ."updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,"
  ."UNIQUE KEY uniq_att (practice_id, user_id),"
  ."FOREIGN KEY (practice_id) REFERENCES practices(id) ON DELETE CASCADE,"
  ."FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE"
  .")"
  ."ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";


$stmt = $pdo->query($sql);
echo "テーブルを作成しました";
?>