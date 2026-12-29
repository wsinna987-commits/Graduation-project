<?php
// 设置时区为北京时间
date_default_timezone_set('Asia/Shanghai');

class Database {
    private $host = "172.17.0.3";
    private $db_name = "attendance_system";
    private $username = "root";
    private $password = "123456";
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->exec("set names utf8");
            
            // 设置MySQL会话时区
            $this->conn->exec("SET time_zone = '+08:00'");
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }
        return $this->conn;
    }
}
?>