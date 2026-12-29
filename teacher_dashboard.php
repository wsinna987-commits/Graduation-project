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
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'teacher') {
    $auth->redirect('login.php');
}

$attendance = new Attendance();
$locationManager = new LocationManager();

// 处理常用位置操作
if ($_POST && isset($_POST['action'])) {
    $teacher_id = $_SESSION['user_id'];

    switch ($_POST['action']) {
        case 'add_location':
            $name = $_POST['location_name'];
            $latitude = $_POST['latitude'];
            $longitude = $_POST['longitude'];
            $description = $_POST['description'] ?? '';

            if ($locationManager->addLocation($teacher_id, $name, $latitude, $longitude, $description)) {
                $success_message = "常用位置添加成功";
            } else {
                $error_message = "常用位置添加失败";
            }
            break;

        case 'delete_location':
            $location_id = $_POST['location_id'];
            if ($locationManager->deleteLocation($location_id, $teacher_id)) {
                $success_message = "常用位置删除成功";
            } else {
                $error_message = "常用位置删除失败";
            }
            break;

        case 'update_location':
            $location_id = $_POST['location_id'];
            $name = $_POST['location_name'];
            $latitude = $_POST['latitude'];
            $longitude = $_POST['longitude'];
            $description = $_POST['description'] ?? '';

            if ($locationManager->updateLocation($location_id, $teacher_id, $name, $latitude, $longitude, $description)) {
                $success_message = "常用位置更新成功";
            } else {
                $error_message = "常用位置更新失败";
            }
            break;
    }
}


// 获取教师的常用位置
$teacher_locations = $locationManager->getTeacherLocations($_SESSION['user_id']);

// 创建考勤活动
if ($_POST && isset($_POST['title'])) {
    $class_id = $_SESSION['class_id'];
    $title = $_POST['title'];
    $location_name = $_POST['location_name'];
    $target_lat = $_POST['target_lat'];
    $target_lng = $_POST['target_lng'];
    $radius = $_POST['radius'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $created_by = $_SESSION['user_id'];

    // 验证时间格式和逻辑
    $current_time = date('Y-m-d H:i:s');
    if ($start_time >= $end_time) {
        $error_message = "结束时间必须晚于开始时间";
    } elseif ($start_time <= $current_time) {
        $error_message = "开始时间必须晚于当前时间";
    } else {
        if ($attendance->createSession($class_id, $title, $location_name, $target_lat, $target_lng, $radius, $start_time, $end_time, $created_by)) {
            $success_message = "考勤活动创建成功";
        } else {
            $error_message = "考勤活动创建失败";
        }
    }

}

// 处理删除考勤活动请求
if ($_POST && isset($_POST['tiele']) && $_POST['tiele'] === 'delete_session') {
    $session_id = $_POST['session_id'];
    $teacher_id = $_SESSION['user_id'];

    if ($attendance->delectSession($session_id)) {
        $success_message = "考勤活动删除成功";
    } else {
        $error_message = "考勤活动删除失败，可能活动不存在或无权限删除";
    }
}



// 获取考勤统计
$attendance_stats = $attendance->getAttendanceStats($_SESSION['class_id']);

// 获取所有考勤活动
$all_sessions = $attendance->getAllSessionsWithStatus($_SESSION['class_id']);

// 调试信息
error_log("教师面板 - 班级ID: " . $_SESSION['class_id'] . ", 考勤活动数: " . count($all_sessions));
?>
<!DOCTYPE html>
<html>

<head>
    <title>教师考勤面板</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: #f5f5f5;
        }

        .header {
            background: #2196F3;
            color: white;
            padding: 15px;
            text-align: center;
        }

        .container {
            max-width: 1000px;
            margin: 20px auto;
            padding: 0 15px;
        }

        .card {
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        h2 {
            color: #333;
            margin-top: 0;
        }

        button {
            background: #2196F3;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 4px;
            cursor: pointer;
        }

        button:hover {
            background: #0b7dda;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 5px;
        }

        input[type="text"],
        input[type="number"],
        input[type="datetime-local"],
        select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }

        .success {
            background: #dff0d8;
            color: #3c763d;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
        }

        .error {
            background: #f2dede;
            color: #a94442;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
        }

        .tab {
            padding: 10px 20px;
            background: #e0e0e0;
            cursor: pointer;
            margin-right: 5px;
            border-radius: 5px 5px 0 0;
        }

        .tab.active {
            background: #2196F3;
            color: white;
        }

        .tab-content {
            display: none;
            padding: 20px;
            background: white;
            border-radius: 0 5px 5px 5px;
        }

        .tab-content.active {
            display: block;
        }

        .debug-info {
            background: #f8f9fa;
            border-left: 4px solid #007bff;
            padding: 10px;
            margin-bottom: 15px;
            font-size: 14px;
            color: #6c757d;
        }

        #location-manager-modal textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
            resize: vertical;
        }

        #location-manager-modal table {
            font-size: 14px;
        }

        #location-manager-modal th,
        #location-manager-modal td {
            padding: 8px;
            border-bottom: 1px solid #eee;
        }

        #location-manager-modal tr:hover {
            background: #f5f5f5;
        }
    </style>
