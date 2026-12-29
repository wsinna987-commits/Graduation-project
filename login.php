<?php
include_once 'auth.php';
$auth = new Auth();

if ($auth->isLoggedIn()) {
    if ($_SESSION['role'] == 'teacher') {
        $auth->redirect('teacher_dashboard.php');
    } else {
        $auth->redirect('student_dashboard.php');
    }
}

if ($_POST) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    if ($auth->login($username, $password)) {
        if ($_SESSION['role'] == 'teacher') {
            $auth->redirect('teacher_dashboard.php');
        } else {
            $auth->redirect('student_dashboard.php');
        }
    } else {
        $error = "用户名或密码错误";
    }
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>班级考勤系统 - 登录</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f5f5f5;
        }

        .container {
            max-width: 400px;
            margin: 100px auto;
            background: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        h2 {
            text-align: center;
            color: #333;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 5px;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }

        button {
            width: 100%;
            padding: 10px;
            background: #4CAF50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        button:hover {
            background: #45a049;
        }

        .error {
            color: red;
            text-align: center;
            margin-bottom: 15px;
        }
    </style>
    <script>
        // 在页面加载完成后执行
        document.addEventListener('DOMContentLoaded', function () {
            // 检查地理位置支持
            if (!navigator.geolocation) {
                showMessage('您的浏览器不支持地理位置功能，请使用Chrome、Firefox或Safari等现代浏览器。', 'error');
            }

            // 添加权限请求提示
            var permissionHint = document.createElement('div');
            permissionHint.style.cssText = 'background: #fff3cd; color: #856404; padding: 10px; margin: 10px 0; border: 1px solid #ffeaa7; border-radius: 4px;';
            permissionHint.innerHTML = `
        <strong>提示：</strong> 
        为了正常使用打卡功能，请在浏览器弹出权限请求时选择"允许"访问您的位置信息。
        <br>如果之前拒绝了权限，请在浏览器地址栏左侧的位置图标上重新设置权限。
    `;

            // 只在学生页面显示
            if (document.querySelector('.header h1').textContent.includes('学生')) {
                var container = document.querySelector('.container');
                if (container) {
                    container.insertBefore(permissionHint, container.firstChild);

                    // 5秒后自动隐藏
                    setTimeout(function () {
                        permissionHint.style.display = 'none';
                    }, 10000);
                }
            }
        });
    </script>
</head>

<body>
    <div class="container">
        <h2>班级考勤系统</h2>
        <?php if (isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        <form method="post">
            <div class="form-group">
                <label>用户名</label>
                <input type="text" name="username" required>
            </div>
            <div class="form-group">
                <label>密码</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit">登录</button>
        </form>
    </div>
</body>

</html>