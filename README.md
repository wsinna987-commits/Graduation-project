# 基于地理位置的班级考勤系统

一个基于 Web 的班级考勤系统：教师在指定地点和时间内发起考勤并生成签到二维码，学生到达考勤范围内后扫码或登录打卡，系统通过浏览器定位校验距离、时间与定位精度，并自动统计班级出勤情况。

> 仓库地址：<https://github.com/wsinna987-commits/Graduation-project>

## 功能特性

### 教师端
- 创建考勤活动：考勤标题、地点名称、目标经纬度、允许打卡半径（米）、开始/结束时间
- 一键获取浏览器当前定位并保存为常用位置，支持常用位置的添加、使用和删除
- 考勤活动列表：显示未开始 / 进行中 / 已结束状态，支持删除活动
- 为考勤活动生成并展示签到二维码（弹窗展示有效期）
- 班级考勤统计：每名学生的已参与次数、总考勤次数和出勤率

### 学生端
- 实时定位并显示与各考勤目标位置的距离
- 对进行中的活动一键打卡；后端校验活动未结束、位于允许半径内且未重复打卡
- 扫码落地页：未登录时自动创建 `studentN` 学生账号并登录，首次使用需填写真实姓名，支持修改密码
- 扫码打卡接口要求浏览器提供定位精度 `accuracy`，且不超过 50 米

## 技术栈

| 类别 | 说明 |
| --- | --- |
| 后端 | 原生 PHP 8.4+，PDO MySQL，Session |
| 数据库 | MySQL 8.0+（`utf8mb4`） |
| 二维码 | Composer 依赖 `endroid/qr-code` ^6.1（需要 `ext-gd`） |
| 前端 | 原生 HTML / CSS / JavaScript，浏览器 Geolocation API |
| 构建 | 无需前端构建步骤，无 Node.js 依赖 |

## 项目结构

```text
attendance_system/
├── login.php                 # 登录页（按角色跳转）
├── logout.php                # 退出登录
├── auth.php                  # Auth：登录、注册、会话与权限
├── db.php                    # 数据库连接配置（本地创建，已被 .gitignore 忽略）
├── attendance.php            # Attendance（考勤业务）与 LocationManager（常用位置）
├── teacher_dashboard.php     # 教师面板
├── student_dashboard.php     # 学生面板
├── checkin_qr.php            # 扫码落地页（自动创建学生账号、填写姓名、定位打卡）
├── checkin_ajax.php          # 学生打卡接口（返回 JSON）
├── generate_qr.php           # 生成签到二维码（返回 base64 JSON）
├── QRService.php             # 带签名 URL 工具类（当前流程未调用）
├── time_debug.php            # 时间调试页
├── css/stu.css               # 学生端样式
├── attendance_system.sql     # 完整数据库结构与演示数据（推荐导入）
├── database.sql              # 早期基础表结构（不完整，见下方说明）
├── db_migrations/            # 数据库增量迁移脚本
├── lib/phpqrcode/            # 旧版二维码库（当前流程未使用）
├── tools/cleanup_qr_cache.php# 清理 qr_cache 中过期的二维码缓存
├── composer.json / composer.lock
├── .gitignore
├── vendor/                   # Composer 依赖（已被忽略，需自行安装）
└── qr_cache/                 # 二维码缓存（已被忽略）
```

## 环境要求

- PHP **8.4 及以上**（`endroid/qr-code` 6.x 要求 PHP >= 8.4），启用 `pdo_mysql`、`gd` 扩展
- MySQL 8.0 及以上（SQL 文件使用 `utf8mb4_0900_ai_ci` 排序规则）
- Composer
- 支持 Geolocation API 的现代浏览器；除 `localhost` 外，浏览器定位要求页面通过 **HTTPS** 访问

## 快速开始

### 1. 获取代码并安装依赖

```bash
git clone https://github.com/wsinna987-commits/Graduation-project.git
cd Graduation-project
composer install
```

`vendor/` 不纳入版本控制，克隆后必须执行 `composer install`。

### 2. 初始化数据库

先创建数据库，再导入完整 SQL 文件（包含表结构、索引和演示数据）：

```sql
CREATE DATABASE attendance_system DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
```

```bash
mysql -u root -p attendance_system < attendance_system.sql
```

也可以通过 phpMyAdmin 导入 `attendance_system.sql`。

> 说明：
> - `database.sql` 是早期的基础表结构，**缺少 `teacher_locations` 表**，也缺少 `attendance_records.position_source` / `beacon_id` / `beacon_rssi` 字段，直接使用会导致当前代码报错或功能缺失；请以 `attendance_system.sql` 为准。
> - `db_migrations/001_add_attendance_fields.sql` 用于给已存在的旧数据库补充 `position_source`、`beacon_id`、`beacon_rssi` 三个字段；导入 `attendance_system.sql` 时已包含这些字段，无需重复执行。
> - SQL 文件中带有历史考勤演示数据，正式使用前请按需清理 `attendance_sessions`、`attendance_records`、`teacher_locations` 及测试账号。

