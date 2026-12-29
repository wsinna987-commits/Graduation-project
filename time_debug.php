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
if(!$auth->isLoggedIn()) {
    $auth->redirect('login.php');
}

$attendance = new Attendance();
?>
<!DOCTYPE html>
<html>
<head>
    <title>时间调试工具</title>
</head>
<body>
    <h1>时间调试工具</h1>
    
    <h2>服务器时间信息</h2>
    <ul>
        <li>PHP当前时间: <?php echo date('Y-m-d H:i:s'); ?></li>
        <li>PHP时间戳: <?php echo time(); ?></li>
        <li>PHP时区: <?php echo date_default_timezone_get(); ?></li>
        <li>MySQL当前时间: 
            <?php 
            $stmt = $attendance->getConnection()->query("SELECT NOW() as mysql_time");
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            echo $row['mysql_time'];
            ?>
        </li>
    </ul>
    
    <h2>考勤活动时间状态</h2>
    <?php if($_SESSION['role'] == 'teacher'): ?>
        <?php $sessions = $attendance->getAllSessions($_SESSION['class_id']); ?>
        <table border="1">
            <tr>
                <th>标题</th>
                <th>开始时间</th>
                <th>结束时间</th>
                <th>PHP状态</th>
                <th>MySQL状态</th>
                <th>时间差(秒)</th>
            </tr>
            <?php foreach($sessions as $session): 
                $start_ts = strtotime($session['start_time']);
                $end_ts = strtotime($session['end_time']);
                $current_ts = time();
                
                $php_status = ($current_ts < $start_ts) ? '未开始' : (($current_ts > $end_ts) ? '已结束' : '进行中');
                
                // 查询MySQL状态
                $stmt = $attendance->getConnection()->prepare("
                    SELECT CASE 
                        WHEN NOW() < start_time THEN '未开始'
                        WHEN NOW() > end_time THEN '已结束'
                        ELSE '进行中'
                    END as status
                    FROM attendance_sessions 
                    WHERE id = ?
                ");
                $stmt->bindParam(1, $session['id']);
                $stmt->execute();
                $mysql_status = $stmt->fetch(PDO::FETCH_ASSOC)['status'];
            ?>
            <tr>
                <td><?php echo $session['title']; ?></td>
                <td><?php echo $session['start_time']; ?></td>
                <td><?php echo $session['end_time']; ?></td>
                <td><?php echo $php_status; ?></td>
                <td><?php echo $mysql_status; ?></td>
                <td><?php echo ($start_ts - $current_ts); ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
    
    <p><a href="<?php echo ($_SESSION['role'] == 'teacher') ? 'teacher_dashboard.php' : 'student_dashboard.php'; ?>">返回仪表盘</a></p>
</body>
</html> 