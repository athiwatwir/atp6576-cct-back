<?php

use App\Models\Video;
use App\Support\PreviewVideo;
use App\Support\VideoWorkerUrl;

const WORKER_SECRET = 'test-secret-test-secret-test-secret';

beforeEach(function () {
    config([
        'media.video_worker' => ['url' => 'https://video.test/', 'secret' => WORKER_SECRET],
        'filesystems.disks.r2.key' => 'k', 'filesystems.disks.r2.secret' => 's',
        'filesystems.disks.r2.bucket' => 'b', 'filesystems.disks.r2.endpoint' => 'https://r2.invalid',
    ]);
});

function openWorkerToken(string $url): ?array
{
    $raw = base64_decode(strtr(basename($url), '-_', '+/'));
    $plain = openssl_decrypt(substr($raw, 12, -16), 'aes-256-gcm', hash('sha256', WORKER_SECRET, true), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, -16), 'cct-video-v1');

    return $plain === false ? null : json_decode($plain, true);
}

it('gives lesson and preview videos an encrypted worker link', function () {
    $this->freezeTime();
    $video = (new Video)->forceFill(['id' => 5, 'storage_key' => 'courses/1/a.mp4']);

    foreach ([$video->streamUrl(1, 9), PreviewVideo::streamUrl($video, 'course', 1, null)] as $url) {
        expect($url)->toStartWith('https://video.test/v/')->not->toContain('courses')
            ->and(openWorkerToken($url))->toBe(['k' => 'courses/1/a.mp4', 'e' => now()->addMinutes(240)->getTimestamp()]);
    }
});

it('falls back to laravel streaming when the worker is not usable', function (array $config) {
    config($config);
    $video = (new Video)->forceFill(['id' => 5, 'storage_key' => 'courses/1/a.mp4']);

    expect($video->streamUrl(1, 9))->toContain('/api/v1/stream/videos/5')
        ->and(PreviewVideo::streamUrl($video, 'course', 1, null))->toContain('/api/v1/stream/preview-videos/5');
})->with([
    'no url' => [['media.video_worker.url' => null]],
    'short secret' => [['media.video_worker.secret' => 'short']],
    'no r2' => [['filesystems.disks.r2.key' => null]],
]);

it('never signs external urls', function () {
    expect(VideoWorkerUrl::make('https://example.com/a.mp4', 10))->toBeNull();
});
