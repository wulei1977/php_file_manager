<?php
require_once 'config.php';
session_start();

$error = '';

// 如果已登录，重定向到主页
if (isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true) {
    header('Location: index.php');
    exit;
}

// 处理登录
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    
    if (password_verify($password, ADMIN_PASSWORD_HASH)) {
        // 登录成功
        session_regenerate_id(true); // 防止会话固定攻击
        $_SESSION['authenticated'] = true;
        $_SESSION['username'] = 'admin';
        $_SESSION['login_time'] = time();
        
        logAction('login', 'Login successful');
        
        header('Location: index.php');
        exit;
    } else {
        $error = '密码错误';
        logAction('login_failed', 'Failed login attempt');
        
        // 简单的防暴力破解：延迟响应
        sleep(2);
    }
}
?>
<!DOCTYPE html>
<html lang="zh">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>登录 - 文件管理器</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        .login-container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 400px;
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-header h1 {
            color: #2c3e50;
            font-size: 28px;
            margin-bottom: 10px;
        }
        .login-header p {
            color: #7f8c8d;
            font-size: 14px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: bold;
        }
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }
        .btn-login {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .btn-login:hover {
            transform: translateY(-2px);
        }
        .error {
            background: #fee;
            color: #c33;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #c33;
        }
        .info {
            background: #e3f2fd;
            color: #1976d2;
            padding: 12px;
            border-radius: 5px;
            margin-top: 20px;
            font-size: 14px;
            border-left: 4px solid #1976d2;
        }
        .security-notice {
            margin-top: 20px;
            padding: 15px;
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            border-radius: 5px;
            font-size: 13px;
            color: #856404;
        }
        .security-notice strong {
            display: block;
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1>🔒 文件管理器</h1>
            <p>请输入密码以继续</p>
        </div>
        
        <?php if ($error): ?>
            <div class="error">
                ❌ <?= e($error) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="password">密码</label>
                <input type="password" id="password" name="password" required autofocus placeholder="请输入管理员密码">
            </div>
            
            <button type="submit" class="btn-login">🔓 登录</button>
        </form>
        
        <div class="info">
            <strong>💡 首次使用提示：</strong>
            默认密码是 <code>password</code><br>
            请在 <code>config.php</code> 中修改密码哈希值
        </div>
        
        <div class="security-notice">
            <strong>⚠️ 安全提醒</strong>
            请务必修改默认密码！使用以下命令生成新密码哈希：<br>
            <code>php -r "echo password_hash('your_password', PASSWORD_DEFAULT);"</code>
        </div>
    </div>
</body>
</html>