</head>
<script>
    //刷新页面
    // 保存滚动位置
    window.addEventListener("beforeunload", function () {
        localStorage.setItem("teacher_scroll", window.scrollY);
    });

    // 恢复滚动位置
    window.addEventListener("DOMContentLoaded", function () {
        const scroll = localStorage.getItem("teacher_scroll");
        if (scroll !== null) {
            window.scrollTo(0, parseInt(scroll));
        }
    });

    function refreshPage() {
        // 手动触发 beforeunload，保存页面状态
        localStorage.setItem("teacher_scroll", window.scrollY);
        location.reload();
    }
</script>

<body>
    <div class="header">
        <h1>教师考勤面板</h1>
        <p>
            欢迎，<?php echo $_SESSION['name']; ?> |
            班级: <?php echo $_SESSION['class_id']; ?> |
            <button onclick="location.reload()"
                style="background:#ffc107; color:#000; border:none; padding:6px 10px; border-radius:4px; cursor:pointer; margin-right:10px;">
                刷新页面
            </button>
            <a href="logout.php" style="color: white;">退出</a>
        </p>

    </div>
    <!-- QR Modal -->
    <div id="qr-modal"
        style="display:none; position:fixed; left:0; top:0; right:0; bottom:0; background:rgba(0,0,0,0.6); z-index:2000; justify-content:center; align-items:center;">
        <div style="background:#fff; padding:20px; border-radius:8px; width:320px; text-align:center;">
            <h3>考勤二维码</h3>
            <div id="qr-image" style="margin:10px 0;"></div>
            <div id="qr-expiry" style="font-size:12px; color:#666; margin-bottom:8px;"></div>
            <button onclick="closeQrModal()" style="background:#6c757d;">关闭</button>
        </div>
    </div>

    <div class="container">
        <!-- 调试信息 -->
        <div class="debug-info">
            <strong>调试信息:</strong>
            教师ID: <?php echo $_SESSION['user_id']; ?> |
            班级ID: <?php echo $_SESSION['class_id']; ?> |
            考勤活动总数: <?php echo count($all_sessions); ?> |
            学生人数: <?php echo count($attendance_stats); ?>
        </div>

        <?php if (isset($success_message)): ?>
            <div class="success"><?php echo $success_message; ?></div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="error"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <div class="tabs">
            <div class="tab active" data-tab="create">创建考勤</div>
            <div class="tab" data-tab="stats">考勤统计</div>
            <div class="tab" data-tab="sessions">考勤活动</div>
        </div>

        <div id="create" class="tab-content active">
            <div class="card">
                <h2>创建考勤活动</h2>

                <!-- 测试地理位置按钮保持不变 -->
                <div class="form-group">
                    <button type="button" onclick="testGeolocation()">测试地理位置功能</button>
                    <small style="display: block; color: #666;">点击此按钮诊断地理位置问题</small>
                </div>

                <!-- 常用位置管理按钮 -->
                <div class="form-group">
                    <button type="button" onclick="showLocationManager()" style="background: #17a2b8;">
                        📍 管理常用位置
                    </button>
                    <small style="display: block; color: #666;">添加、编辑或删除您的常用位置</small>
                </div>

                <div id="delete-location-modal" style="display:none; position:fixed; left:0; top:0; right:0; bottom:0;
           background:rgba(0,0,0,0.5); z-index:3000; justify-content:center; align-items:center;">
                    <div style="background:#fff; padding:20px; border-radius:8px; width:300px; text-align:center;">
                        <h3 style="margin-top:0;">确认删除</h3>
                        <p>确定要删除这个常用位置吗？</p>
                        <div style="margin-top:15px;">
                            <button id="delete-location-confirm"
                                style="background:#dc3545; color:#fff; padding:8px 12px; border:none; margin-right:10px;">
                                删除
                            </button>
                            <button onclick="closeDeleteLocationModal()" style="padding:8px 12px;">取消</button>
                        </div>
                    </div>
                </div>

                <form method="post" id="createSessionForm">
                    <div class="form-group">
                        <label>考勤标题</label>
                        <input type="text" name="title" value="add_title" required placeholder="例如：周一上午课程考勤">
                    </div>

                    <div class="form-group">
                        <label>快速选择位置</label>
                        <select id="location-select" onchange="selectLocation(this.value)">
                            <option value="">-- 选择位置 --</option>
                            <!-- <optgroup label="预设位置">
                                <option value="39.9042,116.4074">北京天安门</option>
                                <option value="31.2304,121.4737">上海外滩</option>
                                <option value="23.1291,113.2644">广州塔</option>
                                <option value="30.2741,120.1551">杭州西湖</option>
                                <option value="29.4316,106.9123">重庆解放碑</option>
                            </optgroup> -->
                            <?php if (count($teacher_locations) > 0): ?>
                                <optgroup label="我的常用位置">
                                    <?php foreach ($teacher_locations as $location): ?>
                                        <option value="<?php echo $location['latitude'] . ',' . $location['longitude']; ?>">
                                            <?php echo htmlspecialchars($location['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>地点名称</label>
                        <input type="text" name="location_name" id="location_name" required placeholder="例如：主教学楼301教室">
                    </div>

                    <div class="form-group">
                        <label>目标纬度</label>
                        <input type="text" name="target_lat" id="target_lat" required placeholder="例如：39.9042">
                    </div>

                    <div class="form-group">
                        <label>目标经度</label>
                        <input type="text" name="target_lng" id="target_lng" required placeholder="例如：116.4074">
                    </div>

                    <div class="form-group">
                        <button type="button" onclick="getCurrentLocation()">获取当前位置</button>
                        <button type="button" onclick="saveCurrentLocation()"
                            style="background: #28a745; margin-left: 10px;">
                            💾 保存为常用位置
                        </button>
                    </div>

                    <div class="form-group">
                        <label>允许打卡半径(米)</label>
                        <input type="number" name="radius" value="100" min="10" required>
                    </div>

                    <div class="form-group">
                        <label>开始时间</label>
                        <input type="datetime-local" name="start_time" required>
                    </div>

                    <div class="form-group">
                        <label>结束时间</label>
                        <input type="datetime-local" name="end_time" required>
                    </div>

                    <button type="submit">创建考勤活动</button>
                </form>
            </div>
        </div>

        <!-- 常用位置管理模态框 -->
        <div id="location-manager-modal"
            style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
            <div
                style="background: white; padding: 20px; border-radius: 8px; width: 90%; max-width: 600px; max-height: 80vh; overflow-y: auto;">
                <h2 style="margin-top: 0;">管理常用位置</h2>

                <!-- 添加新位置表单 -->
                <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                    <h3 style="margin-top: 0;">添加新位置</h3>
                    <form id="add-location-form" method="post">
                        <input type="hidden" name="action" value="add_location">
                        <div class="form-group">
                            <label>位置名称</label>
                            <input type="text" name="location_name" required placeholder="例如：主教学楼301教室">
                        </div>
                        <div class="form-group">
                            <label>纬度</label>
                            <input type="text" name="latitude" id="modal_lat" required>
                        </div>
                        <div class="form-group">
                            <label>经度</label>
                            <input type="text" name="longitude" id="modal_lng" required>
                        </div>
                        <div class="form-group">
                            <label>描述（可选）</label>
                            <textarea name="description" rows="2" placeholder="位置描述..."></textarea>
                        </div>
                        <button type="submit">添加位置</button>
                        <button type="button" onclick="useCurrentLocationInModal()"
                            style="background: #17a2b8; margin-left: 10px;">
                            使用当前位置
                        </button>
                    </form>
                </div>

                <!-- 常用位置列表 -->
                <div>
                    <h3>我的常用位置</h3>
                    <?php if (count($teacher_locations) > 0): ?>
                        <div style="max-height: 300px; overflow-y: auto;">
                            <table style="width: 100%;">
                                <thead>
                                    <tr>
                                        <th>名称</th>
                                        <th>坐标</th>
                                        <th>创建时间</th>
                                        <th>操作</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($teacher_locations as $location): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($location['name']); ?></td>
                                            <td>
                                                <?php echo $location['latitude']; ?>, <?php echo $location['longitude']; ?>
                                                <?php if (!empty($location['description'])): ?>
                                                    <br><small><?php echo htmlspecialchars($location['description']); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo date('Y-m-d H:i', strtotime($location['created_at'])); ?></td>
                                            <td>
                                                <button type="button"
                                                    onclick="useLocation(<?php echo $location['latitude']; ?>, <?php echo $location['longitude']; ?>, '<?php echo htmlspecialchars($location['name']); ?>')"
                                                    style="background: #28a745; padding: 5px 10px; font-size: 12px;">
                                                    使用
                                                </button>
                                                <button type="button" onclick="deleteLocation(<?php echo $location['id']; ?>)"
                                                    style="background: #dc3545; padding: 5px 10px; font-size: 12px;">
                                                    删除
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p>暂无常用位置，请添加您常用的位置。</p>
                    <?php endif; ?>
                </div>

                <div style="text-align: right; margin-top: 20px;">
                    <button type="button" onclick="hideLocationManager()" style="background: #6c757d;">关闭</button>
                </div>
            </div>
        </div>

        <div id="stats" class="tab-content">
            <div class="card">
                <h2>班级考勤统计</h2>
                <?php if (count($attendance_stats) > 0): ?>
                    <table>
                        <tr>
                            <th>姓名</th>
                            <th>已参与考勤</th>
                            <th>总考勤次数</th>
                            <th>出勤率</th>
                        </tr>
                        <?php foreach ($attendance_stats as $stat): ?>
                            <tr>
                                <td><?php echo $stat['name']; ?></td>
                                <td><?php echo $stat['total_attended']; ?></td>
                                <td><?php echo $stat['total_sessions']; ?></td>
                                <td><?php echo $stat['total_sessions'] > 0 ? round(($stat['total_attended'] / $stat['total_sessions']) * 100, 2) . '%' : '0%'; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php else: ?>
                    <p>暂无考勤统计信息</p>
                <?php endif; ?>
            </div>
        </div>

        <div id="sessions" class="tab-content">
            <div class="card">
                <h2>考勤活动列表 (共 <?php echo count($all_sessions); ?> 个)</h2>
                <?php if (count($all_sessions) > 0): ?>
                    <table>
                        <tr>
                            <th>标题</th>
                            <th>地点</th>
                            <th>时间</th>
                            <th>允许半径</th>
                            <th>目标坐标</th>
                            <th>状态</th>
                        </tr>
                        <?php foreach ($all_sessions as $session):
                            // 确保状态字段存在且是字符串
                            $status = isset($session['status']) ? $session['status'] : '未知';
                            $status_class = 'status-' . str_replace(' ', '-', $status);
                            ?>
                            <tr class="<?php echo $status_class; ?>">
                                <td><?php echo htmlspecialchars($session['title'] ?? ''); ?>
                                    (ID:<?php echo $session['id'] ?? ''; ?>)</td>
                                <td><?php echo htmlspecialchars($session['location_name'] ?? ''); ?></td>
                                <td>
                                    <strong>开始:</strong>
                                    <?php echo isset($session['start_time']) ? date('Y-m-d H:i', strtotime($session['start_time'])) : ''; ?><br>
                                    <strong>结束:</strong>
                                    <?php echo isset($session['end_time']) ? date('Y-m-d H:i', strtotime($session['end_time'])) : ''; ?><br>
                                    <small>当前: <?php echo date('Y-m-d H:i:s'); ?></small>
                                </td>
                                <td><?php echo $session['radius'] ?? ''; ?>米</td>
                                <td>
                                    <?php echo $session['target_lat'] ?? ''; ?>,<br>
                                    <?php echo $session['target_lng'] ?? ''; ?>
                                </td>
                                <td><strong><?php echo htmlspecialchars($status); ?></strong></td>
                                <td>
                                    <!-- 二维码按钮 -->
                                    <button type="button" onclick="showQr(<?= $session['id'] ?>)"
                                        style="background:#6f42c1;padding:6px 10px; font-size:12px; color:#fff; border:none; cursor:pointer; margin-right:5px;">
                                        生成二维码
                                    </button>

                                    <!-- 删除按钮 -->
                                    <button type="button" onclick="deleteSession(<?= $session['id'] ?>)"
                                        style="background:#dc3545;padding:6px 10px; font-size:12px; color:#fff; border:none; cursor:pointer;">
                                        删除
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>

                    <div id="delete-modal" style="display:none; position:fixed; left:0; top:0; right:0; bottom:0;
           background:rgba(0,0,0,0.5); z-index:3000; justify-content:center; align-items:center;">
                        <div style="background:#fff; padding:20px; border-radius:8px; width:300px; text-align:center;">
                            <h3 style="margin-top:0;">确认删除</h3>
                            <p>确定要删除这个考勤活动吗？</p>
                            <div style="margin-top:15px;">
                                <button id="delete-confirm"
                                    style="background:#dc3545; color:#fff; padding:8px 12px; border:none; margin-right:10px;">
                                    删除
                                </button>
                                <button onclick="closeDeleteModal()" style="padding:8px 12px;">取消</button>
                            </div>
                        </div>
                    </div>

                    <div class="debug-info">
                        <h4>时间状态说明:</h4>
                        <ul>
                            <li><strong>状态</strong>: 使用MySQL的NOW()函数计算</li>
                            <li><strong>当前服务器时间</strong>: <?php echo date('Y-m-d H:i:s'); ?></li>
                            <li><strong>时区</strong>: <?php echo date_default_timezone_get(); ?></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <p>尚未创建任何考勤活动</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>


        // 常用位置管理功能
        function showLocationManager() {
            document.getElementById('location-manager-modal').style.display = 'flex';
        }

        function hideLocationManager() {
            document.getElementById('location-manager-modal').style.display = 'none';
        }

        // 选择位置
        function selectLocation(value) {
            if (value) {
                const coords = value.split(',');
                document.getElementById('target_lat').value = coords[0];
                document.getElementById('target_lng').value = coords[1];

                // 尝试设置位置名称
                const select = document.getElementById('location-select');
                const selectedOption = select.options[select.selectedIndex];
                if (selectedOption.text !== '-- 选择位置 --') {
                    document.getElementById('location_name').value = selectedOption.text;
                }
            }
        }

        // 使用位置（在模态框中）
        function useLocation(lat, lng, name) {
            document.getElementById('target_lat').value = lat;
            document.getElementById('target_lng').value = lng;
            document.getElementById('location_name').value = name;
            hideLocationManager();

            showMessage(`已选择位置: ${name}`, 'success');
        }

        let DLTID = null;
        // 删除位置
        function deleteLocation(locationId) {
            // if (confirm('确定要删除这个常用位置吗？')) {
            //     const form = document.createElement('form');
            //     form.method = 'POST';
            //     form.style.display = 'none';

            //     const actionInput = document.createElement('input');
            //     actionInput.type = 'hidden';
            //     actionInput.name = 'action';
            //     actionInput.value = 'delete_location';
            //     form.appendChild(actionInput);

            //     const locationInput = document.createElement('input');
            //     locationInput.type = 'hidden';
            //     locationInput.name = 'location_id';
            //     locationInput.value = locationId;
            //     form.appendChild(locationInput);

            //     document.body.appendChild(form);
            //     form.submit();
            // }
            DLTID = locationId;
            document.getElementById('delete-location-modal').style.display = 'flex';
        }
        // 点击“删除”按钮 常用位置删除
        document.getElementById('delete-location-confirm').onclick = function () {
            if (!DLTID) return;

            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';

            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'delete_location';
            form.appendChild(actionInput);

            const locationInput = document.createElement('input');
            locationInput.type = 'hidden';
            locationInput.name = 'location_id';
            locationInput.value = DLTID;
            form.appendChild(locationInput);

            document.body.appendChild(form);
            form.submit();
        };
        // 关闭删除位置弹窗
        function closeDeleteLocationModal() {
            DLTID = null;
            document.getElementById('delete-location-modal').style.display = 'none';
        }

        let pendingDeleteId = null;
        //删除考勤活动
        function deleteSession(sessionId) {
            pendingDeleteId = sessionId;
            document.getElementById('delete-modal').style.display = 'flex';
        }

        // 点击“删除”按钮
        document.getElementById('delete-confirm').onclick = function () {
            if (!pendingDeleteId) return;

            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';

            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'tiele';
            actionInput.value = 'delete_session';
            form.appendChild(actionInput);

            const sessionInput = document.createElement('input');
            sessionInput.type = 'hidden';
            sessionInput.name = 'session_id';
            sessionInput.value = pendingDeleteId;
            form.appendChild(sessionInput);

            document.body.appendChild(form);
            form.submit();
        };

        // 关闭弹窗
        function closeDeleteModal() {
            pendingDeleteId = null;
            document.getElementById('delete-modal').style.display = 'none';
        }


        // 保存当前位置为常用位置
        function saveCurrentLocation() {
            const lat = document.getElementById('target_lat').value;
            const lng = document.getElementById('target_lng').value;
            const name = document.getElementById('location_name').value;

            if (!lat || !lng || !name) {
                showMessage('请先获取位置并填写位置名称', 'error');
                return;
            }

            // 在模态框中预填数据
            document.getElementById('modal_lat').value = lat;
            document.getElementById('modal_lng').value = lng;

            // 显示模态框让用户确认
            showLocationManager();

            // 自动聚焦到名称输入框
            setTimeout(() => {
                const nameInput = document.querySelector('#add-location-form input[name="location_name"]');
                if (nameInput) {
                    nameInput.value = name;
                    nameInput.focus();
                }
            }, 100);
        }

        // 在模态框中使用当前位置
        function useCurrentLocationInModal() {
            if (!navigator.geolocation) {
                showMessage('您的浏览器不支持地理位置功能', 'error');
                return;
            }

            navigator.geolocation.getCurrentPosition(
                function (position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;

                    document.getElementById('modal_lat').value = lat;
                    document.getElementById('modal_lng').value = lng;

                    showMessage('当前位置已填入表单', 'success');
                },
                function (error) {
                    let errorMessage = '获取地理位置失败：';
                    switch (error.code) {
                        case error.PERMISSION_DENIED:
                            errorMessage += "您拒绝了位置访问权限";
                            break;
                        case error.POSITION_UNAVAILABLE:
                            errorMessage += "位置信息不可用";
                            break;
                        case error.TIMEOUT:
                            errorMessage += "获取位置超时";
                            break;
                        default:
                            errorMessage += "未知错误";
                    }
                    showMessage(errorMessage, 'error');
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                }
            );
        }

        // 点击模态框外部关闭
        document.addEventListener('click', function (event) {
            const modal = document.getElementById('location-manager-modal');
            if (event.target === modal) {
                hideLocationManager();
            }
        });


        // 检查Android设备定位服务状态
        function checkAndroidLocationServices() {
            if (navigator.userAgent.match(/Android/i)) {
                showMessage('安卓设备请检查：<br>• 系统设置中开启"位置信息"<br>• 允许浏览器使用位置服务<br>• 开启"高精度定位"模式', 'info');

                // 提供直接打开设置的链接（部分浏览器支持）
                setTimeout(function () {
                    if (confirm('是否要跳转到系统位置设置？')) {
                        window.location.href = 'intent://settings/location#Intent;scheme=android-app;end;';
                    }
                }, 2000);
            }
        }



        function testGeolocation() {
            if (!navigator.geolocation) {
                showMessage('❌ 您的浏览器不支持地理位置API', 'error');
                return;
            }

            showMessage('🔍 测试地理位置功能中...', 'info');

            // 测试权限状态
            navigator.permissions.query({ name: 'geolocation' }).then(function (result) {
                var permissionStatus = result.state;
                var message = '权限状态: ' + permissionStatus + '<br>';

                if (permissionStatus === 'granted') {
                    message += '✅ 位置权限已授权<br>';
                } else if (permissionStatus === 'prompt') {
                    message += '❓ 等待用户授权<br>';
                } else {
                    message += '❌ 位置权限被拒绝<br>';
                }

                // 测试获取位置
                var options = {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                };

                navigator.geolocation.getCurrentPosition(
                    function (position) {
                        message += '✅ 获取位置成功<br>';
                        message += '📍 纬度: ' + position.coords.latitude + '<br>';
                        message += '📍 经度: ' + position.coords.longitude + '<br>';
                        message += '📏 精度: ' + position.coords.accuracy + '米<br>';
                        message += '📏 海拔: ' + (position.coords.altitude || '不支持') + '<br>';
                        message += '🧭 方向: ' + (position.coords.heading || '不支持') + '<br>';
                        message += '🚗 速度: ' + (position.coords.speed || '不支持') + 'm/s';

                        showMessage(message, 'success');
                    },
                    function (error) {
                        message += '❌ 获取位置失败<br>';
                        switch (error.code) {
                            case error.PERMISSION_DENIED:
                                message += '原因: 用户拒绝了位置权限';
                                break;
                            case error.POSITION_UNAVAILABLE:
                                message += '原因: 位置信息不可用';
                                break;
                            case error.TIMEOUT:
                                message += '原因: 获取位置超时';
                                break;
                            default:
                                message += '原因: 未知错误 (' + error.code + ')';
                                break;
                        }
                        showMessage(message, 'error');
                    },
                    options
                );
            });
        }

        // 检查是否在移动设备上
        function isMobileDevice() {
            return /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
        }

        // 在获取位置前检查
        if (isMobileDevice()) {
            showMessage('📱 检测到移动设备，请确保：<br>• 已开启GPS定位<br>• 在系统设置中允许浏览器使用位置服务', 'info');
        }

        // IP定位备选方案
        function getLocationByIP() {
            showMessage('正在通过IP地址获取大致位置...', 'info');

            // 使用免费的IP定位服务（注意：精度较低）
            fetch('https://ipapi.co/json/')
                .then(response => response.json())
                .then(data => {
                    if (data.latitude && data.longitude) {
                        document.getElementById('target_lat').value = data.latitude;
                        document.getElementById('target_lng').value = data.longitude;
                        showMessage('通过IP获取到大致位置：' + data.city + ', ' + data.country_name, 'success');
                    } else {
                        showMessage('IP定位失败', 'error');
                    }
                })
                .catch(error => {
                    console.error('IP定位错误:', error);
                    showMessage('IP定位失败，请检查网络连接', 'error');
                });
        }
        // 标签页切换功能（带刷新保持位置）
        document.addEventListener('DOMContentLoaded', function () {
            var tabs = document.querySelectorAll('.tab');
            var tabContents = document.querySelectorAll('.tab-content');

            // 读取上次选择的 tab
            var savedTab = localStorage.getItem('teacher_active_tab') || 'create';

            // 初始化 UI：根据 savedTab 显示正确的标签页
            tabs.forEach(function (t) {
                t.classList.toggle('active', t.getAttribute('data-tab') === savedTab);
            });
            tabContents.forEach(function (content) {
                content.classList.toggle('active', content.id === savedTab);
            });

            // 添加点击事件：切换标签
            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    var tabName = this.getAttribute('data-tab');

                    // 保存到 localStorage
                    localStorage.setItem('teacher_active_tab', tabName);

                    // 更新 UI
                    tabs.forEach(function (t) {
                        t.classList.remove('active');
                    });
                    tabContents.forEach(function (content) {
                        content.classList.remove('active');
                    });

                    this.classList.add('active');
                    document.getElementById(tabName).classList.add('active');
                });
            });

            // 设置默认开始/结束时间
            setDefaultTimes();
        });


        function setDefaultTimes() {
            var now = new Date();

            // 开始时间：5分钟后
            var startTime = new Date(now.getTime() + 5 * 60000);
            document.querySelector('input[name="start_time"]').value = formatDateTime(startTime);

            // 结束时间：35分钟后（持续30分钟）
            var endTime = new Date(now.getTime() + 35 * 60000);
            document.querySelector('input[name="end_time"]').value = formatDateTime(endTime);
        }

        function formatDateTime(date) {
            return date.getFullYear() + '-' +
                String(date.getMonth() + 1).padStart(2, '0') + '-' +
                String(date.getDate()).padStart(2, '0') + 'T' +
                String(date.getHours()).padStart(2, '0') + ':' +
                String(date.getMinutes()).padStart(2, '0');
        }

        function selectCommonLocation(value) {
            if (value) {
                var coords = value.split(',');
                document.getElementById('target_lat').value = coords[0];
                document.getElementById('target_lng').value = coords[1];
                document.querySelector('input[name="location_name"]').value =
                    document.querySelector('select option:checked').text;
            }
        }

        // 智能地理位置获取
        function getCurrentLocation() {
            if (!navigator.geolocation) {
                showMessage('您的浏览器不支持地理位置功能', 'error');
                return;
            }

            var button = event.target;
            var originalText = button.textContent;
            button.textContent = '定位中...';
            button.disabled = true;

            // 根据设备类型提供不同建议
            if (navigator.userAgent.match(/Android/i)) {
                showMessage('安卓设备定位中...<br>请确保已开启系统定位服务', 'info');
            } else if (navigator.userAgent.match(/iPhone|iPad|iPod/i)) {
                showMessage('iOS设备定位中...<br>请确保定位服务已授权', 'info');
            }

            // 多阶段定位策略
            attemptLocationWithFallback(0, button, originalText);
        }

        // 多阶段定位尝试
        function attemptLocationWithFallback(attempt, button, originalText) {
            var strategies = [
                { enableHighAccuracy: false, timeout: 10000, maximumAge: 300000 },  // 阶段1：快速普通精度
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 },        // 阶段2：高精度
                { enableHighAccuracy: false, timeout: 20000, maximumAge: 600000 }   // 阶段3：宽松条件
            ];

            if (attempt >= strategies.length) {
                // 所有策略都失败
                showMessage('所有定位尝试都失败了<br>请检查：<br>• 设备定位服务是否开启<br>• 是否在室内（尝试到窗边）<br>• 网络连接是否正常', 'error');
                button.textContent = originalText;
                button.disabled = false;
                offerAlternativeOptions();
                return;
            }

            var options = strategies[attempt];
            var stageNames = ['快速定位', '高精度定位', '备用定位'];

            showMessage('正在尝试' + stageNames[attempt] + '...', 'info');

            navigator.geolocation.getCurrentPosition(
                function (position) {
                    console.log('定位成功 - 阶段:', attempt, position);

                    var lat = position.coords.latitude;
                    var lng = position.coords.longitude;
                    var accuracy = position.coords.accuracy;

                    document.getElementById('target_lat').value = lat;
                    document.getElementById('target_lng').value = lng;
                    button.textContent = originalText;
                    button.disabled = false;

                    if (!document.querySelector('input[name="location_name"]').value) {
                        document.querySelector('input[name="location_name"]').value = '当前位置';
                    }

                    var successMsg = '定位成功！<br>纬度：' + lat.toFixed(6) +
                        '<br>经度：' + lng.toFixed(6) +
                        '<br>精度：' + accuracy.toFixed(1) + '米';
                    showMessage(successMsg, 'success');
                },
                function (error) {
                    console.error('定位失败 - 阶段:', attempt, error);

                    if (attempt < strategies.length - 1) {
                        // 尝试下一阶段
                        setTimeout(function () {
                            attemptLocationWithFallback(attempt + 1, button, originalText);
                        }, 1000);
                    } else {
                        // 最终失败处理
                        handleFinalLocationError(error, button, originalText);
                    }
                },
                options
            );
        }

        // 最终错误处理
        function handleFinalLocationError(error, button, originalText) {
            var errorMessage = '定位失败：';

            switch (error.code) {
                case error.PERMISSION_DENIED:
                    errorMessage += "位置权限被拒绝<br>";
                    errorMessage += getPlatformSpecificGuidance();
                    break;
                case error.POSITION_UNAVAILABLE:
                    errorMessage += "位置信息不可用<br>";
                    errorMessage += getLocationUnavailableGuidance();
                    break;
                case error.TIMEOUT:
                    errorMessage += "定位超时<br>";
                    errorMessage += "建议：<br>• 检查网络连接<br>• 移动到信号更好的位置";
                    break;
                default:
                    errorMessage += "未知错误：" + error.message;
            }

            showMessage(errorMessage, 'error');
            button.textContent = originalText;
            button.disabled = false;

            offerAlternativeOptions();
        }

        // 平台特定的指导
        function getPlatformSpecificGuidance() {
            var guidance = '';

            if (navigator.userAgent.match(/Android/i)) {
                guidance = '安卓设备操作步骤：<br>' +
                    '1. 点击手机"设置"<br>' +
                    '2. 找到"位置信息"或"定位服务"<br>' +
                    '3. 开启定位功能<br>' +
                    '4. 选择"高精度"模式<br>' +
                    '5. 返回浏览器重试';
            } else if (navigator.userAgent.match(/iPhone|iPad|iPod/i)) {
                guidance = 'iOS设备操作步骤：<br>' +
                    '1. 打开"设置"应用<br>' +
                    '2. 进入"隐私"<br>' +
                    '3. 点击"定位服务"<br>' +
                    '4. 确保定位服务已开启<br>' +
                    '5. 找到浏览器并设置为"使用App期间"<br>' +
                    '6. 返回浏览器重试';
            } else {
                guidance = '请检查系统定位服务是否开启';
            }

            return guidance;
        }

        // 位置不可用的具体指导
        function getLocationUnavailableGuidance() {
            return '可能原因和解决方案：<br>' +
                '1. <strong>GPS信号弱</strong> - 尝试到窗边或室外<br>' +
                '2. <strong>定位服务未开启</strong> - 检查系统设置<br>' +
                '3. <strong>飞行模式开启</strong> - 关闭飞行模式<br>' +
                '4. <strong>设备重启</strong> - 尝试重启设备<br>' +
                '5. <strong>更换网络</strong> - 切换WiFi/移动数据';
        }

        // 提供备选方案
        function offerAlternativeOptions() {
            setTimeout(function () {
                var choice = confirm('自动定位失败，是否使用备选方案？\n\n确定：手动输入坐标\n取消：使用IP定位（精度较低）');

                if (choice) {
                    // 手动输入
                    var lat = prompt('请输入纬度（例如：39.9042）：');
                    var lng = prompt('请输入经度（例如：116.4074）：');
                    if (lat && lng) {
                        document.getElementById('target_lat').value = lat;
                        document.getElementById('target_lng').value = lng;
                        showMessage('已使用手动输入的坐标', 'success');
                    }
                } else {
                    // IP定位
                    getLocationByIP();
                }
            }, 1500);
        }

        // IP定位备选方案
        function getLocationByIP() {
            showMessage('正在通过IP地址获取大致位置...', 'info');

            // 使用多个IP定位服务以提高成功率
            var services = [
                'https://ipapi.co/json/',
                'https://api.ipgeolocation.io/ipgeo?apiKey=demo',
                'https://json.geoiplookup.io/'
            ];

            var currentService = 0;

            function tryNextService() {
                if (currentService >= services.length) {
                    showMessage('所有IP定位服务都失败了，请手动输入坐标', 'error');
                    return;
                }

                fetch(services[currentService])
                    .then(response => {
                        if (!response.ok) throw new Error('服务不可用');
                        return response.json();
                    })
                    .then(data => {
                        var lat, lng, locationName;

                        // 解析不同服务的响应格式
                        if (data.latitude && data.longitude) {
                            lat = data.latitude;
                            lng = data.longitude;
                            locationName = (data.city || '') + ', ' + (data.country_name || '');
                        } else if (data.lat && data.lon) {
                            lat = data.lat;
                            lng = data.lon;
                            locationName = (data.city || '') + ', ' + (data.country_name || '');
                        }

                        if (lat && lng) {
                            document.getElementById('target_lat').value = lat;
                            document.getElementById('target_lng').value = lng;
                            showMessage('通过IP获取到大致位置：' + locationName, 'success');
                        } else {
                            throw new Error('无法解析位置数据');
                        }
                    })
                    .catch(error => {
                        console.error('IP定位服务失败:', services[currentService], error);
                        currentService++;
                        setTimeout(tryNextService, 500);
                    });
            }

            tryNextService();
        }

        // 显示消息函数
        function showMessage(message, type) {
            // 移除现有消息
            hideMessage();

            var messageDiv = document.createElement('div');
            messageDiv.id = 'location-message';
            messageDiv.style.cssText = 'position: fixed; top: 20px; left: 50%; transform: translateX(-50%); z-index: 1000; padding: 10px; border-radius: 4px; max-width: 80%; text-align: center;';

            if (type === 'error') {
                messageDiv.style.background = '#f2dede';
                messageDiv.style.color = '#a94442';
                messageDiv.style.border = '1px solid #ebccd1';
            } else if (type === 'info') {
                messageDiv.style.background = '#d9edf7';
                messageDiv.style.color = '#31708f';
                messageDiv.style.border = '1px solid #bce8f1';
            } else {
                messageDiv.style.background = '#dff0d8';
                messageDiv.style.color = '#3c763d';
                messageDiv.style.border = '1px solid #d6e9c6';
            }

            messageDiv.textContent = message;
            document.body.appendChild(messageDiv);

            // 5秒后自动隐藏消息
            setTimeout(function () {
                hideMessage();
            }, 5000);
        }

        // QR modal functions
        function showQr(sessionId) {
            if (!sessionId) {
                console.error("缺少 sessionId，无法生成二维码");
                document.getElementById('qr-image').innerHTML =
                    `<p style="color:red;">二维码生成失败（缺少 sessionId）</p>`;
                return;
            }

            // 请求后端二维码（Base64 JSON）
            fetch(`${location.origin}/attendance_system/generate_qr.php?session_id=${sessionId}`)
                .then(r => r.json())
                .then(data => {
                    if (data.success && data.base64) {
                        // 使用返回的 Base64 渲染二维码
                        document.getElementById('qr-image').innerHTML =
                            `<img src="data:image/png;base64,${data.base64}" width="260" alt="二维码">`;
                    } else {
                        console.warn("二维码生成失败", data);
                        document.getElementById('qr-image').innerHTML =
                            `<p style="color:red;">二维码生成失败</p>`;
                    }
                })
                .catch(err => {
                    console.error("二维码请求失败:", err);
                    document.getElementById('qr-image').innerHTML =
                        `<p style="color:red;">无法生成二维码</p>`;
                });

            // 获取二维码有效期
            fetch(`${location.origin}/attendance_system/checkin_qr.php?session_id=${sessionId}&info=1`)
                .then(r => r.json())
                .then(data => {
                    if (data && data.expiry_text) {
                        document.getElementById('qr-expiry').textContent = data.expiry_text;
                    } else {
                        document.getElementById('qr-expiry').textContent = '';
                    }
                })
                .catch(err => {
                    console.warn('无法获取会话信息', err);
                    document.getElementById('qr-expiry').textContent = '';
                });

            // 打开弹窗
            document.getElementById('qr-modal').style.display = 'flex';
        }


        function closeQrModal() {
            document.getElementById('qr-modal').style.display = 'none';
        }

        function hideMessage() {
            var existingMessage = document.getElementById('location-message');
            if (existingMessage) {
                existingMessage.remove();
            }
        }
    </script>

    <style>
        .status-active {
            background-color: #dff0d8;
        }

        .status-pending {
            background-color: #fcf8e3;
        }

        .status-ended {
            background-color: #f2dede;
        }
    </style>
</body>

</html>