### 3. 创建本地数据库配置 `db.php`

`db.php` 含有数据库密码，已被 `.gitignore` 忽略，不会随仓库分发。请在项目根目录新建 `db.php`：

```php
<?php
date_default_timezone_set('Asia/Shanghai');

class Database
{
    private $host = "127.0.0.1";
    private $db_name = "attendance_system";
    private $username = "root";
    private $password = "your_password";
    public $conn;

    public function getConnection()
    {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password
            );
            $this->conn->exec("set names utf8");
            // 设置 MySQL 会话时区，与 PHP 的 Asia/Shanghai 保持一致
            $this->conn->exec("SET time_zone = '+08:00'");
        } catch (PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }
        return $this->conn;
    }
}
```

### 4. 教师账号与密码

`attendance_system.sql` 中预置了教师账号 `teacher`（姓名“张老师”，`class_id = 1`，班级“21大专网络”），密码以 bcrypt 哈希保存，明文未在项目中记录。如果不知道密码，可生成新哈希后更新数据库：

```bash
php -r "echo password_hash('你的新密码', PASSWORD_DEFAULT), PHP_EOL;"
```

```sql
UPDATE users SET password = '上一步生成的哈希' WHERE username = 'teacher';
```

系统没有公开的教师注册入口。学生账号无需手动创建：学生扫描考勤二维码时，系统会自动创建 `studentN` 账号（随机初始密码会在页面显示一次），学生填写真实姓名后即可打卡，也可在扫码页面修改密码。

### 5. 配置访问地址

- 项目默认部署在 **`/attendance_system/`** 路径下：`teacher_dashboard.php` 中生成二维码的请求地址固定为 `${location.origin}/attendance_system/generate_qr.php`。如果部署在其它路径或域名根目录，需要同步修改该处。
- `generate_qr.php` 中二维码内容硬编码为旧的内网穿透地址（`https://stirlessly-feetless-rasheeda.ngrok-free.dev/attendance_system/checkin_qr.php?session_id=...`）。**部署后必须改成自己的 HTTPS 域名/地址**，否则学生扫码无法访问签到页面。

### 6. 本地运行

在 `attendance_system` 的**上一级目录**启动 PHP 内置服务器（保证 URL 带有 `/attendance_system/` 前缀）：

```bash
php -S localhost:8000
```

然后访问：<http://localhost:8000/attendance_system/login.php>

- `localhost` 可直接使用浏览器定位；手机访问需要 HTTPS（例如使用 ngrok、frp 或 Nginx + HTTPS 反向代理）。
- 手机扫码打卡时，二维码中的地址必须是手机可访问的 HTTPS 地址，并且与站点实际地址一致。

## 使用流程

1. 教师打开 `login.php` 登录，进入教师面板。
2. 在“创建考勤”中填写标题、地点、目标经纬度、允许半径和起止时间。**开始时间必须晚于当前时间且早于结束时间**，否则不会创建成功。可以点击“获取当前位置”自动填入坐标，或从常用位置中选择。
3. 到达开始时间后，活动状态变为“进行中”。在“考勤活动”列表中点击“生成二维码”，让学生扫码。
4. 学生扫码打开 `checkin_qr.php`：未登录时会自动创建并登录学生账号，首次需填写姓名；随后浏览器获取定位并提交到 `checkin_ajax.php`，满足时间、半径和定位精度（≤ 50 米）要求即打卡成功，重复打卡会被拒绝。
5. 教师在“考勤统计”中查看每名学生的出勤次数与出勤率。

## 数据库表

| 表 | 用途 |
| --- | --- |
| `users` | 用户（`student` / `teacher`），含 `class_id` 与 bcrypt 密码 |
| `classes` | 班级及对应教师 |
| `attendance_sessions` | 考勤活动：目标经纬度、允许半径、起止时间、创建者 |
| `attendance_records` | 打卡记录：学生坐标、距离、状态、定位来源与蓝牙信息字段 |
| `teacher_locations` | 教师常用位置 |

## 注意事项

- 请勿将 `db.php`（数据库密码）、`vendor/`、`qr_cache/` 提交到仓库，`.gitignore` 已排除这些内容。
- 数据库密码、教师密码等敏感信息不要写入代码或文档。
- `attendance_records` 中的 `beacon_id`、`beacon_rssi` 字段目前仅保留在表结构中，打卡接口虽接收对应参数，但 `Attendance::checkIn()` 只写入 `position_source`。
- `QRService.php` 与 `lib/phpqrcode/` 为历史遗留代码，当前二维码生成流程使用 Composer 安装的 `endroid/qr-code`。
- `time_debug.php` 为调试页面，生产环境建议删除或限制访问。
- 项目没有自动化测试或构建脚本；修改 PHP 文件后可用 `php -l 文件名.php` 做语法检查。
