<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/config.php';

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    exit;
}

$responseId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$responseId) {
    http_response_code(404);
    exit;
}

$stmt = app_pdo()->prepare(
    'SELECT gr.voice_data, gr.mime_type
     FROM game_responses gr
     JOIN room_players rp ON rp.room_id = gr.room_id AND rp.user_id = ?
     WHERE gr.id = ? AND gr.voice_data IS NOT NULL'
);
$stmt->execute([$_SESSION['user_id'], $responseId]);
$voice = $stmt->fetch();
if (!$voice) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $voice['mime_type']);
header('Content-Length: ' . strlen($voice['voice_data']));
header('Content-Disposition: inline; filename="playtogether-voice"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
echo $voice['voice_data'];
