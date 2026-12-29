<?php
require __DIR__ . '/vendor/autoload.php';

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;

header('Content-Type: application/json');

// 获取参数
$sessionId = $_GET['session_id'] ?? null;
$text = $_GET['text'] ?? null;

// 如果有 session_id，则生成考勤 URL
if ($sessionId) {
    // 设置考勤打卡 URL 格式
    $text = "https://stirlessly-feetless-rasheeda.ngrok-free.dev/attendance_system/checkin_qr.php?session_id="
    . urlencode($sessionId);
}

// 如果没有 text，直接报错
if (!$text) {
    echo json_encode([
        'success' => false,
        'message' => 'Missing session_id or text'
    ]);
    exit;
}

try {
    // 生成二维码
    $qr = new QrCode(
        data: $text,
        encoding: new Encoding('UTF-8'),
        errorCorrectionLevel: ErrorCorrectionLevel::Medium,
        size: 300,
        margin: 20
    );

    $writer = new PngWriter();
    $result = $writer->write($qr);

    // 返回 Base64 JSON
    echo json_encode([
        'success' => true,
        'base64' => base64_encode($result->getString())
    ]);
} catch (\Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => '二维码生成失败: ' . $e->getMessage()
    ]);
}
exit;
