<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Curriculum;
use App\Support\DirectUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VideoUploadController extends Controller
{
    public function start(Request $request): JsonResponse
    {
        if (! DirectUpload::available()) {
            return response()->json(['direct' => false]);
        }

        $data = $request->validate([
            'kind' => ['nullable', Rule::in(['video', 'document'])],
            'scope' => ['required', Rule::in(['course', 'standalone', 'preview', 'curriculum_preview', 'exam_preview'])],
            'course_id' => ['required_if:scope,course,preview', 'nullable', 'integer'],
            'chapter_id' => ['required_if:scope,course', 'nullable', 'integer'],
            'curriculum_id' => ['required_if:scope,curriculum_preview', 'nullable', 'integer'],
            'assessment_id' => ['required_if:scope,exam_preview', 'nullable', 'integer'],
            'filename' => ['required', 'string', 'max:255'],
            'size' => ['required', 'integer', 'min:1'],
        ]);

        $kind = $data['kind'] ?? 'video';
        abort_if($kind === 'document' && $data['scope'] !== 'course', 422, 'เอกสารต้องอยู่ในบทเรียน');
        abort_if(in_array($data['scope'], ['preview', 'curriculum_preview', 'exam_preview'], true) && $kind !== 'video', 422, 'วิดีโอแนะนำรองรับเฉพาะไฟล์วิดีโอ');

        $target = ['scope' => $data['scope']];
        if ($data['scope'] === 'course') {
            $chapter = Chapter::query()->findOrFail($data['chapter_id']);
            abort_unless($chapter->course_id === (int) $data['course_id'], 404);
            $target += ['course_id' => $chapter->course_id, 'chapter_id' => $chapter->id];
        } elseif ($data['scope'] === 'preview') {
            Course::query()->findOrFail($data['course_id']);
            $target += ['course_id' => (int) $data['course_id']];
        } elseif ($data['scope'] === 'curriculum_preview') {
            Curriculum::query()->findOrFail($data['curriculum_id']);
            $target += ['curriculum_id' => (int) $data['curriculum_id']];
        } elseif ($data['scope'] === 'exam_preview') {
            Assessment::query()->where('is_independent', true)->findOrFail($data['assessment_id']);
            $target += ['assessment_id' => (int) $data['assessment_id']];
        }

        $upload = DirectUpload::start((int) $request->user()->id, $kind, $target, $data['filename'], (int) $data['size']);

        return response()->json([
            'direct' => true,
            ...$upload,
            'urls' => [
                'sign' => route('video-uploads.sign', $upload['token']),
                'complete' => route('video-uploads.complete', $upload['token']),
                'abort' => route('video-uploads.abort', $upload['token']),
            ],
        ]);
    }

    public function sign(Request $request, string $token): JsonResponse
    {
        $data = $request->validate([
            'parts' => ['required', 'array', 'min:1', 'max:50'],
            'parts.*' => ['integer', 'min:1', 'max:10000'],
        ]);

        return response()->json([
            'urls' => DirectUpload::sign($token, (int) $request->user()->id, array_map('intval', $data['parts'])),
        ]);
    }

    public function complete(Request $request, string $token): JsonResponse
    {
        $data = $request->validate([
            'parts' => ['required', 'array', 'min:1', 'max:10000'],
            'parts.*.part_number' => ['required', 'integer', 'min:1', 'max:10000'],
            'parts.*.etag' => ['required', 'string', 'max:200'],
        ]);

        DirectUpload::complete($token, (int) $request->user()->id, $data['parts']);

        return response()->json(['completed' => true]);
    }

    public function abort(Request $request, string $token): JsonResponse
    {
        DirectUpload::abort($token, (int) $request->user()->id);

        return response()->json(['aborted' => true]);
    }
}
