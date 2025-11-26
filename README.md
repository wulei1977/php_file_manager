# 📁 PHP 文件管理器

一个功能强大、界面友好的 Web 文件管理系统，使用纯 PHP 开发，无需数据库，开箱即用。支持文件的上传、下载、编辑、预览、移动等完整操作。

## ✨ 核心功能

### � 文文件浏览与导航
- **目录浏览**：清晰的文件列表，区分文件夹和文件
- **面包屑导航**：快速跳转到任意父级目录
- **文件图标**：根据文件类型显示对应的 Emoji 图标
- **文件信息**：显示文件大小、修改时间等详细信息
- **智能排序**：文件夹优先，按名称排序

### 📤 文件上传
- **多文件上传**：支持同时选择多个文件上传
- **大文件支持**：默认支持最大 100MB 文件上传
- **智能重命名**：自动处理重名文件（添加序号）
- **前端验证**：上传前检查文件大小，避免无效请求
- **详细反馈**：显示上传成功/失败的文件列表和错误原因
- **实时限制提示**：显示当前服务器的上传大小限制

### 🗂️ 文件操作
- **创建文件夹**：快速创建新目录
- **删除文件/文件夹**：支持删除确认提示
- **移动文件**：通过可视化界面选择目标文件夹移动文件
- **文件下载**：一键下载任意文件
- **操作提示**：鼠标悬停显示按钮功能说明

### ✏️ 在线编辑器
- **文本编辑**：支持在线编辑 txt, php, html, css, js, json, xml 等文本文件
- **语法高亮**：代码编辑器支持语法高亮
- **快捷保存**：支持 Ctrl+S / Cmd+S 快捷键保存
- **未保存提醒**：离开页面前提示保存更改
- **实时反馈**：保存成功/失败即时提示

### �️ 媒体体查看器
- **图片预览**：支持 jpg, jpeg, png, gif, svg, bmp, webp 等格式
- **视频播放**：支持 mp4, avi, mov, wmv, webm, mkv 等格式
  - 支持进度条拖动
  - 支持暂停/播放
  - 支持音量控制
  - 支持全屏播放
- **音频播放**：支持 mp3, wav, ogg, aac, flac, m4a 等格式
- **文件信息**：显示文件详细信息和修改时间

### 📝 Markdown 渲染器
- **实时渲染**：将 Markdown 文件渲染为 HTML 显示
- **GitHub 风格**：使用 GitHub Markdown CSS 样式
- **代码高亮**：支持多种编程语言的语法高亮
- **双视图模式**：可在渲染视图和源码视图之间切换
- **快捷操作**：支持编辑、下载等操作

## 📦 项目结构

```
php_file_manager/
├── config.php          # 🔒 核心配置和安全函数
├── login.php           # 🔒 登录页面
├── logout.php          # 🔒 退出登录
├── index.php           # 主界面 - 文件列表和导航
├── upload.php          # 文件上传处理和验证
├── actions.php         # 文件操作（删除、创建、移动）
├── editor.php          # 文本文件在线编辑器
├── viewer.php          # 图片/视频/音频查看器
├── markdown_viewer.php # Markdown 文件渲染器
├── serve_file.php      # 文件服务（支持 Range 请求）
├── get_folders.php     # 获取文件夹列表 API
├── .htaccess           # Apache 配置和安全规则
├── logs/               # 📝 操作日志目录
├── uploads/            # 📤 文件上传目录
├── js/                 # 前端资源
├── README.md           # 项目说明文档
├── SECURITY_AUDIT.md   # 🔒 安全审计报告
└── SECURITY_FIXES.md   # 🔒 安全修复说明
```

## 🎯 技术特点

- **纯 PHP 实现**：无需数据库，部署简单
- **响应式设计**：适配桌面和移动设备
- **🔒 安全加固**：
  - 身份验证系统
  - 路径遍历防护
  - CSRF 保护
  - 文件类型白名单
  - 操作日志记录
  - 会话安全
- **Range 请求支持**：视频/音频支持分段加载和进度拖动
- **现代化界面**：使用 Emoji 图标和清爽的 UI 设计
- **友好的用户体验**：操作提示、确认对话框、悬浮提示

## 🚀 快速开始

### 环境要求

- PHP 7.0 或更高版本
- Web 服务器（Apache/Nginx）或 PHP 内置服务器
- 文件读写权限
- PHP 扩展（推荐）：
  - `fileinfo` - 用于 MIME 类型检测（如未启用会使用备用方案）
  - `session` - 会话管理（通常默认启用）

### 安装部署

#### 方法 1：使用 PHP 内置服务器（推荐用于开发/测试）

1. 下载项目到本地目录
2. 在项目根目录打开终端
3. **首次使用必须修改密码**：
   ```bash
   # 生成新密码哈希
   php -r "echo password_hash('your_new_password', PASSWORD_DEFAULT);"
   
   # 将生成的哈希值替换到 config.php 中的 ADMIN_PASSWORD_HASH
   ```

