<?php
// 落地页：扫码后访问此页，若未登录则自动创建 studentX 账号并登录，然后页面端会获取地理位置并提交打卡请求。
if (session_status() == PHP_SESSION_NONE)
    session_start();

date_default_timezone_set('Asia/Shanghai');

include_once 'auth.php';
include_once 'attendance.php';
include_once 'db.php';

$attendance = new Attendance();
$db = new Database();
$conn = $db->getConnection();

$session_id = isset($_GET['session_id']) ? intval($_GET['session_id']) : null;
$infoOnly = isset($_GET['info']) && $_GET['info'] == '1';

if (!$session_id) {
    if ($infoOnly) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'missing_session']);
        exit;
    }
    echo "无效的请求：缺少 session_id";
    exit;
}

// 查询考勤活动
$stmt = $conn->prepare('SELECT * FROM attendance_sessions WHERE id = ?');
$stmt->bindParam(1, $session_id);
$stmt->execute();
$session = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$session) {
    if ($infoOnly) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'not_found']);
        exit;
    }
    echo "未找到考勤活动";
    exit;
}

// 如果仅请求信息（用于教师面板显示二维码有效期）
if ($infoOnly) {
    $start = strtotime($session['start_time']);
    $end = strtotime($session['end_time']);
    $now = time();
    $expiry_text = '';
    if ($now < $start)
        $expiry_text = '开始时间: ' . $session['start_time'];
    elseif ($now > $end)
        $expiry_text = '考勤已结束';
    else
        $expiry_text = '有效到: ' . $session['end_time'];
    header('Content-Type: application/json');
    echo json_encode(['expiry_text' => $expiry_text]);
    exit;
}

// 自动创建学生账号（若未登录）
$auth = new Auth();
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'student') {
    // 生成 studentN 用户名
    $query = "SELECT username FROM users WHERE username LIKE 'student%'";
    $stmt = $conn->query($query);
    $rows = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);

    $student_name_submitted = isset($_POST['student_name']) ? trim($_POST['student_name']) : null;

    $max = 0;
    foreach ($rows as $u) {
        if (preg_match('/^student(\d+)$/', $u, $m)) {
            $n = intval($m[1]);
            if ($n > $max)
                $max = $n;
        }
    }
    $newNum = $max + 1;
    $username = 'student' . $newNum;
    $password_plain = bin2hex(random_bytes(4));
    $password_hash = password_hash($password_plain, PASSWORD_DEFAULT);
    $name = "";
    $role = 'student';
    $class_id = $session['class_id'];

    // 插入用户
    $insert = $conn->prepare('INSERT INTO users (username, password, name, role, class_id) VALUES (:username, :password, :name, :role, :class_id)');
    $insert->bindParam(':username', $username);
    $insert->bindParam(':password', $password_hash);
    $insert->bindParam(':name', $name);
    $insert->bindParam(':role', $role);
    $insert->bindParam(':class_id', $class_id);
    $insert->execute();

    $newUserId = $conn->lastInsertId();

    // 登录（直接写入 session）
    $_SESSION['user_id'] = $newUserId;
    $_SESSION['name'] = $name;
    $_SESSION['role'] = 'student';
    $_SESSION['class_id'] = $class_id;

    // 记录一下（调试）并保留明文密码用于页面展示（仅一次）
    error_log("自动创建学生账号: $username (id=$newUserId) for session $session_id");
    $created_account = [
        'username' => $username,
        'password' => $password_plain,
        'name' => $name
    ];
}


//处理密码修改请求
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_password'])&& $_POST['new_password'] =='change_password' ) {
    $old_password = trim($_POST['old_password']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);

    if(empty($new_password) || empty($confirm_password)|| empty($old_password)){
        $password_error = "密码字段不能为空";
    }else if($new_password !== $confirm_password){
        $password_error="两次密码输入不匹配";
    }else if(strlen($new_password) < 6){
        $password_error="密码长度至少6位";
    }else{
        //验证旧密码
        $user_id = $_SESSION['user_id'];
        $stmt = $conn->prepare('SELECT password FROM users WHERE id = ?');
        $stmt->bindParam(1, $user_id);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if(!$user || !password_verify($old_password, $user['password'])){
            $password_error = "旧密码不正确";
        }else{
            //更新密码成功
            $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $update_stmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
            $update_stmt->bindParam(1, $new_password_hash);
            $update_stmt->bindParam(2, $user_id);
            if($update_stmt->execute()){
                $password_success = "密码修改成功";
            }else{
                $password_error = "密码修改失败，请稍后重试";
            }
        }
    }
}

// 处理姓名提交（首次登录学生填写姓名）

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['student_name'])) {
    $student_name = trim($_POST['student_name']);

    if (empty($student_name)) {
        die("姓名不能为空");
    }

    // 更新当前登录用户的姓名
    if (isset($_SESSION['user_id'])) {
        $update_stmt = $conn->prepare('UPDATE users SET name = ? WHERE id = ?');
        $update_stmt->bindParam(1, $student_name);
        $update_stmt->bindParam(2, $_SESSION['user_id']);

        if ($update_stmt->execute()) {
            $_SESSION['name'] = $student_name;
            // 设置标记，姓名已更新
            $_SESSION['name_updated'] = true;

            // 重新加载页面，避免重复提交
            header("Location: checkin_qr.php?session_id=" . $session_id);
            exit;
        } else {
            die("更新姓名失败");
        }
    }
}

