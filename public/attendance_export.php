<?php
session_start();
if (($_SESSION['role'] ?? '') !== 'admin') die('権限がありません');

$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';
if (!$from || !$to) die('開始日と終了日を指定してください');

$pdo = new PDO('mysql:host=localhost;dbname=データベース名;charset=utf8mb4','ユーザー名','パス',[
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

// 稽古日
$dates = $pdo->prepare("SELECT id,practice_date FROM practices WHERE practice_date BETWEEN ? AND ? ORDER BY practice_date ASC");
$dates->execute([$from,$to]);
$dates = $dates->fetchAll();
$practice_ids = array_column($dates,'id');

// ユーザー
$users = $pdo->query("SELECT id,username FROM users ORDER BY username")->fetchAll();

// 出欠データ
$att_map=[];
if ($practice_ids) {
  $in = implode(',', array_fill(0,count($practice_ids),'?'));
  $stmt=$pdo->prepare("SELECT a.practice_id,a.user_id,a.status,a.arrival_time,a.reason
                       FROM attendance a
                       WHERE a.practice_id IN ($in)");
  $stmt->execute($practice_ids);
  foreach($stmt as $a){
    $label='';
    switch($a['status']){
      case 'present':
        $label = '○';
        break;
      case 'absent':
        $label = '×';
        break;
      case 'late':
        $label = '△';
        if ($a['arrival_time']) $label .= '(' . $a['arrival_time'] . ')';
        break;
      case 'undecided':
        $label = '？';
        if ($a['reason']) $label .= '(' . $a['reason'] . ')';
        break;
    }
    $att_map[$a['user_id']][$a['practice_id']]=$label;
  }
}

header('Content-Type: text/csv; charset=UTF-8');
header("Content-Disposition: attachment; filename=attendance_matrix_{$from}_to_{$to}.csv");
$out=fopen('php://output','w');
fwrite($out,"\xEF\xBB\xBF");

// ヘッダ行
$head=['username'];
foreach($dates as $d){ $head[]=$d['practice_date']; }
fputcsv($out,$head);

// データ行
foreach($users as $u){
  $row=[$u['username']];
  foreach($dates as $d){
    $row[]=$att_map[$u['id']][$d['id']] ?? '';
  }
  fputcsv($out,$row);
}
fclose($out);
exit;