4. 运行以下命令：
   ```bash
   # 基础启动（默认上传限制）
   php -S localhost:8000

   # 支持大文件上传（推荐）
   php -S localhost:8000 -d upload_max_filesize=100M -d post_max_size=100M
   ```

5. 在浏览器中访问：`http://localhost:8000/login.php`
6. 使用密码登录（默认密码: `password`，**请立即修改！**)

#### 方法 2：部署到 Apache 服务器

1. 将项目文件上传到 Web 服务器目录（如 `/var/www/html/filemanager`）

2. **修改管理员密码**（重要！）：
   ```bash
   php -r "echo password_hash('your_new_password', PASSWORD_DEFAULT);"
   # 将生成的哈希值替换到 config.php 中
   ```

3. 设置目录权限：
   ```bash
   chmod -R 755 /var/www/html/filemanager
   chmod 644 /var/www/html/filemanager/*.php
   
   # 创建日志和上传目录
   mkdir /var/www/html/filemanager/logs
   mkdir /var/www/html/filemanager/uploads
   chmod 755 /var/www/html/filemanager/logs
   chmod 755 /var/www/html/filemanager/uploads
   ```

4. 确保 Apache 允许 `.htaccess`：
   ```apache
   <Directory /var/www/html/filemanager>
       AllowOverride All
   </Directory>
   ```

5. 访问：`http://your-domain.com/filemanager/login.php`

#### 方法 3：部署到 Nginx 服务器

1. 上传项目文件到服务器
2. 配置 Nginx：

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/html/filemanager;
    index index.php;

    # 增加上传大小限制
    client_max_body_size 100M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
        
        # PHP 上传配置
        fastcgi_param PHP_VALUE "upload_max_filesize=100M \n post_max_size=100M";
    }
}
```

3. 重启 Nginx：`sudo systemctl restart nginx`

### 大文件上传配置

如果需要上传更大的文件，可以通过以下方式调整：

#### 选项 1：修改 .htaccess（Apache）
项目已包含 `.htaccess` 文件，默认支持 100MB。如需调整：

```apache
php_value upload_max_filesize 500M
php_value post_max_size 500M
php_value max_execution_time 600
php_value memory_limit 512M
```

#### 选项 2：修改 php.ini（全局配置）

找到 `php.ini` 文件并修改：

```ini
upload_max_filesize = 100M
post_max_size = 100M
max_execution_time = 300
max_input_time = 300
memory_limit = 256M
```

修改后重启 Web 服务器。

#### 选项 3：启动时指定参数（PHP 内置服务器）

```bash
php -S localhost:8000 \
  -d upload_max_filesize=500M \
  -d post_max_size=500M \
  -d max_execution_time=600 \
  -d memory_limit=512M
```

## 📖 使用说明

### 首次登录

1. 访问 `login.php`
2. 输入密码（默认: `password`）
3. **立即修改密码**（在 `config.php` 中）

### 基本操作

1. **浏览文件**
   - 点击文件夹名称进入子目录
   - 点击面包屑导航快速返回上级目录
   - 点击文件名预览或编辑文件

2. **上传文件**
   - 点击"选择文件"按钮选择一个或多个文件
   - 点击"📤 上传文件"按钮开始上传
   - 系统会自动检查文件大小并显示结果

3. **创建文件夹**
   - 在输入框中输入文件夹名称
   - 点击"📁 创建文件夹"按钮

4. **移动文件**
   - 点击文件旁边的"📦"按钮
   - 在弹出的对话框中选择目标文件夹
   - 点击"确认移动"

5. **下载文件**
   - 点击文件旁边的"⬇️"按钮直接下载

6. **删除文件**
   - 点击文件旁边的"🗑️"按钮
   - 确认删除操作

7. **编辑文本文件**
   - 点击文本文件名称打开编辑器
   - 修改内容后点击"💾 保存"或按 Ctrl+S

8. **查看媒体文件**
   - 点击图片/视频/音频文件名称打开查看器
   - 视频支持播放控制和进度拖动

9. **查看 Markdown 文件**
   - 点击 .md 文件打开 Markdown 查看器
   - 可在渲染视图和源码视图之间切换

### 快捷键

- **Ctrl+S / Cmd+S**：在编辑器中保存文件
- **ESC**：关闭移动文件对话框

### 支持的文件类型

- **文本编辑**：txt, php, html, css, js, json, xml
- **Markdown**：md, markdown
- **图片**：jpg, jpeg, png, gif, svg, bmp, webp
- **视频**：mp4, avi, mov, wmv, webm, mkv, flv
- **音频**：mp3, wav, ogg, aac, flac, m4a
- **压缩包**：zip, rar（仅显示，不支持在线解压）
- **文档**：pdf（仅显示，不支持在线预览）

## 🔒 安全特性

### ✅ 已实施的安全措施

v2.0.0 版本已经实施了完整的安全加固：

1. **✅ 身份验证系统**
   - 登录/登出功能
   - 密码哈希存储
   - 会话管理
   - 会话固定攻击防护

2. **✅ 路径遍历防护**
   - 所有路径都经过验证
   - 限制访问范围在项目目录内
   - 禁止 `../` 等路径遍历

3. **✅ 文件上传安全**
   - 文件类型白名单
   - MIME 类型验证
   - 自动安全重命名
   - 文件权限控制（0644）

4. **✅ CSRF 防护**
   - 所有表单包含 CSRF Token
   - 所有 POST 请求验证 Token

5. **✅ 操作日志**
   - 记录所有重要操作
   - 包含用户、IP、时间戳

6. **✅ 文件类型限制**
   - 只允许安全的文件类型
   - 可编辑文件类型限制

7. **✅ 会话安全**
   - HttpOnly Cookie
   - SameSite=Strict
   - 严格会话模式

### 🔐 安全配置

#### 修改管理员密码（必须！）

```bash
# 1. 生成新密码哈希
php -r "echo password_hash('your_new_password', PASSWORD_DEFAULT);"

