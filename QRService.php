<?php
namespace App\Services;

class QRService
{
    private string $secretKey;
    private string $baseUrl;

    public function __construct(string $secretKey, string $baseUrl)
    {
        $this->secretKey = $secretKey;
        $this->baseUrl   = rtrim($baseUrl, '/');
    }

    /**
     * 生成带签名的签到 URL
     */
    public function generateSignedQrUrl(int $activityId): string
    {
        $timestamp = time();
        $signature = $this->generateSignature($activityId, $timestamp);

        return $this->baseUrl . "/attendance.php?aid={$activityId}&t={$timestamp}&sig={$signature}";
    }

    /**
     * 根据 activity_id + 时间戳生成签名
     */
    private function generateSignature(int $activityId, int $timestamp): string
    {
        $data = "{$activityId}|{$timestamp}|{$this->secretKey}";
        return hash('sha256', $data);
    }

    /**
     * 验证签名是否有效
     */
    public function verifySignature(int $activityId, int $timestamp, string $signature): bool
    {
        $expected = $this->generateSignature($activityId, $timestamp);
        return hash_equals($expected, $signature);
    }
}
