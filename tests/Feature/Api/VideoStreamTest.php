<?php

use App\Models\Course;
use App\Models\Video;
use App\Support\PreviewVideo;
use Aws\CommandInterface;
use Aws\Exception\AwsException;
use Aws\MockHandler;
use Aws\Result;
use GuzzleHttp\Psr7\Response as PsrResponse;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

const MB = 1024 * 1024;

beforeEach(function () {
    config(['filesystems.disks.r2' => [
        'driver' => 's3', 'key' => 'k', 'secret' => 's', 'region' => 'auto', 'bucket' => 'b',
        'endpoint' => 'https://r2.invalid', 'throw' => true,
    ], 'media.video_stream_chunk_mb' => 8, 'media.video_worker.url' => null]);
    Storage::forgetDisk('r2');

    $this->calls = [];
    $this->mock = new MockHandler;
    Storage::disk('r2')->getClient()->getHandlerList()->setHandler($this->mock);

    $video = Video::query()->create([
        'title' => 'Clip', 'slug' => 'clip', 'duration_seconds' => 60, 'is_free' => true,
        'storage_provider' => 'r2', 'storage_key' => 'courses/1/preview/clip.mp4',
    ]);
    $course = Course::query()->create(['name' => 'Course', 'slug' => 'course', 'preview_video_id' => $video->id]);
    $this->url = PreviewVideo::streamUrl($video, 'course', $course->id, null);

    $this->reply = fn (Result|int $reply) => $this->mock->append(function (CommandInterface $command) use ($reply) {
        $this->calls[] = [$command->getName(), $command['Range'], $command['@http']['stream'] ?? false];

        return is_int($reply)
            ? new AwsException('error', $command, ['response' => new PsrResponse($reply)])
            : $reply;
    });
    $this->play = fn (?string $range) => $this->get($this->url, array_filter(['Sec-Fetch-Dest' => 'video', 'Range' => $range]));
});

function part(string $range, string $body = 'data'): Result
{
    return new Result(['ContentRange' => $range, 'ContentType' => 'video/mp4', 'Body' => Utils::streamFor($body)]);
}

it('streams a capped range with a single r2 call', function () {
    ($this->reply)(part('bytes 100-103/1000'));

    $response = ($this->play)('bytes=100-');

    $response->assertStatus(206)
        ->assertHeader('Content-Range', 'bytes 100-103/1000')
        ->assertHeader('Content-Length', '4');
    expect($response->streamedContent())->toBe('data')
        ->and($this->calls)->toBe([['GetObject', 'bytes=100-'.(100 + 8 * MB - 1), true]]);
});

it('keeps small explicit and suffix ranges', function (string $range) {
    ($this->reply)(part('bytes 0-3/1000'));

    ($this->play)($range)->assertStatus(206);
    expect($this->calls)->toBe([['GetObject', $range, true]]);
})->with(['bytes=0-3', 'bytes=-500']);

it('caps a suffix range larger than one chunk', function () {
    ($this->reply)(new Result(['ContentLength' => 100 * MB]));
    ($this->reply)(part('bytes 0-3/1000'));

    ($this->play)('bytes=-'.(20 * MB))->assertStatus(206);
    expect($this->calls[1][1])->toBe('bytes='.(80 * MB).'-'.(88 * MB - 1));
});

it('answers 416 without a usable range', function (?string $range) {
    ($this->reply)(new Result(['ContentLength' => 1000]));

    ($this->play)($range)->assertStatus(416)->assertHeader('Content-Range', 'bytes */1000');
})->with([null, 'bytes=9-3', 'bytes=-0', 'bytes=a-b']);

it('answers 416 past the end of the file', function () {
    ($this->reply)(416);
    ($this->reply)(new Result(['ContentLength' => 1000]));

    ($this->play)('bytes=5000-')->assertStatus(416)->assertHeader('Content-Range', 'bytes */1000');
});

it('maps r2 failures', function (int $r2, int $expected) {
    ($this->reply)($r2);

    ($this->play)('bytes=0-')->assertStatus($expected);
})->with([[404, 404], [403, 502]]);

it('still rejects direct downloads and tampered links', function () {
    $this->get($this->url, ['Sec-Fetch-Dest' => 'document', 'Range' => 'bytes=0-'])->assertForbidden();
    $this->get($this->url.'1', ['Sec-Fetch-Dest' => 'video', 'Range' => 'bytes=0-'])->assertForbidden();
    expect($this->calls)->toBe([]);
});
