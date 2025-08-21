<?php
require __DIR__ . '/csrf.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/db.php';
require __DIR__ . '/mail.php';


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    json_response('error', 'Method not allowed');
}


// CSRF check
$token = $_POST['_token'] ?? null;
if (!csrf_verify($token)) {
    http_response_code(419);
    json_response('error', 'Invalid CSRF token');
}


// Input filtering
$fullName = filter_text($_POST['full_name'] ?? '');
$email = filter_text($_POST['email'] ?? '');
$company = filter_text($_POST['company'] ?? '');


$errors = [];
if ($fullName === '') {
    $errors['full_name'] = 'Full name is required';
}
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Valid email is required';
}


if ($errors) {
    json_response('error', 'Please fix the highlighted fields', $errors);
}


// Email uniqueness check
$stmt = $pdo->prepare('SELECT id FROM registrations WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    $errors['email'] = 'Email already exists';
    json_response('error', 'Email must be unique', $errors);
}


// Insert
$stmt = $pdo->prepare('INSERT INTO registrations (full_name, email, company) VALUES (?, ?, ?)');
$stmt->execute([$fullName, $email, $company ?: null]);


// Send admin notification (non-blocking from UX pov)
$emailSent = send_admin_mail([
    'full_name' => $fullName,
    'email' => $email,
    'company' => $company,
]);


json_response('ok', $emailSent ? 'Registered successfully (email sent)' : 'Registered successfully');