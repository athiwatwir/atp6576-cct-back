<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Video;
use App\Support\MediaStorage;
use App\Support\PreviewVideo;
use App\Support\VideoAccess;
use Aws\Exception\AwsException;
use Aws\S3\S3ClientInterface;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * ส่งวิดีโอบทเรียนผ่าน Laravel แทนลิงก์ R2 ตรง
 * - ลิงก์ลงลายเซ็นและหมดอายุ (middleware `signed`)
 * - ตรวจสิทธิ์ดูทุกคำขอ
 * - รับเฉพาะคำขอจากแท็ก <video> (Sec-Fetch-Dest: video) เปิดลิงก์ในแท็บหรือดาวน์โหลดตรงจะถูกปฏิเสธ
 * - ส่งเป็นช่วงไม่เกิน config media.video_stream_chunk_mb ต่อคำขอ ไม่ส่งไฟล์ทั้งก้อน
 */
class VideoStreamController extends Controller
{
    public function show(Request $request, Video $video): Response
    {
        $this->assertPlayerRequest($request);

        $userId = (int) $request->query('u') ?: null;

        $course = Course::query()
            ->learnableBy($userId)
            ->find((int) $request->query('c'));

        if (! $course || ! VideoAccess::belongsToCourse($course, $video)) {
            abort(404);
        }

        if (! VideoAccess::canWatch($userId, $course, $video)) {
            abort(403);
        }

        return $this->stream($request, (string) $video->storage_key);
    }

    /**
     * วิดีโอแนะนำคอร์ส / หลักสูตร / ข้อสอบ — ดูได้โดยไม่ต้องซื้อ
     */
    public function preview(Request $request, Video $video): Response
    {
        $this->assertPlayerRequest($request);

        $type = (string) $request->query('type');
        $entityId = (int) $request->query('e');
        $owner = PreviewVideo::resolveOwner($type, $entityId);

        if (! $owner || ! PreviewVideo::owns($owner, $video)) {
            abort(404);
        }

        return $this->stream($request, (string) $video->storage_key);
    }

    private function stream(Request $request, string $key): Response
    {
        if ($key === '' || str_starts_with($key, 'http://') || str_starts_with($key, 'https://')) {
            abort(404);
        }

        if (MediaStorage::disk() !== 'r2' && Storage::disk('public')->exists($key)) {
            return $this->localResponse($request, Storage::disk('public')->path($key));
        }

        return $this->r2Response($request, $key);
    }

    private function assertPlayerRequest(Request $request): void
    {
        $dest = strtolower((string) $request->headers->get('Sec-Fetch-Dest', ''));

        if ($dest !== '') {
            if ($dest !== 'video' && $dest !== 'audio') {
                abort(403);
            }

            return;
        }

        // เบราว์เซอร์รุ่นเก่าที่ไม่ส่ง Sec-Fetch-Dest ต้องมาจากหน้าเว็บนักเรียน
        $referer = (string) $request->headers->get('Referer', '');
        $allowed = array_filter([
            config('services.storefront.app_url'),
            config('services.storefront.frontend_url'),
        ]);

        foreach ($allowed as $origin) {
            if (str_starts_with($referer, rtrim((string) $origin, '/').'/')) {
                return;
            }
        }

        abort(403);
    }

    /**
     * @return array{0: int, 1: int}|null
     */
    private function range(Request $request, int $size): ?array
    {
        $header = (string) $request->headers->get('Range', '');
        if (! preg_match('/^bytes=(\d*)-(\d*)$/', trim($header), $match)) {
            return null;
        }

        if ($match[1] === '' && $match[2] === '') {
            return null;
        }

        if ($match[1] === '') {
            $start = max(0, $size - (int) $match[2]);
            $end = $size - 1;
        } else {
            $start = (int) $match[1];
            $end = $match[2] === '' ? $size - 1 : min((int) $match[2], $size - 1);
        }

        if ($start >= $size || $start > $end) {
            return null;
        }

        return [$start, min($end, $start + $this->chunkBytes() - 1)];
    }

    /**
     * @return array<string, string>
     */
    private function headers(string $type, int $start, int $end, int $size): array
    {
        return [
            'Content-Type' => $type,
            'Content-Length' => (string) ($end - $start + 1),
            'Content-Range' => "bytes {$start}-{$end}/{$size}",
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Cross-Origin-Resource-Policy' => 'cross-origin',
        ];
    }

