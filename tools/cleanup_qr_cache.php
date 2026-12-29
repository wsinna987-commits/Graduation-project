<?php
// 清理 qr_cache 中过期或多余的缓存文件
// 可以通过 cron 定期执行此脚本

$cacheDir = __DIR__ . '/../qr_cache';
if (!is_dir($cacheDir)) exit("qr_cache not found\n");

$files = glob($cacheDir . '/session_*_*.png');
$now = time();
$deleted = 0;
foreach ($files as $f) {
    // 文件名格式: session_<id>_<end_ts>.png
    $bn = basename($f);
    if (preg_match('/^session_\d+_(\d+)\.png$/', $bn, $m)) {
        $end_ts = intval($m[1]);
        if ($end_ts < $now) {
            @unlink($f);
            $deleted++;
        }
    } else {
        // 非标准文件名，删除以防堆积
        @unlink($f);
        $deleted++;
    }
}

echo "Cleanup done. Deleted: $deleted\n";

?>