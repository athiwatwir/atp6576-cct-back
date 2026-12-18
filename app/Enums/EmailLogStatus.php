<?php

namespace App\Enums;

enum EmailLogStatus: string
{
    case Queued = 'queued';
    case Sent = 'sent';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'รอส่ง / ในคิว',
            self::Sent => 'ส่งสำเร็จ',
            self::Failed => 'ส่งไม่สำเร็จ',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Queued => 'warning',
            self::Sent => 'success',
            self::Failed => 'error',
        };
    }
}
