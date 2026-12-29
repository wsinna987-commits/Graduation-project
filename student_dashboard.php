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
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'student') {
    $auth->redirect('login.php');
}

$attendance = new Attendance();
$active_sessions = $attendance->getActiveSessions($_SESSION['class_id']);
$attendance_stats = $attendance->getAttendanceStats($_SESSION['class_id']);

// 处理打卡请求
if ($_POST && isset($_POST['session_id'])) {
    $session_id = $_POST['session_id'];
    $student_lat = $_POST['latitude'];
    $student_lng = $_POST['longitude'];

    $result = $attendance->checkIn($session_id, $_SESSION['user_id'], $student_lat, $student_lng);
    if ($result['success']) {
        $success_message = $result['message'];
    } else {
        $error_message = $result['message'];
    }

    // 刷新页面数据
    $active_sessions = $attendance->getActiveSessions($_SESSION['class_id']);
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>学生考勤面板</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="css/stu.css">
</head>

<body>
    <div class="header">
        <h1>学生考勤面板</h1>
        <p>欢迎，<?php echo $_SESSION['name']; ?> | 班级ID: <?php echo $_SESSION['class_id']; ?> | <a href="logout.php"
                style="color: white;">退出</a></p>
    </div>

    <div class="container">
        <!-- 位置服务状态信息 -->
        <div class="debug-info">
            <strong>位置服务状态:</strong>
            <span id="location-service-status">正在检测...</span> |
            <span id="current-location-info">等待获取位置...</span>
            <button id="reauthorize-btn" onclick="requestLocationPermission()"
                style="margin-left: 10px; padding: 2px 8px; background: #ffc107; color: #212529; border: none; border-radius: 3px; font-size: 12px; display: none;">
                重新授权位置
            </button>
        </div>

        <!-- 实时考勤信息显示 -->
        <div class="card">
            <h2>当前考勤活动</h2>
            <?php if (count($active_sessions) > 0): ?>
                <?php foreach ($active_sessions as $session):
                    $start_ts = strtotime($session['start_time']);
                    $end_ts = strtotime($session['end_time']);
                    $current_ts = time();
                    $session_class = '';

                    if ($current_ts < $start_ts) {
                        $session_class = 'session-upcoming';
                        $status_text = '未开始';
                    } elseif ($current_ts > $end_ts) {
                        $session_class = 'session-expired';
                        $status_text = '已结束';
                    } else {
                        $session_class = 'session-active';
                        $status_text = '进行中';
                    }
                    ?>
                    <div class="session <?php echo $session_class; ?>" id="session-<?php echo $session['id']; ?>">
                        <h3><?php echo $session['title']; ?> (ID: <?php echo $session['id']; ?>)</h3>
                        <p><strong>状态:</strong> <?php echo $status_text; ?></p>
                        <p><strong>教室:</strong> <?php echo $session['location_name']; ?></p>
                        <p><strong>时间:</strong> <?php echo date('H:i', $start_ts); ?> - <?php echo date('H:i', $end_ts); ?></p>
                        <p><strong>允许范围:</strong> <?php echo $session['radius']; ?>米</p>

                        <div class="distance-info" id="distance-info-<?php echo $session['id']; ?>">
                            <div class="location-status">当前位置状态</div>
                            <div id="distance-text-<?php echo $session['id']; ?>" class="loading">
                                正在获取您的位置...
                            </div>
                            <div id="range-status-<?php echo $session['id']; ?>">
                                -
                            </div>
                        </div>

                        <div class="checkin-section">
                            <?php if ($session_class == 'session-active'): ?>
                                <button id="checkin-btn-<?php echo $session['id']; ?>"
                                    onclick="checkIn(<?php echo $session['id']; ?>, <?php echo $session['target_lat']; ?>, <?php echo $session['target_lng']; ?>, <?php echo $session['radius']; ?>)">
                                    立即打卡
                                </button>
                            <?php elseif ($session_class == 'session-upcoming'): ?>
                                <button disabled>考勤尚未开始</button>
                            <?php else: ?>
                                <button disabled>考勤已结束</button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>当前没有可用的考勤活动</p>
            <?php endif; ?>
        </div>

        <!-- 显示成功和错误消息 -->
        <?php if (isset($success_message)): ?>
            <div class="success"><?php echo $success_message; ?></div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="error"><?php echo $error_message; ?></div>
        <?php endif; ?>

    </div>

    <script>
        // 获取当前位置并判断精度
        let currentPosition = null;

        // 页面加载后开始定位
        document.addEventListener('DOMContentLoaded', function () {
            startLocationMonitoring();
        });

        // 启动位置监控：先做一次即时定位，然后使用 watchPosition 持续更新 currentPosition 并刷新距离信息
        function startLocationMonitoring() {
            if (!isGeolocationSupported()) {
                updateLocationStatus('您的浏览器不支持地理位置功能', 'error');
                return;
            }

            // 先尝试一次获取位置
            navigator.geolocation.getCurrentPosition(
                function (position) {
                    currentPosition = position;
                    handlePositionUpdate(position);
                    updateAllDistances();
                },
                function (error) {
                    handlePositionError(error);
                },
                {
                    enableHighAccuracy: true,
                    timeout: 20000,
                    maximumAge: 0
                }
            );

            // 持续监听位置变化以便更新距离信息
            navigator.geolocation.watchPosition(
                function (position) {
                    currentPosition = position;
                    handlePositionUpdate(position);
                    updateAllDistances();
                },
                function (error) {
                    handlePositionError(error);
                },
                {
                    enableHighAccuracy: true,
                    timeout: 20000,
                    maximumAge: 0
                }
            );
        }

        // 开始位置监控
        function isGeolocationSupported() {
            return 'geolocation' in navigator;
        }

        // 请求位置信息的权限
        function requestLocationPermission() {
            if (!isGeolocationSupported()) {
                showMessage('您的浏览器不支持地理位置功能', 'error');
                return;
            }

            // 请求位置权限
            navigator.geolocation.getCurrentPosition(
                function (position) {
                    console.log('定位成功:', position);
                    handlePositionUpdate(position);
                },
                function (error) {
                    handlePositionError(error);
                },
                {
                    enableHighAccuracy: true,
                    timeout: 20000,
                    maximumAge: 0
                }
            );
        }


        // 处理位置更新
        function handlePositionUpdate(position) {
            // 保存当前位置信息供页面其他逻辑使用
            currentPosition = position;

            const lat = position.coords.latitude;
            const lng = position.coords.longitude;
            const accuracy = position.coords.accuracy;

            // 允许的最大精度阈值（米）：50
            const MAX_ACCEPTABLE_ACCURACY = 50;

            if (isNaN(accuracy) || !isFinite(accuracy)) {
                updateLocationStatus('无法获取有效的定位精度，请重试', 'error');
                return;
            }

            // 如果精度小于等于阈值，显示位置成功；否则提示精度不足
            if (accuracy <= MAX_ACCEPTABLE_ACCURACY) {
                updateLocationStatus(`定位成功：精度: ${accuracy.toFixed(1)}米`, 'success');
                updateCurrentLocationInfo(`纬度: ${lat.toFixed(6)}, 经度: ${lng.toFixed(6)}`);
            } else {
                updateLocationStatus(`定位精度过低（${accuracy.toFixed(1)}米），请靠近目标或使用高精度定位`, 'error');
            }
        }

        // 处理位置错误
        function handlePositionError(error) {
            let errorMessage = '位置获取失败: ';
            switch (error.code) {
                case error.PERMISSION_DENIED:
                    errorMessage += '权限被拒绝';
                    break;
                case error.POSITION_UNAVAILABLE:
                    errorMessage += '位置信息不可用';
                    break;
                case error.TIMEOUT:
                    errorMessage += '获取超时';
                    break;
                default:
                    errorMessage += '未知错误';
            }
            updateLocationStatus(errorMessage, 'error');
        }

        // 更新位置信息状态
        function updateLocationStatus(message, type) {
            const statusElement = document.getElementById('location-service-status');
            statusElement.textContent = message;
            statusElement.className = type === 'error' ? 'checkin-error' :
                type === 'success' ? 'checkin-success' : '';
        }


        // 更新当前位置的信息
        function updateCurrentLocationInfo(info) {
            document.getElementById('current-location-info').textContent = info;
        }

        // 显示信息
        function showMessage(message, type) {
            const messageDiv = document.createElement('div');
            messageDiv.id = 'global-message';
            messageDiv.style.cssText = 'position: fixed; top: 20px; left: 50%; transform: translateX(-50%); z-index: 1000; padding: 10px; border-radius: 4px; max-width: 80%; text-align: center;';

            if (type === 'error') {
                messageDiv.style.background = '#f2dede';
                messageDiv.style.color = '#a94442';
                messageDiv.style.border = '1px solid #ebccd1';
            } else if (type === 'success') {
                messageDiv.style.background = '#dff0d8';
                messageDiv.style.color = '#3c763d';
                messageDiv.style.border = '1px solid #d6e9c6';
            } else {
                messageDiv.style.background = '#d9edf7';
                messageDiv.style.color = '#31708f';
                messageDiv.style.border = '1px solid #bce8f1';
            }

            messageDiv.textContent = message;
            document.body.appendChild(messageDiv);

            // 5秒后自动隐藏消息
            setTimeout(function () {
                messageDiv.remove();
            }, 5000);
        }

        // 更新所有活动的距离信息
        function updateAllDistances() {
            if (!currentPosition) return;

            const sessions = document.querySelectorAll('.session-active');
            sessions.forEach(session => {
                const sessionId = session.id.replace('session-', '');
                updateDistanceForSession(sessionId);
            });
        }

        // 计算两点间的距离  半正矢公式（Haversine公式）
        function calculateDistance(lat1, lon1, lat2, lon2) {
            const R = 6371000; // 地球半径（米）
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a =
                Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                Math.sin(dLon / 2) * Math.sin(dLon / 2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            return R * c; // 返回距离，单位为米
        }

        // 更新单个活动的距离信息
        function updateDistanceForSession(sessionId) {
            if (!currentPosition) return;

            const sessionElement = document.getElementById(`session-${sessionId}`);
            if (!sessionElement) return;

            const checkinBtn = document.getElementById(`checkin-btn-${sessionId}`);
            const targetLat = parseFloat(checkinBtn.getAttribute('data-target-lat') || checkinBtn.onclick.toString().match(/checkIn\((\d+), ([\d.]+), ([\d.]+), ([\d.]+)\)/)[2]);
            const targetLng = parseFloat(checkinBtn.getAttribute('data-target-lng') || checkinBtn.onclick.toString().match(/checkIn\((\d+), ([\d.]+), ([\d.]+), ([\d.]+)\)/)[3]);
            const radius = parseFloat(checkinBtn.getAttribute('data-radius') || checkinBtn.onclick.toString().match(/checkIn\((\d+), ([\d.]+), ([\d.]+), ([\d.]+)\)/)[4]);

            const currentLat = currentPosition.coords.latitude;
            const currentLng = currentPosition.coords.longitude;
            const accuracy = currentPosition.coords.accuracy;

            const distance = calculateDistance(currentLat, currentLng, targetLat, targetLng);

            const distanceText = document.getElementById(`distance-text-${sessionId}`);
            const rangeStatus = document.getElementById(`range-status-${sessionId}`);
            const distanceInfo = document.getElementById(`distance-info-${sessionId}`);

            distanceText.textContent = `距离: ${distance.toFixed(1)}米 (精度: ${accuracy.toFixed(1)}米)`;

            if (distance <= radius) {
                rangeStatus.textContent = '✅ 在打卡范围内';
                rangeStatus.className = 'checkin-success';
                distanceInfo.className = 'distance-info distance-ok';
            } else {
                rangeStatus.textContent = `❌ 不在打卡范围内 (需要进入${radius}米内)`;
                rangeStatus.className = 'checkin-error';
                distanceInfo.className = distance <= radius * 2 ? 'distance-info distance-far' : 'distance-info distance-very-far';
            }
        }

        // 打卡函数
        // 多次取样并选择精度最好的位置（尝试多次 getCurrentPosition，返回精度最小的结果）
        function getBestPosition(maxAttempts = 3, perAttemptTimeout = 8000, successCb, errorCb) {
            if (!navigator.geolocation) {
                errorCb({ code: 0, message: '浏览器不支持地理定位' });
                return;
            }

            let attempts = 0;
            let best = null;

            function tryOnce() {
                attempts++;
                navigator.geolocation.getCurrentPosition(function (position) {
                    // 保存精度更小的结果
                    if (!best || (position.coords && position.coords.accuracy < best.coords.accuracy)) {
                        best = position;
                    }

                    // 如果已达到可接受精度，立即返回；否则继续尝试直到达上限
                    const MAX_ACCEPTABLE_ACCURACY = 50; // 与前端阈值保持一致
                    if (best && best.coords && best.coords.accuracy <= MAX_ACCEPTABLE_ACCURACY) {
                        successCb(best);
                        return;
                    }

                    if (attempts < maxAttempts) {
                        // 小间隔后重试，给 GPS 一点时间
                        setTimeout(tryOnce, 500);
                    } else {
                        // 用最好的结果返回（可能精度不达标，由上层判断）
                        if (best) successCb(best);
                        else errorCb({ code: 2, message: '无法获取位置' });
                    }
                }, function (err) {
                    // 如果发生错误但仍有重试机会，继续；否则回传错误
                    if (attempts < maxAttempts) {
                        setTimeout(tryOnce, 500);
                    } else {
                        if (best) successCb(best);
                        else errorCb(err);
                    }
                }, { enableHighAccuracy: true, timeout: perAttemptTimeout, maximumAge: 0 });
            }

            tryOnce();
        }

        function checkIn(sessionId, targetLat, targetLng, radius) {
            const checkinBtn = document.getElementById(`checkin-btn-${sessionId}`);
            const resultDiv = document.getElementById(`checkin-result-${sessionId}`);

            // 禁用按钮防止重复点击
            checkinBtn.disabled = true;
            checkinBtn.textContent = '打卡中...';
            resultDiv.innerHTML = '<div class="loading">正在提交打卡...</div>';

            if (!navigator.geolocation) {
                showCheckinResult(sessionId, '您的浏览器不支持地理位置功能', 'error');
                checkinBtn.disabled = false;
                checkinBtn.textContent = '立即打卡';
                return;
            }

            // 使用多次取样获取最佳位置，提高成功率
            getBestPosition(4, 8000, function (position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                const accuracy = position.coords.accuracy;

                // 计算距离（客户端展示用）
                const distance = calculateDistance(lat, lng, targetLat, targetLng);

                // 客户端校验精度，限制为 50 米以内
                const MAX_ACCEPTABLE_ACCURACY = 50;
                if (isNaN(accuracy) || !isFinite(accuracy) || accuracy > MAX_ACCEPTABLE_ACCURACY) {
                    showCheckinResult(sessionId, `定位精度不足（${accuracy ? accuracy.toFixed(1) : '未知'} 米），无法打卡，请靠近目标或使用高精度定位。`, 'error');
                    checkinBtn.disabled = false;
                    checkinBtn.textContent = '立即打卡';
                    return;
                }

                // 创建表单数据
                const formData = new FormData();
                formData.append('session_id', sessionId);
                formData.append('latitude', lat);
                formData.append('longitude', lng);
                formData.append('accuracy', accuracy);

                // 使用AJAX提交打卡请求
                fetch('checkin_ajax.php', {
                    method: 'POST',
                    body: formData
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showCheckinResult(sessionId, data.message, 'success');
                            // 打卡成功，禁用按钮
                            checkinBtn.disabled = true;
                            checkinBtn.textContent = '已打卡';
                            // 刷新页面数据（可选）
                            setTimeout(() => {
                                location.reload();
                            }, 2000);
                        } else {
                            showCheckinResult(sessionId, data.message, 'error');
                            checkinBtn.disabled = false;
                            checkinBtn.textContent = '立即打卡';
                        }
                    })
                    .catch(error => {
                        showCheckinResult(sessionId, '网络错误，请重试: ' + error.message, 'error');
                        checkinBtn.disabled = false;
                        checkinBtn.textContent = '立即打卡';
                    });
            }, function (error) {
                let errorMessage = '获取位置失败: ';
                switch (error.code) {
                    case error.PERMISSION_DENIED:
                        errorMessage += '位置权限被拒绝';
                        break;
                    case error.POSITION_UNAVAILABLE:
                        errorMessage += '位置信息不可用';
                        break;
                    case error.TIMEOUT:
                        errorMessage += '获取位置超时';
                        break;
                    default:
                        errorMessage += (error.message || '未知错误');
                }
                showCheckinResult(sessionId, errorMessage, 'error');
                checkinBtn.disabled = false;
                checkinBtn.textContent = '立即打卡';
            });
        }

        // 显示打卡结果
        function showCheckinResult(sessionId, message, type) {
            const resultDiv = document.getElementById(`checkin-result-${sessionId}`);
            resultDiv.innerHTML = `<div class="${type === 'success' ? 'checkin-success' : 'checkin-error'}">${message}</div>`;
        }
    </script>
</body>

</html>