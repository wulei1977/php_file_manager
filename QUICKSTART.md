# 🚀 快速开始指南

## 5 分钟快速部署

### 步骤 1: 修改密码（必须！）

```bash
# 生成新密码哈希
php -r "echo password_hash('your_new_password', PASSWORD_DEFAULT);"
```

复制输出的哈希值，编辑 `config.php`，找到这一行：
```php
define('ADMIN_PASSWORD_HASH', '这里替换为你的哈希值');
```

### 步骤 2: 启动服务器

```bash
# 开发环境
php -S localhost:8000 -d upload_max_filesize=100M -d post_max_size=100M
```

### 步骤 3: 登录

1. 打开浏览器访问：`http://localhost:8000/login.php`
2. 输入你设置的密码
3. 开始使用！

---

## 生产环境部署

### Apache

```bash
# 1. 上传文件到服务器
scp -r * user@server:/var/www/html/filemanager/

# 2. 设置权限
ssh user@server
cd /var/www/html/filemanager
chmod 755 .
chmod 644 *.php
mkdir logs uploads
chmod 755 logs uploads

# 3. 修改密码（参考步骤 1）

# 4. 访问
# https://your-domain.com/filemanager/login.php
```

### Nginx

在 Nginx 配置中添加：

```nginx
location /filemanager {
    index login.php;
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
    }
    
    # 禁止访问敏感文件
    location ~ ^/filemanager/(config\.php|SECURITY_AUDIT\.md|logs/) {
        deny all;
    }
}
```

---

## 常见问题

### Q: 忘记密码怎么办？

A: 重新生成密码哈希并替换 `config.php` 中的值。

### Q: 如何允许更多文件类型？

A: 编辑 `config.php` 中的 `ALLOWED_EXTENSIONS` 和 `ALLOWED_MIME_TYPES`。

### Q: 如何查看操作日志？

A: 查看 `logs/actions.log` 文件。

### Q: 上传文件失败？

A: 检查：
1. 文件类型是否在白名单中
2. 文件大小是否超过限制
3. `uploads` 目录权限是否正确

---

## 安全检查清单

- [ ] 已修改默认密码
- [ ] 已设置正确的文件权限
- [ ] 已启用 HTTPS（生产环境）
- [ ] 已测试登录功能
- [ ] 已测试文件上传
- [ ] 已查看日志文件

---

## 下一步

- 📖 阅读完整文档：`README.md`
- 🔒 了解安全特性：`SECURITY_FIXES.md`
- 🛡️ 查看安全审计：`SECURITY_AUDIT.md`

---

**祝使用愉快！** 🎉
