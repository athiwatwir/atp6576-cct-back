<?php

namespace App\Support;

use App\Enums\MediaType;
use App\Models\Assessment;
use App\Models\Course;
use App\Models\Curriculum;
use App\Models\Video;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * วิดีโอแนะนำคอร์ส / หลักสูตร / ข้อสอบ — มีหรือไม่มีก็ได้ ดูได้โดยไม่ต้องซื้อ
 */
class PreviewVideo
{
    public const TYPE_COURSE = 'course';

    public const TYPE_CURRICULUM = 'curriculum';

    public const TYPE_EXAM = 'exam';

    /**
     * @return list<string>
     */
    public static function types(): array
    {
        return [self::TYPE_COURSE, self::TYPE_CURRICULUM, self::TYPE_EXAM];
    }

    public static function typeOf(Model $owner): string
    {
        return match (true) {
            $owner instanceof Course => self::TYPE_COURSE,
            $owner instanceof Curriculum => self::TYPE_CURRICULUM,
            $owner instanceof Assessment => self::TYPE_EXAM,
            default => throw new InvalidArgumentException('Unsupported preview owner'),
        };
    }

    public static function label(string $type): string
    {
        return match ($type) {
            self::TYPE_COURSE => 'วิดีโอแนะนำคอร์ส',
            self::TYPE_CURRICULUM => 'วิดีโอแนะนำหลักสูตร',
            self::TYPE_EXAM => 'วิดีโอแนะนำข้อสอบ',
            default => 'วิดีโอแนะนำ',
        };
    }

    public static function titleFor(Model $owner): string
    {
        $name = match (true) {
            $owner instanceof Course, $owner instanceof Curriculum => (string) $owner->name,
            $owner instanceof Assessment => (string) $owner->title,
            default => 'รายการ',
        };

        return match (self::typeOf($owner)) {
            self::TYPE_COURSE => 'วิดีโอแนะนำ · '.$name,
            self::TYPE_CURRICULUM => 'วิดีโอแนะนำหลักสูตร · '.$name,
            self::TYPE_EXAM => 'วิดีโอแนะนำข้อสอบ · '.$name,
            default => 'วิดีโอแนะนำ · '.$name,
        };
    }

    /**
     * @return array{scope: string, course_id?: int, curriculum_id?: int, assessment_id?: int}
     */
    public static function uploadTarget(Model $owner): array
    {
        return match (self::typeOf($owner)) {
            self::TYPE_COURSE => ['scope' => 'preview', 'course_id' => (int) $owner->id],
            self::TYPE_CURRICULUM => ['scope' => 'curriculum_preview', 'curriculum_id' => (int) $owner->id],
            self::TYPE_EXAM => ['scope' => 'exam_preview', 'assessment_id' => (int) $owner->id],
            default => throw new InvalidArgumentException('Unsupported preview owner'),
        };
    }