    private function r2Response(Request $request, string $key): Response
    {
        /** @var AwsS3V3Adapter $disk */
        $disk = Storage::disk('r2');
        $client = $disk->getClient();
        $bucket = (string) config('filesystems.disks.r2.bucket');

        $requested = $this->r2Range($request);

        // ปลายไฟล์ที่ขอเกินขนาดช่วง ต้องรู้ขนาดไฟล์ก่อนจึงคำนวณจุดเริ่มได้ (ตัวเล่นแทบไม่ขอแบบนี้)
        if ($requested === null) {
            $size = $this->r2Size($client, $bucket, $key);
            $range = $this->range($request, $size);

            if ($range === null) {
                return $this->unsatisfiable($size);
            }

            $requested = "bytes={$range[0]}-{$range[1]}";
        }

        try {
            // ขนาดไฟล์อยู่ใน Content-Range ของคำตอบแล้ว จึงไม่ต้องเรียก HEAD ก่อนทุกช่วง
            // stream = ส่งต่อทันทีที่ R2 เริ่มตอบ ไม่รอให้ SDK โหลดครบทั้งช่วง
            $object = $client->getObject([
                'Bucket' => $bucket,
                'Key' => $key,
                'Range' => $requested,
                '@http' => ['stream' => true, 'connect_timeout' => 5, 'read_timeout' => 20],
            ]);
        } catch (AwsException $exception) {
            if ($exception->getStatusCode() === 416) {
                return $this->unsatisfiable($this->r2Size($client, $bucket, $key));
            }

            if ($exception->getStatusCode() !== 404) {
                report($exception);
            }

            abort($exception->getStatusCode() === 404 ? 404 : 502);
        }

        if (! preg_match('/^bytes (\d+)-(\d+)\/(\d+)$/', (string) $object['ContentRange'], $match)) {
            abort(502);
        }

        $body = $object['Body'];
        $type = (string) ($object['ContentType'] ?: 'video/mp4');

        return new StreamedResponse(function () use ($body) {
            try {
                while (! $body->eof()) {
                    $chunk = $body->read(64 * 1024);
                    if ($chunk === '') {
                        break;
                    }
                    echo $chunk;
                    flush();
                }
            } finally {
                $body->close();
            }
        }, 206, $this->headers($type, (int) $match[1], (int) $match[2], (int) $match[3]));
    }

    /**
     * ช่วงที่ส่งให้ R2 ได้เลยโดยไม่ต้องรู้ขนาดไฟล์ (R2 ตัดปลายที่เกินไฟล์ให้เอง) null = ต้องรู้ขนาดก่อนหรือ header ไม่ถูกต้อง
     */
    private function r2Range(Request $request): ?string
    {
        $header = trim((string) $request->headers->get('Range', ''));
        if (! preg_match('/^bytes=(\d*)-(\d*)$/', $header, $match)) {
            return null;
        }

        [, $from, $to] = $match;

        if ($from === '') {
            return (int) $to > 0 && (int) $to <= $this->chunkBytes() ? "bytes=-{$to}" : null;
        }

        $start = (int) $from;
        $end = $start + $this->chunkBytes() - 1;

        if ($to !== '') {
            if ((int) $to < $start) {
                return null;
            }
            $end = min($end, (int) $to);
        }

        return "bytes={$start}-{$end}";
    }

    private function r2Size(S3ClientInterface $client, string $bucket, string $key): int
    {
        try {
            return (int) $client->headObject(['Bucket' => $bucket, 'Key' => $key])['ContentLength'];
        } catch (\Throwable) {
            abort(404);
        }
    }

    private function unsatisfiable(int $size): Response
    {
        return response('', 416, ['Content-Range' => "bytes */{$size}", 'Accept-Ranges' => 'bytes']);
    }

    private function chunkBytes(): int
    {
        return max(1, (int) config('media.video_stream_chunk_mb', 8)) * 1024 * 1024;
    }

    private function localResponse(Request $request, string $path): Response
    {
        $size = (int) filesize($path);
        $range = $this->range($request, $size);

        if ($range === null) {
            return $this->unsatisfiable($size);
        }

        [$start, $end] = $range;
        $type = mime_content_type($path) ?: 'video/mp4';

        return new StreamedResponse(function () use ($path, $start, $end) {
            $handle = fopen($path, 'rb');
            fseek($handle, $start);
            $left = $end - $start + 1;
            while ($left > 0 && ! feof($handle)) {
                $chunk = fread($handle, min(64 * 1024, $left));
                $left -= strlen($chunk);
                echo $chunk;
                flush();
            }
            fclose($handle);
        }, 206, $this->headers($type, $start, $end, $size));
    }
}
