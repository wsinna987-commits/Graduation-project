<?php
include_once 'db.php';

class Attendance
{
    private $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // 计算两点间距离(米)
    private function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earth_radius = 6371000; // 地球半径(米)

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $distance = $earth_radius * $c;

        return $distance;
    }


    // 创建考勤活动
    public function createSession($class_id, $title, $location_name, $target_lat, $target_lng, $radius, $start_time, $end_time, $created_by)
    {
        $query = "INSERT INTO attendance_sessions SET class_id=:class_id, title=:title, location_name=:location_name, target_lat=:target_lat, target_lng=:target_lng, radius=:radius, start_time=:start_time, end_time=:end_time, created_by=:created_by";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":class_id", $class_id);
        $stmt->bindParam(":title", $title);
        $stmt->bindParam(":location_name", $location_name);
        $stmt->bindParam(":target_lat", $target_lat);
        $stmt->bindParam(":target_lng", $target_lng);
        $stmt->bindParam(":radius", $radius);
        $stmt->bindParam(":start_time", $start_time);
        $stmt->bindParam(":end_time", $end_time);
        $stmt->bindParam(":created_by", $created_by);

        return $stmt->execute();
    }

    // 获取所有考勤活动
    public function getAllSessions($class_id)
    {
        $query = "SELECT id, class_id, title, location_name, target_lat, target_lng, 
                     radius, start_time, end_time, created_by, created_at,
                     CASE 
                         WHEN NOW() < start_time THEN '未开始'
                         WHEN NOW() > end_time THEN '已结束'
                         ELSE '进行中'
                     END as status
              FROM attendance_sessions 
              WHERE class_id = ? 
              ORDER BY created_at DESC";

        try {
            $stmt = $this->conn->prepare($query);

            if (!$stmt) {
                error_log("SQL准备失败");
                return [];
            }

            $stmt->bindParam(1, $class_id);

            if (!$stmt->execute()) {
                $errorInfo = $stmt->errorInfo();
                error_log("SQL执行失败: " . $errorInfo[2]);
                return [];
            }

            $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // 确保所有字段都是字符串类型
            foreach ($sessions as &$session) {
                foreach ($session as $key => &$value) {
                    if (is_array($value)) {
                        $value = implode(', ', $value);
                    }
                }
                unset($value); // 取消引用
            }
            unset($session); // 取消引用

            return $sessions;

        } catch (PDOException $e) {
            error_log("数据库异常: " . $e->getMessage());
            return [];
        }
    }

    // 获取所有考勤活动（带状态）- 与 getAllSessions 相同，为了兼容性保留
    public function getAllSessionsWithStatus($class_id)
    {
        return $this->getAllSessions($class_id);
    }

    // 获取当前可用的考勤活动
    public function getActiveSessions($class_id)
    {
        $current_time = date('Y-m-d H:i:s');

        // 调试信息
        error_log("查询活跃考勤活动 - 班级ID: $class_id, 当前时间: $current_time");

        $query = "SELECT * FROM attendance_sessions WHERE class_id = ? AND start_time <= ? AND end_time >= ? ORDER BY start_time DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $class_id);
        $stmt->bindParam(2, $current_time);
        $stmt->bindParam(3, $current_time);
        $stmt->execute();

        $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 调试信息
        error_log("找到 " . count($sessions) . " 个活跃考勤活动");
        foreach ($sessions as $session) {
            error_log("活动: " . $session['title'] . ", 开始: " . $session['start_time'] . ", 结束: " . $session['end_time']);
        }

        return $sessions;
    }

    // 学生打卡
    public function checkIn($session_id, $student_id, $student_lat, $student_lng, $accuracy = null, $position_source = null, $beacon_id = null, $beacon_rssi = null)
    {
        // 获取考勤活动信息
        $query = "SELECT * FROM attendance_sessions WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $session_id);
        $stmt->execute();
        $session = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$session) {
            return ["success" => false, "message" => "考勤活动不存在"];
        }

        // 计算距离
        $distance = $this->calculateDistance($student_lat, $student_lng, $session['target_lat'], $session['target_lng']);

        // 判断状态
        $current_time = date('Y-m-d H:i:s');
        $status = 'present';

        if ($current_time > $session['end_time']) {
            return ["success" => false, "message" => "考勤时间已结束"];
        }

        if ($distance > $session['radius']) {
            return ["success" => false, "message" => "不在考勤范围内，距离目标位置" . round($distance) . "米"];
        }

        // 检查是否已打卡
        $check_query = "SELECT id FROM attendance_records WHERE session_id = ? AND student_id = ?";
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bindParam(1, $session_id);
        $check_stmt->bindParam(2, $student_id);
        $check_stmt->execute();

        if ($check_stmt->rowCount() > 0) {
            return ["success" => false, "message" => "您已打卡，请勿重复操作"];
        }

        // 记录考勤（包含定位来源和蓝牙信息）
        $insert_query = "INSERT INTO attendance_records SET session_id=:session_id, student_id=:student_id, check_in_time=:check_in_time, student_lat=:student_lat, student_lng=:student_lng, distance=:distance, status=:status, position_source=:position_source";
        $insert_stmt = $this->conn->prepare($insert_query);

        $insert_stmt->bindParam(":session_id", $session_id);
        $insert_stmt->bindParam(":student_id", $student_id);
        $insert_stmt->bindParam(":check_in_time", $current_time);
        $insert_stmt->bindParam(":student_lat", $student_lat);
        $insert_stmt->bindParam(":student_lng", $student_lng);
        $insert_stmt->bindParam(":distance", $distance);
        $insert_stmt->bindParam(":status", $status);
        $insert_stmt->bindParam(":position_source", $position_source);

        if ($insert_stmt->execute()) {
            return ["success" => true, "message" => "打卡成功！距离目标位置" . round($distance) . "米"];
        }

        return ["success" => false, "message" => "打卡失败，请重试"];
    }

    // 获取考勤统计
    public function getAttendanceStats($class_id, $session_id = null)
    {
        if ($session_id) {
            // 单次考勤统计
            $query = "SELECT u.name, 
                             CASE WHEN ar.id IS NOT NULL THEN 'present' ELSE 'absent' END as status,
                             ar.check_in_time,
                             ar.distance
                      FROM users u 
                      LEFT JOIN attendance_records ar ON u.id = ar.student_id AND ar.session_id = ?
                      WHERE u.class_id = ? AND u.role = 'student'";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(1, $session_id);
            $stmt->bindParam(2, $class_id);
        } else {
            // 总体考勤统计
            $query = "SELECT u.id, u.name,
                             COUNT(ar.id) as total_attended,
                             (SELECT COUNT(*) FROM attendance_sessions WHERE class_id = ?) as total_sessions
                      FROM users u 
                      LEFT JOIN attendance_records ar ON u.id = ar.student_id
                      WHERE u.class_id = ? AND u.role = 'student'
                      GROUP BY u.id, u.name";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(1, $class_id);
            $stmt->bindParam(2, $class_id);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 获取单个考勤活动的状态
    public function getSessionStatus($session)
    {
        $current_time = time();
        $start_time = strtotime($session['start_time']);
        $end_time = strtotime($session['end_time']);

        if ($current_time < $start_time) {
            return '未开始';
        } elseif ($current_time > $end_time) {
            return '已结束';
        } else {
            return '进行中';
        }
    }

    //删除考勤活动
    public function delectSession($sessionId)
    {
        try {
            $query = "DELETE FROM attendance_sessions WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(1, $sessionId);
            // $stmt->bindParam(2, $created_by);

            return $stmt->execute();
        } catch (Exception $e) {
            $this->conn->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function updateSession($sessionId, $title, $location_name, $target_lat, $target_lng, $radius, $start_time, $end_time)
    {
        $query = "UPDATE attendance_sessions SET title=:title, location_name=:location_name, target_lat=:target_lat, target_lng=:target_lng, radius=:radius, start_time=:start_time, end_time=:end_time WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":title", $title);
        $stmt->bindParam(":location_name", $location_name);
        $stmt->bindParam(":target_lat", $target_lat);
        $stmt->bindParam(":target_lng", $target_lng);
        $stmt->bindParam(":radius", $radius);
        $stmt->bindParam(":start_time", $start_time);
        $stmt->bindParam(":end_time", $end_time);
        $stmt->bindParam(":id", $sessionId);

        return $stmt->execute();
    }

    // 检查会话是否活跃
    private function isSessionActive($session)
    {
        $current_time = time();
        $start_time = strtotime($session['start_time']);
        $end_time = strtotime($session['end_time']);

        return ($current_time >= $start_time && $current_time <= $end_time);
    }

    // 获取数据库连接
    public function getConnection()
    {
        return $this->conn;
    }

    // 在attendance.php中添加公共距离计算方法
    public function calculateDistancePublic($lat1, $lon1, $lat2, $lon2)
    {
        return $this->calculateDistance($lat1, $lon1, $lat2, $lon2);
    }
}


/**
 * 常用位置管理类
 */
class LocationManager
{
    private $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * 添加常用位置
     */
    public function addLocation($teacher_id, $name, $latitude, $longitude, $description = '')
    {
        $query = "INSERT INTO teacher_locations SET teacher_id=:teacher_id, name=:name, latitude=:latitude, longitude=:longitude, description=:description";
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":teacher_id", $teacher_id);
        $stmt->bindParam(":name", $name);
        $stmt->bindParam(":latitude", $latitude);
        $stmt->bindParam(":longitude", $longitude);
        $stmt->bindParam(":description", $description);

        return $stmt->execute();
    }

    /**
     * 获取教师的常用位置
     */
    public function getTeacherLocations($teacher_id)
    {
        $query = "SELECT * FROM teacher_locations WHERE teacher_id = ? ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $teacher_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * 删除常用位置
     */
    public function deleteLocation($location_id, $teacher_id)
    {
        $query = "DELETE FROM teacher_locations WHERE id = ? AND teacher_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $location_id);
        $stmt->bindParam(2, $teacher_id);

        return $stmt->execute();
    }

    /**
     * 更新常用位置
     */
    public function updateLocation($location_id, $teacher_id, $name, $latitude, $longitude, $description = '')
    {
        $query = "UPDATE teacher_locations SET name=:name, latitude=:latitude, longitude=:longitude, description=:description WHERE id=:id AND teacher_id=:teacher_id";
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":id", $location_id);
        $stmt->bindParam(":teacher_id", $teacher_id);
        $stmt->bindParam(":name", $name);
        $stmt->bindParam(":latitude", $latitude);
        $stmt->bindParam(":longitude", $longitude);
        $stmt->bindParam(":description", $description);

        return $stmt->execute();
    }
}
?>