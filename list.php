<?php
require __DIR__ . '/csrf.php';
require __DIR__ . '/helpers.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Hardcoded credentials
const ADMIN_EMAIL = 'example@example.com';
const ADMIN_PASS  = '123456';

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: list.php');
    exit;
}

// Login post
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    if (!csrf_verify($_POST['_token'] ?? null)) {
        $error = 'Invalid session token';
    } else {
        $email = trim((string)($_POST['email'] ?? ''));
        $pass  = (string)($_POST['password'] ?? '');
        if ($email === ADMIN_EMAIL && $pass === ADMIN_PASS) {
            $_SESSION['auth'] = true;
            header('Location: list.php');
            exit;
        } else {
            $error = 'Incorrect email or password';
        }
    }
}

$authed = !empty($_SESSION['auth']);
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registrations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
    <style>
        body {
            background: #f6f7f9
        }

        .container {
            margin-top: 5vh
        }
    </style>
</head>

<body>
    <div class="container">
        <?php if (!$authed): ?>
            <div class="row justify-content-center">
                <div class="col-md-5">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h5 class="mb-3">Admin Login</h5>
                            <?php if (!empty($error)): ?><div class="alert alert-danger"><?= escape($error) ?></div><?php endif; ?>
                            <form method="post">
                                <input type="hidden" name="_token" value="<?= csrf_token(); ?>">
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control" required placeholder="example@example.com">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Password</label>
                                    <input type="password" name="password" class="form-control" required placeholder="123456">
                                </div>
                                <button class="btn btn-primary w-100" name="login" value="1">Login</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="m-0">Registrations</h4>
                <div>
                    <a class="btn btn-outline-secondary btn-sm" href="export_xlsx.php">Export XLSX</a>
                    <a class="btn btn-outline-secondary btn-sm" href="export_pdf.php" target="_blank">Export PDF</a>
                    <a class="btn btn-link btn-sm" href="?logout=1">Logout</a>
                </div>
            </div>
            <div class="card shadow-sm">
                <div class="card-body">
                    <table id="tblRegs" class="table table-striped table-bordered" style="width:100%">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Full name</th>
                                <th>Email</th>
                                <th>Company</th>
                                <th>Created at</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>

            <script>
                $(function() {
                    $('#tblRegs').DataTable({
                        processing: true,
                        serverSide: true,
                        ajax: {
                            url: 'api_registrations.php',
                            type: 'GET'
                        },
                        order: [
                            [0, 'desc']
                        ],
                        columns: [{
                                data: 'id'
                            },
                            {
                                data: 'full_name'
                            },
                            {
                                data: 'email'
                            },
                            {
                                data: 'company'
                            },
                            {
                                data: 'created_at'
                            }
                        ]
                    });
                });
            </script>
        <?php endif; ?>
    </div>
</body>
</html>