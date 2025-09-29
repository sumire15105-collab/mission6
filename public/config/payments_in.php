<?php
// DB 接続設定
$dsn = 'mysql:dbname=データベース名;host=localhost';
$user = 'ユーザー名';
$password = 'パス';
$pdo = new PDO($dsn, $user, $password, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_WARNING));

// 部員からの入金を管理するテーブル
$sql = "DROP TABLE IF EXISTS payments_in";
$pdo->query($sql);
echo "テーブルを削除しました<br>";

$sql = "CREATE TABLE payments_in" 
    ."("
    ."id INT AUTO_INCREMENT PRIMARY KEY,"
    ."user_id INT NOT NULL,"            // 誰が
    ."practice_id INT NULL,"
    ."type ENUM('月会費','お稽古代','合宿費','つぼみ会費') NOT NULL,"  // 支払い種別
    ."note VARCHAR(255) DEFAULT NULL,"
    ."amount INT NOT NULL,"               // 金額
    ."paid_date DATE DEFAULT NULL,"       // 支払日
    ."status ENUM('未','済','一部') DEFAULT '未',"   // 支払い状況
    ."required BOOLEAN DEFAULT 1,"        // 支払い義務
    ."created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,"
    ."updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,"
    ."CONSTRAINT fk_paymentsin_practice FOREIGN KEY (practice_id) REFERENCES practices(id) ON DELETE SET NULL"
    .")";

$pdo->query($sql);
echo "payments_inテーブルを作成しました";
?>
