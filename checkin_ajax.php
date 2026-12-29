<?php
// 只在需要时启动会话
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 设置时区
date_default_timezone_set('Asia/Shanghai');

include_once 'auth.php';
include_once 'attendance.php';

$auth = new Auth();
if(!$auth->isLoggedIn() || $_SESSION['role'] != 'student') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => '未登录或权限不足']);
    exit;
}

// 只处理POST请求
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => '无效的请求方法']);
    exit;
}

// 获取POST数据
$session_id = $_POST['session_id'] ?? null;
$student_lat = $_POST['latitude'] ?? null;
$student_lng = $_POST['longitude'] ?? null;
// 获取并规范化精度（单位：米）
$accuracy = isset($_POST['accuracy']) ? floatval($_POST['accuracy']) : null;

// 验证必要参数
if (!$session_id || !$student_lat || !$student_lng) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => '缺少必要参数']);
    exit;
}

// 后端强制要求定位精度信息，并限制最大接受精度（米）
$MAX_ACCEPTABLE_ACCURACY = 50; // 最大允许精度为50米
if ($accuracy === null || !is_numeric($accuracy)) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => '缺少定位精度信息']);
    exit;
}

if ($accuracy > $MAX_ACCEPTABLE_ACCURACY) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => '定位精度不足（' . round($accuracy) . ' 米），请使用高精度定位并靠近目标后重试']);
    exit;
}

$position_source = isset($_POST['position_source']) ? trim($_POST['position_source']) : null;
$beacon_id = isset($_POST['beacon_id']) ? trim($_POST['beacon_id']) : null;
$beacon_rssi = isset($_POST['beacon_rssi']) ? (is_numeric($_POST['beacon_rssi']) ? intval($_POST['beacon_rssi']) : null) : null;

$attendance = new Attendance();
$result = $attendance->checkIn($session_id, $_SESSION['user_id'], $student_lat, $student_lng, $accuracy, $position_source, $beacon_id, $beacon_rssi);

// 返回JSON响应
header('Content-Type: application/json');
echo json_encode($result);
?>