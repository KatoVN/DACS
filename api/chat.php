<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/ai_service.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');

function foodieai_chat_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    foodieai_chat_json(['ok' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
}

$maxRequestBytes = 32768;
$contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($contentLength > $maxRequestBytes) {
    foodieai_chat_json(['ok' => false, 'message' => 'Yêu cầu vượt quá dung lượng cho phép.'], 413);
}

$rawBody = file_get_contents('php://input', false, null, 0, $maxRequestBytes + 1);
if (!is_string($rawBody) || strlen($rawBody) > $maxRequestBytes) {
    foodieai_chat_json(['ok' => false, 'message' => 'Yêu cầu vượt quá dung lượng cho phép.'], 413);
}
$input = json_decode($rawBody, true);
if (!is_array($input)) {
    foodieai_chat_json(['ok' => false, 'message' => 'Dữ liệu gửi lên không hợp lệ.'], 400);
}

$csrfHeader = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!verify_csrf_token($csrfHeader)) {
    foodieai_chat_json(['ok' => false, 'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.'], 419);
}

$action = is_string($input['action'] ?? null) ? $input['action'] : '';

try {
    $pdo = db();
    $user = current_user();
    $userId = $user !== null ? (int) $user['id'] : null;

    if ($action === 'init') {
        $sessionId = foodieai_chat_get_session($pdo);
        $messages = foodieai_chat_history($pdo, $sessionId, 30);
        foodieai_chat_json([
            'ok' => true,
            'messages' => array_map(static fn (array $message): array => [
                'sender' => (string) $message['sender'],
                'message' => (string) $message['message'],
                'created_at' => (string) $message['created_at'],
            ], $messages),
            'mode' => foodieai_chat_ai_ready() ? 'ai' : 'basic',
            'message' => foodieai_chat_ai_ready()
                ? 'Trợ lý AI đã sẵn sàng.'
                : 'Chế độ gợi ý cơ bản đang hoạt động; cần cấu hình API key và PHP cURL để bật AI.',
        ]);
    }

    if ($action === 'reset') {
        foodieai_chat_get_session($pdo, true);
        foodieai_chat_json([
            'ok' => true,
            'messages' => [],
            'mode' => foodieai_chat_ai_ready() ? 'ai' : 'basic',
        ]);
    }

    if ($action === 'add_to_cart') {
        $foodId = filter_var($input['food_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$foodId || $foodId < 1) {
            foodieai_chat_json(['ok' => false, 'message' => 'Món ăn không hợp lệ.'], 422);
        }

        $result = cart_add($pdo, (int) $foodId, 1);
        foodieai_chat_json([
            'ok' => (bool) $result['ok'],
            'message' => (string) $result['message'],
            'cart_url' => url('cart.php'),
            'cart_count' => $result['ok'] ? cart_count($pdo) : null,
        ], $result['ok'] ? 200 : 422);
    }

    if ($action !== 'send') {
        foodieai_chat_json(['ok' => false, 'message' => 'Thao tác không hợp lệ.'], 400);
    }

    $message = is_string($input['message'] ?? null) ? trim($input['message']) : '';
    if ($message === '' || text_length($message) > 700) {
        foodieai_chat_json(['ok' => false, 'message' => 'Tin nhắn phải có từ 1 đến 700 ký tự.'], 422);
    }

    // Gioi han 12 tin nhan moi trong 5 phut tren cung phien trinh duyet.
    $now = time();
    $recentRequests = $_SESSION['_foodieai_chat_requests'] ?? [];
    if (!is_array($recentRequests)) {
        $recentRequests = [];
    }
    $recentRequests = array_values(array_filter($recentRequests, static fn ($timestamp): bool => is_int($timestamp) && $timestamp > ($now - 300)));
    if (count($recentRequests) >= 12) {
        $_SESSION['_foodieai_chat_requests'] = $recentRequests;
        foodieai_chat_json(['ok' => false, 'message' => 'Bạn đang gửi tin nhắn hơi nhanh. Vui lòng đợi một chút rồi thử lại.'], 429);
    }
    $recentRequests[] = $now;
    $_SESSION['_foodieai_chat_requests'] = $recentRequests;

    $sessionId = foodieai_chat_get_session($pdo);

    $insertUser = $pdo->prepare('INSERT INTO chat_messages (session_id, sender, message) VALUES (:session_id, :sender, :message)');
    $insertUser->execute([
        'session_id' => $sessionId,
        'sender' => 'user',
        'message' => $message,
    ]);

    $updateTitle = $pdo->prepare("UPDATE chat_sessions SET title = CASE WHEN title = 'Cuộc trò chuyện mới' THEN :title ELSE title END WHERE id = :id");
    $updateTitle->execute([
        'title' => foodieai_chat_substr($message, 0, 160),
        'id' => $sessionId,
    ]);

    $history = foodieai_chat_history($pdo, $sessionId, 14);
    $catalog = foodieai_chat_catalog($pdo);
    $suggestions = foodieai_chat_suggestions($message, $catalog);
    $preferences = foodieai_chat_user_preferences($pdo, $userId);
    $budget = foodieai_chat_extract_budget($message);

    $apiWasConfigured = AI_API_KEY !== '';
    $mode = 'fallback';
    try {
        $reply = foodieai_chat_call_openai($history, $catalog, $suggestions, $preferences);
        $mode = 'ai';
    } catch (Throwable $aiException) {
        error_log('[FoodieAI AI] ' . $aiException->getMessage());
        $reply = foodieai_chat_fallback_reply($message, $suggestions, $budget, $apiWasConfigured);
    }

    $insertAssistant = $pdo->prepare('INSERT INTO chat_messages (session_id, sender, message) VALUES (:session_id, :sender, :message)');
    $insertAssistant->execute([
        'session_id' => $sessionId,
        'sender' => 'assistant',
        'message' => $reply,
    ]);

    foodieai_chat_json([
        'ok' => true,
        'reply' => $reply,
        'mode' => $mode,
        'suggestions' => array_map('foodieai_chat_public_food', $suggestions),
    ]);
} catch (Throwable $exception) {
    error_log('[FoodieAI chatbot endpoint] ' . $exception->getMessage());
    $message = APP_DEBUG
        ? 'Lỗi hệ thống: ' . $exception->getMessage()
        : 'Không thể xử lý tin nhắn lúc này. Vui lòng thử lại sau.';
    foodieai_chat_json(['ok' => false, 'message' => $message], 503);
}
