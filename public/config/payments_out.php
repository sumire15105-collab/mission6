<?php
// DB 接続設定
$dsn = 'mysql:dbname=データベース名;host=localhost';
$user = 'ユーザー名';
$password = 'パス';
$pdo = new PDO($dsn, $user, $password, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_WARNING));
// 4-1 で書いた 「// DB 接続設定」 のコードの下に続けて記載する。
//部からの出金（立替精算）を管理するテーブル
$sql = "DROP TABLE IF EXISTS payments_out";
$stmt = $pdo->query($sql);
echo "テーブルを削除しました";
$sql = "CREATE TABLE payments_out" 
    ."("
    ."id INT AUTO_INCREMENT PRIMARY KEY,"
    ."user_id INT NOT NULL,"            // 誰が(立て替えた人)
    ."item VARCHAR(255) NOT NULL,"        // 用途
    ."amount INT NOT NULL,"               // 金額
    ."paid_date DATE DEFAULT NULL,"       // 立替日（まだならNULL）
    ."reimbursed BOOLEAN DEFAULT 0,"      // 清算状況
    ."receipt_path VARCHAR(255) DEFAULT NULL,"  //領収書画像の保存先
    ."created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,"
    ."updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"
    .")";
$stmt = $pdo->query($sql);
echo "テーブルを作成しました";
?>