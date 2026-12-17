<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('405 - Method Not Allowed');
}

if (!verify_csrf_token($_POST['_csrf'] ?? null)) {
    http_response_code(419);
    exit('Phiên biểu mẫu đã hết hạn.');
}

logout_user();
header('Location: ' . url());
exit;
