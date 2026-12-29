<?php
// 只在需要时启动会话
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

include_once 'db.php';

class Auth {
    private $conn;
    private $table_name = "users";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    //验证登录

    public function login($username, $password) {
        $query = "SELECT id, username, password, name, role, class_id FROM " . $this->table_name . " WHERE username = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $username);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if(password_verify($password, $row['password'])) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['name'] = $row['name'];
                $_SESSION['role'] = $row['role'];
                $_SESSION['class_id'] = $row['class_id'];
                return true;
            }
        }
        return false;
    }
    
    //注册账号

    public function register($username, $password, $name, $role, $class_id = null) {
        $query = "INSERT INTO " . $this->table_name . " SET username=:username, password=:password, name=:name, role=:role, class_id=:class_id";
        $stmt = $this->conn->prepare($query);

        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt->bindParam(":username", $username);
        $stmt->bindParam(":password", $password_hash);
        $stmt->bindParam(":name", $name);
        $stmt->bindParam(":role", $role);
        $stmt->bindParam(":class_id", $class_id);

        return $stmt->execute();
    }

    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    public function redirect($url) {
        header("Location: $url");
        exit();
    }

    public function logout() {
        session_destroy();
        $this->redirect("login.php");
    }
    
    // 添加获取数据库连接的方法
    public function getConnection() {
        return $this->conn;
    }
}
?>