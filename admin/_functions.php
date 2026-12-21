<?php
declare(strict_types=1);

function admin_require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('405 - Method Not Allowed');
    }
    if (!verify_csrf_token($_POST['_csrf'] ?? null)) {
        http_response_code(419);
        exit('Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.');
    }
}

function admin_slugify(string $value): string
{
    $value = trim($value);
    if (class_exists('Normalizer')) {
        $normalized = Normalizer::normalize($value, Normalizer::FORM_C);
        if (is_string($normalized)) {
            $value = $normalized;
        }
    }

    $map = [
        'a' => '/[àáạảãâầấậẩẫăằắặẳẵÀÁẠẢÃÂẦẤẬẨẪĂẰẮẶẲẴ]/u',
        'e' => '/[èéẹẻẽêềếệểễÈÉẸẺẼÊỀẾỆỂỄ]/u',
        'i' => '/[ìíịỉĩÌÍỊỈĨ]/u',
        'o' => '/[òóọỏõôồốộổỗơờớợởỡÒÓỌỎÕÔỒỐỘỔỖƠỜỚỢỞỠ]/u',
        'u' => '/[ùúụủũưừứựửữÙÚỤỦŨƯỪỨỰỬỮ]/u',
        'y' => '/[ỳýỵỷỹỲÝỴỶỸ]/u',
        'd' => '/[đĐ]/u',
    ];
    foreach ($map as $replacement => $pattern) {
        $value = (string) preg_replace($pattern, $replacement, $value);
    }

    $value = strtolower($value);
    $value = (string) preg_replace('/[^a-z0-9]+/', '-', $value);
    $value = trim($value, '-');

    return $value !== '' ? $value : 'item';
}

function admin_unique_slug(PDO $pdo, string $table, string $name, ?int $excludeId = null): string
{
    if (!in_array($table, ['foods', 'categories'], true)) {
        throw new InvalidArgumentException('Bảng tạo slug không hợp lệ.');
    }
    $base = admin_slugify($name);
    $slug = $base;
    $suffix = 2;
    while (true) {
        $sql = "SELECT id FROM {$table} WHERE slug = :slug";
        $params = ['slug' => $slug];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $excludeId;
        }
        $sql .= ' LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $base . '-' . $suffix++;
    }
}

/**
 * Validate uploaded image and return a relative uploads/foods path.
 * Returns null when no file is uploaded. Throws RuntimeException on invalid upload.
 */
function admin_store_food_image(array $file): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Không thể tải ảnh lên. Vui lòng thử lại.');
    }
    if (($file['size'] ?? 0) > 4 * 1024 * 1024) {
        throw new RuntimeException('Ảnh phải có dung lượng không quá 4 MB.');
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        throw new RuntimeException('Tệp tải lên không hợp lệ.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];
    if (!isset($extensions[$mime]) || @getimagesize($tmp) === false) {
        throw new RuntimeException('Chỉ chấp nhận ảnh JPG, PNG, WEBP hoặc GIF hợp lệ.');
    }
    $targetDirectory = dirname(__DIR__) . '/uploads/foods';
    if (!is_dir($targetDirectory) && !mkdir($targetDirectory, 0755, true) && !is_dir($targetDirectory)) {
        throw new RuntimeException('Không thể tạo thư mục lưu ảnh.');
    }
    $filename = 'food-' . bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($tmp, $targetDirectory . '/' . $filename)) {
        throw new RuntimeException('Không thể lưu ảnh. Hãy kiểm tra quyền ghi thư mục uploads.');
    }
    return 'uploads/foods/' . $filename;
}

function admin_validate_image_reference(string $value): ?string
{
    $value = trim($value);
    if ($value === '') {
        return null;
    }
    if (filter_var($value, FILTER_VALIDATE_URL)) {
        $parts = parse_url($value);
        if (strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || strtolower((string) ($parts['host'] ?? '')) !== 'images.pexels.com') {
            throw new RuntimeException('URL ảnh chỉ được dùng HTTPS từ images.pexels.com.');
        }
        return $value;
    }
    $path = ltrim($value, '/');
    if (str_contains($path, '..') || !preg_match('#^(assets/images|uploads)/[a-zA-Z0-9._/-]+$#', $path)) {
        throw new RuntimeException('Đường dẫn ảnh nội bộ không hợp lệ.');
    }
    return $path;
}


function admin_valid_date(string $value): ?string
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();
    if (!$date || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $date->format('Y-m-d') !== $value) {
        return null;
    }
    return $value;
}

function admin_status_label(string $status): string
{
    $labels = [
        'pending' => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'preparing' => 'Đang chuẩn bị',
        'shipping' => 'Đang giao',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy',
        'active' => 'Đang hoạt động',
        'locked' => 'Đã khóa',
        'available' => 'Đang bán',
        'hidden' => 'Đang ẩn',
        'visible' => 'Đang hiển thị',
    ];
    return $labels[$status] ?? $status;
}

function admin_status_class(string $status): string
{
    $classes = [
        'pending' => 'warning',
        'confirmed' => 'info',
        'preparing' => 'primary',
        'shipping' => 'violet',
        'completed' => 'success',
        'cancelled' => 'danger',
        'active' => 'success',
        'locked' => 'danger',
        'available' => 'success',
        'hidden' => 'muted',
        'visible' => 'success',
    ];
    return $classes[$status] ?? 'muted';
}

function admin_pagination(int $page, int $totalPages, string $baseUrl): void
{
    if ($totalPages <= 1) {
        return;
    }
    $from = max(1, $page - 2);
    $to = min($totalPages, $page + 2);
    echo '<nav class="admin-pagination" aria-label="Phân trang">';
    if ($page > 1) {
        echo '<a href="' . e($baseUrl . '&page=' . ($page - 1)) . '" aria-label="Trang trước"><i class="bi bi-chevron-left"></i></a>';
    }
    for ($number = $from; $number <= $to; $number++) {
        $active = $number === $page ? ' is-active' : '';
        echo '<a class="' . $active . '" href="' . e($baseUrl . '&page=' . $number) . '">' . $number . '</a>';
    }
    if ($page < $totalPages) {
        echo '<a href="' . e($baseUrl . '&page=' . ($page + 1)) . '" aria-label="Trang sau"><i class="bi bi-chevron-right"></i></a>';
    }
    echo '</nav>';
}