// 渲染落地页：页面会获取地理位置并提交到 checkin_ajax.php
?>
<!DOCTYPE html>
<html>

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>扫码打卡</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px
        }

        .status {
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 10px
        }

        .success {
            background: #dff0d8;
            color: #3c763d
        }

        .error {
            background: #f2dede;
            color: #a94442
        }

        .info {
            background: #d9edf7;
            color: #31708f
        }

        button {
            background: #2196F3;
            color: #fff;
            border: none;
            padding: 10px 14px;
            border-radius: 4px
        }

        .password-form {
            margin-top: 20px;
            padding: 15px;
            border: 1px solid #ccc;
            border-radius: 6px;
            max-width: 400px;
        }
        .password-form input {
            width: 100%;
            padding: 8px;
            margin: 6px 0;
            box-sizing: border-box;
        }
        .toggle-btn {
            background: #4CAF50;
            color: #fff;
            border: none;
            padding: 10px 14px;
            border-radius: 4px;
            margin-top: 20px;
        }
    </style>
</head>

<body>
    <h2>扫码考勤 - <?php echo htmlspecialchars($session['title']); ?></h2>
    <p>教室：<?php echo htmlspecialchars($session['location_name']); ?></p>
    <p>时段：<?php echo $session['start_time']; ?> - <?php echo $session['end_time']; ?></p>
    <?php if (isset($created_account)): ?>
        <div class="status success">
            已为您自动创建账号：<strong><?php echo htmlspecialchars($created_account['username']); ?></strong>，初始密码：<strong><?php echo htmlspecialchars($created_account['password']); ?></strong>，姓名：<strong><?php echo htmlspecialchars($created_account['name']); ?></strong>。请妥善保存。
        </div>
    <?php endif; ?>

    <?php if (empty($_SESSION['name'])): ?>
        <!-- 显示姓名输入表单 -->
        <div class="name-form">
            <h3>请输入您的姓名</h3>
            <form method="post">
                <input type="text" name="student_name" required placeholder="请输入真实姓名">
                <button type="submit">提交姓名并开始打卡</button>
            </form>
        </div>
        <div id="message" class="status info">请先输入姓名，然后开始打卡...</div>
    <?php else: ?>
        <!-- 正常打卡流程 -->
        <div id="message" class="status info">正在获取位置信息并尝试打卡...</div>
    <?php endif; ?>

    <button class="toggle-btn" onclick="document.getElementById('password-form').style.display = document.getElementById('password-form').style.display ==='block' ? 'none' : 'block'">修改密码</button>
    <div id="password-form" class="password-form" style="display: none;">
        <h3>修改密码</h3>
        <?php if (isset($password_error)): ?>
            <div class="status error"><?php echo htmlspecialchars($password_error); ?></div>
        <?php elseif (isset($password_success)): ?>
            <div class="status success"><?php echo htmlspecialchars($password_success); ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="password" name="old_password" placeholder="旧密码" required>
            <input type="password" name="new_password" placeholder="新密码" required>
            <input type="password" name="confirm_password" placeholder="确认新密码" required>
            <button type="submit" name="new_password" value="change_password">修改密码</button>
        </form>
    </div>

    <script>
        // 获取当前位置并提交到 checkin_ajax.php
        function postCheckin(lat, lng, accuracy) {
            const formData = new FormData();
            formData.append('session_id', '<?php echo $session_id; ?>');
            formData.append('latitude', lat);
            formData.append('longitude', lng);
            formData.append('accuracy', accuracy);

            fetch('checkin_ajax.php', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    const msg = document.getElementById('message');
                    if (data.success) {
                        msg.className = 'status success';
                        msg.textContent = data.message;
                    } else {
                        msg.className = 'status error';
                        msg.textContent = data.message;
                    }
                })
                .catch(e => {
                    const msg = document.getElementById('message');
                    msg.className = 'status error';
                    msg.textContent = '提交打卡请求失败: ' + e.message;
                });
        }

        if (!navigator.geolocation) {
            document.getElementById('message').className = 'status error';
            document.getElementById('message').textContent = '浏览器不支持地理位置功能';
        } else {
            navigator.geolocation.getCurrentPosition(function (position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                const accuracy = position.coords.accuracy;

                // 在提交前显示距离信息（客户端可选）
                postCheckin(lat, lng, accuracy);
            }, function (error) {
                const msg = document.getElementById('message');
                msg.className = 'status error';
                switch (error.code) {
                    case error.PERMISSION_DENIED:
                        msg.textContent = '位置权限被拒绝，请允许位置访问后重试';
                        break;
                    case error.POSITION_UNAVAILABLE:
                        msg.textContent = '位置信息不可用';
                        break;
                    case error.TIMEOUT:
                        msg.textContent = '获取位置超时';
                        break;
                    default:
                        msg.textContent = '未知错误';
                }
            }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
        }
    </script>
</body>

</html>