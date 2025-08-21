<?php
require __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['auth'])) {
    http_response_code(401);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Unauthorized';
    exit;
}

// Optional search (?q=...)
$q = trim((string)($_GET['q'] ?? ''));
$where = '';
$params = [];
if ($q !== '') {
    $where = 'WHERE full_name LIKE :q OR email LIKE :q OR company LIKE :q';
    $params[':q'] = "%{$q}%";
}

$stmt = $pdo->prepare("SELECT id, full_name, email, company, created_at FROM registrations $where ORDER BY id DESC");
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Try PhpSpreadsheet; fall back to CSV if not installed
$autoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoload)) {
    require $autoload;
    $spreadsheet = new PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray(['ID','Full name','Email','Company','Created at'], null, 'A1');
    $r = 2;
    foreach ($rows as $row) {
        $sheet->fromArray([$row['id'],$row['full_name'],$row['email'],$row['company'],$row['created_at']], null, 'A'.$r++);
    }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="registrations.xlsx"');
    $writer = new PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

// Fallback CSV
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="registrations.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['ID','Full name','Email','Company','Created at']);
foreach ($rows as $row) {
    fputcsv($out, [$row['id'],$row['full_name'],$row['email'],$row['company'],$row['created_at']]);
}
fclose($out);
