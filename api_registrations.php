<?php
require __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['auth'])) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'draw' => (int)($_GET['draw'] ?? 0),
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
    ]);
    exit;
}

// DataTables params
$draw   = (int)($_GET['draw'] ?? 0);
$start  = max(0, (int)($_GET['start'] ?? 0));
$length = min(100, max(10, (int)($_GET['length'] ?? 10))); // clamp 10..100
$search = trim((string)($_GET['search']['value'] ?? ''));

// Ordering
$columns = ['id', 'full_name', 'email', 'company', 'created_at'];
$orderColIdx = (int)($_GET['order'][0]['column'] ?? 0);
$orderCol = $columns[$orderColIdx] ?? 'id';
$orderDir = strtolower($_GET['order'][0]['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

// Total count
$total = (int)$pdo->query('SELECT COUNT(*) FROM registrations')->fetchColumn();

// Filtering
$where = '';
$params = [];
if ($search !== '') {
    $where = 'WHERE full_name LIKE :q OR email LIKE :q OR company LIKE :q';
    $params[':q'] = "%{$search}%";
}

// Filtered count
$sqlCount = 'SELECT COUNT(*) FROM registrations ' . $where;
$stmt = $pdo->prepare($sqlCount);
$stmt->execute($params);
$filtered = (int)$stmt->fetchColumn();

// Page data
$sql = "SELECT id, full_name, email, company, DATE_FORMAT(created_at, '%Y-%m-%d %H:%i') as created_at
        FROM registrations $where
        ORDER BY $orderCol $orderDir
        LIMIT :start, :length";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':start', $start, PDO::PARAM_INT);
$stmt->bindValue(':length', $length, PDO::PARAM_INT);
$stmt->execute();
$data = $stmt->fetchAll();

header('Content-Type: application/json');
echo json_encode([
    'draw' => $draw,
    'recordsTotal' => $total,
    'recordsFiltered' => $filtered,
    'data' => $data,
]);
