<?php

return [

    /*
    | อัปโหลดวิดีโอตรงจากเบราว์เซอร์ขึ้น R2 แบบ multipart (ไม่ผ่าน PHP)
    | R2 กำหนดให้ทุก part ยกเว้น part สุดท้ายมีขนาดเท่ากัน และไม่เกิน 10,000 part
    */
    'video_max_mb' => (int) env('MEDIA_VIDEO_MAX_MB', 5120),

    'video_part_mb' => (int) env('MEDIA_VIDEO_PART_MB', 32),

    // ขนาดสูงสุดต่อคำขอตอนสตรีมวิดีโอให้นักเรียน เล็กไปตัวเล่นต้องรอคำขอใหม่บ่อยจนกระตุก
    'video_stream_chunk_mb' => (int) env('MEDIA_VIDEO_STREAM_CHUNK_MB', 8),

    // ส่งวิดีโอผ่าน Cloudflare Worker แทน Laravel (cloudflare/video-worker) เว้นว่างไว้ = ส่งผ่าน Laravel
    'video_worker' => [
        'url' => env('VIDEO_WORKER_URL'),
        'secret' => env('VIDEO_WORKER_SECRET'),
    ],

    // เอกสารบทเรียน (PDF, Office, zip ฯลฯ) อัปโหลดตรงขึ้น R2 แบบเดียวกับวิดีโอ
    'document_max_mb' => (int) env('MEDIA_DOCUMENT_MAX_MB', 500),

    'video_upload_ttl_hours' => (int) env('MEDIA_VIDEO_UPLOAD_TTL_HOURS', 24),

];