# 2. 编辑 config.php，替换 ADMIN_PASSWORD_HASH 的值
```

#### 查看操作日志

```bash
tail -f logs/actions.log
```

#### 允许的文件类型

在 `config.php` 中配置：
- `ALLOWED_EXTENSIONS` - 允许上传的文件扩展名
- `ALLOWED_MIME_TYPES` - 允许的 MIME 类型
- `EDITABLE_EXTENSIONS` - 允许编辑的文件类型

### ⚠️ 生产环境建议

1. **必须修改默认密码**
2. **使用 HTTPS**
3. **定期查看日志**
4. **定期备份数据**
5. **限制 IP 访问**（如果可能）
6. **定期更新 PHP 版本**
7. **使用防火墙保护**

详细安全说明请查看：
- `SECURITY_AUDIT.md` - 安全审计报告
- `SECURITY_FIXES.md` - 安全修复说明

## 🛠️ 故障排除

### 上传文件失败

1. 检查 PHP 配置的上传限制
2. 确保目标目录有写入权限
3. 查看浏览器控制台的错误信息
4. 检查服务器磁盘空间

### 视频无法播放

1. 确保浏览器支持该视频格式
2. 检查 `serve_file.php` 是否正常工作
3. 查看浏览器控制台的网络请求
4. 尝试使用 MP4 格式（兼容性最好）

### 文件移动失败

1. 确保目标目录存在且可写
2. 检查文件名是否冲突
3. 确认有足够的磁盘空间

### 权限问题

```bash
# Linux/Mac 设置目录权限
chmod -R 755 /path/to/filemanager
chown -R www-data:www-data /path/to/filemanager

# 或者
chmod -R 777 /path/to/filemanager  # 仅用于测试，不推荐生产环境
```

## 🌐 浏览器兼容性

- ✅ Chrome 90+
- ✅ Firefox 88+
- ✅ Safari 14+
- ✅ Edge 90+
- ✅ 支持 HTML5 的现代浏览器

## 📝 更新日志

### v2.0.0 (安全加固版本 - 当前版本)

**🔒 安全修复**:
- ✅ 修复路径遍历漏洞
- ✅ 添加身份验证系统
- ✅ 修复任意文件上传漏洞
- ✅ 添加 CSRF 保护
- ✅ 文件类型白名单验证
- ✅ 安全的文件命名
- ✅ 操作日志记录
- ✅ 会话安全加固

**🆕 新增功能**:
- ✅ 登录/登出系统
- ✅ 操作日志记录
- ✅ 文件自动备份
- ✅ 安全配置文件

**📖 详细说明**: 查看 `SECURITY_FIXES.md`

### v1.0.0 (初始版本)

- ✅ 文件浏览和导航
- ✅ 多文件上传（支持大文件）
- ✅ 文件移动功能
- ✅ 在线文本编辑器
- ✅ 图片/视频/音频查看器
- ✅ Markdown 渲染器
- ✅ 文件下载和删除
- ✅ 创建文件夹
- ✅ 操作提示和悬浮提示
- ✅ Range 请求支持（视频流）

⚠️ **注意**: v1.0.0 存在严重安全漏洞，请升级到 v2.0.0

## 📄 许可证

本项目仅供学习和研究使用。使用本项目造成的任何后果由使用者自行承担。

## 🤝 贡献

欢迎提交 Issue 和 Pull Request！

## 📧 联系方式

如有问题或建议，欢迎通过 Issue 反馈。

---

## 🎉 v2.0.0 现在可以安全部署！

v2.0.0 版本已经修复了所有严重安全漏洞，可以安全地部署到生产环境。

**但请务必**：
1. ✅ 修改默认密码
2. ✅ 使用 HTTPS
3. ✅ 定期查看日志
4. ✅ 定期备份数据

详细信息请查看 `SECURITY_FIXES.md`