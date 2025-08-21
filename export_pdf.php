<?php
require __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['auth'])) {
    http_response_code(401);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Unauthorized';
    exit;
}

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

$autoload = __DIR__ . '/vendor/autoload.php';
if (!file_exists($autoload)) {
    header('Content-Type: text/plain; charset=utf-8');
    echo "Dompdf not installed. Run: composer require dompdf/dompdf";
    exit;
}

require $autoload;

use Dompdf\Dompdf;
use Dompdf\Options;

$html = '<style>table{width:100%;border-collapse:collapse;font-family:sans-serif;font-size:12px}th,td{border:1px solid #ccc;padding:6px}th{background:#f2f2f2;text-align:left}</style>';
$html .= '<h3>Registrations</h3><table><thead><tr><th>ID</th><th>Full name</th><th>Email</th><th>Company</th><th>Created at</th></tr></thead><tbody>';
foreach ($rows as $r) {
    $html .= '<tr>'
        . '<td>' . htmlspecialchars($r['id']) . '</td>'
        . '<td>' . htmlspecialchars($r['full_name']) . '</td>'
        . '<td>' . htmlspecialchars($r['email']) . '</td>'
        . '<td>' . htmlspecialchars((string)$r['company']) . '</td>'
        . '<td>' . htmlspecialchars($r['created_at']) . '</td>'
        . '</tr>';
}
$html .= '</tbody></table>';

$options = new Options();
$options->set('isRemoteEnabled', true);
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream('registrations.pdf', ['Attachment' => false]);