    public static function directory(Model $owner): string
    {
        return match (self::typeOf($owner)) {
            self::TYPE_COURSE => MediaStorage::coursePreviewDirectory((int) $owner->id),
            self::TYPE_CURRICULUM => MediaStorage::curriculumPreviewDirectory((int) $owner->id),
            self::TYPE_EXAM => MediaStorage::examPreviewDirectory((int) $owner->id),
            default => throw new InvalidArgumentException('Unsupported preview owner'),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'duration_seconds' => ['nullable', 'integer', 'min:0'],
            'video_file' => array_merge(['required_without:upload_token'], array_slice(MediaType::CourseVideo->rules(), 1)),
            'upload_token' => ['nullable', 'string', 'size:40'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function store(Model $owner, array $data, ?UploadedFile $file): Video
    {
        $type = self::typeOf($owner);
        $payload = CourseVideoUpload::withDuration([
            'title' => self::titleFor($owner),
            'description' => null,
            'is_free' => true,
            'duration_seconds' => $data['duration_seconds'] ?? null,
        ], null);

        if (filled($data['upload_token'] ?? null)) {
            $upload = DirectUpload::consume($data['upload_token'], (int) auth()->id(), 'video', self::uploadTarget($owner));
            $video = self::createVideo(CourseVideoUpload::withDuration($payload, $upload['duration']), $upload['key']);
        } else {
            $video = self::createVideo(CourseVideoUpload::withDuration($payload, CourseVideoUpload::assertPlayable($file)));
            $video->update([
                'storage_key' => match ($type) {
                    self::TYPE_COURSE => MediaStorage::storeCoursePreviewVideo($file, (int) $owner->id, $video->id),
                    self::TYPE_CURRICULUM => MediaStorage::storeCurriculumPreviewVideo($file, (int) $owner->id, $video->id),
                    self::TYPE_EXAM => MediaStorage::storeExamPreviewVideo($file, (int) $owner->id, $video->id),
                    default => throw new InvalidArgumentException('Unsupported preview owner'),
                },
            ]);
        }

        $old = $owner->previewVideo;
        $owner->update(['preview_video_id' => $video->id]);

        if ($old && (int) $old->id !== (int) $video->id) {
            self::deleteOrphan($old);
        }

        return $video;
    }

    public static function clear(Model $owner): void
    {
        $old = $owner->previewVideo;
        $owner->update(['preview_video_id' => null]);

        if ($old) {
            self::deleteOrphan($old);
        }
    }

    public static function streamUrl(Video $video, string $type, int $entityId, ?int $userId, int $minutes = 240): ?string
    {
        if (blank($video->storage_key)) {
            return null;
        }

        $workerUrl = VideoWorkerUrl::make((string) $video->storage_key, $minutes);
        if ($workerUrl !== null) {
            return $workerUrl;
        }

        return URL::temporarySignedRoute(
            'api.preview-videos.stream',
            now()->addMinutes($minutes),
            [
                'video' => $video->id,
                'type' => $type,
                'e' => $entityId,
                'u' => $userId ?? 0,
            ],
        );
    }

    /**
     * @return array{id: int, title: string, duration_seconds: int, video_url: string|null}|null
     */
    public static function apiPayload(?Video $video, Model $owner, ?int $viewerId): ?array
    {
        if (! $video || blank($video->storage_key)) {
            return null;
        }

        return [
            'id' => $video->id,
            'title' => $video->title,
            'duration_seconds' => (int) $video->duration_seconds,
            'video_url' => self::streamUrl($video, self::typeOf($owner), (int) $owner->id, $viewerId),
        ];
    }

    public static function owns(Model $owner, Video $video): bool
    {
        return (int) $owner->preview_video_id === (int) $video->id;
    }

    public static function resolveOwner(string $type, int $entityId): Course|Curriculum|Assessment|null
    {
        return match ($type) {
            self::TYPE_COURSE => Course::query()->find($entityId),
            self::TYPE_CURRICULUM => Curriculum::query()->find($entityId),
            self::TYPE_EXAM => Assessment::query()->where('is_independent', true)->find($entityId),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function createVideo(array $data, ?string $storageKey = null): Video
    {
        $base = Str::slug((string) $data['title']) ?: 'preview-video';
        $slug = $base;
        $counter = 1;

        while (Video::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return Video::query()->create([
            'title' => $data['title'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'duration_seconds' => $data['duration_seconds'] ?? 0,
            'is_free' => true,
            'trial_seconds' => null,
            'storage_provider' => MediaStorage::disk(),
            'storage_key' => $storageKey,
        ]);
    }

    private static function deleteOrphan(Video $video): void
    {
        if ($video->chapters()->exists()) {
            return;
        }

        if (
            Course::query()->where('preview_video_id', $video->id)->exists()
            || Curriculum::query()->where('preview_video_id', $video->id)->exists()
            || Assessment::query()->where('preview_video_id', $video->id)->exists()
        ) {
            return;
        }

        MediaStorage::delete($video->storage_key);
        MediaStorage::delete($video->thumbnail);
        $video->delete();
    }
}
