<?php

namespace App\Support;

/**
 * ลิงก์วิดีโอที่ส่งจาก R2 ผ่าน Cloudflare Worker (cloudflare/video-worker) โดยไม่ผ่าน Laravel
 * ผู้เรียกต้องตรวจสิทธิ์ดูก่อนสร้างลิงก์ Worker ตรวจเฉพาะ token และเวลาหมดอายุ
 */
class VideoWorkerUrl
{
    private const CONTEXT = 'cct-video-v1';

    /**
     * null = ยังไม่ได้เปิดใช้ Worker หรือไฟล์ไม่ได้อยู่บน R2 ให้ใช้ลิงก์สตรีมของ Laravel แทน
     */
    public static function make(string $key, int $minutes): ?string
    {
        $base = rtrim((string) config('media.video_worker.url'), '/');
        $secret = (string) config('media.video_worker.secret');

        if ($base === '' || strlen($secret) < 32 || MediaStorage::disk() !== 'r2') {
            return null;
        }

        if ($key === '' || str_starts_with($key, 'http://') || str_starts_with($key, 'https://')) {
            return null;
        }

        return $base.'/v/'.self::token($key, now()->addMinutes($minutes)->getTimestamp(), $secret);
    }

    private static function token(string $key, int $expires, string $secret): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt(
            json_encode(['k' => $key, 'e' => $expires], JSON_THROW_ON_ERROR),
            'aes-256-gcm',
            hash('sha256', $secret, true),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            self::CONTEXT,
        );

        return rtrim(strtr(base64_encode($iv.$cipher.$tag), '+/', '-_'), '=');
    }
}
