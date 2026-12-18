<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Support\CourseVideoUpload;
use App\Support\PreviewVideo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ExamPreviewVideoController extends Controller
{
    public function store(Request $request, Assessment $assessment): RedirectResponse|JsonResponse
    {
        abort_unless($assessment->is_independent, 404);

        if ($response = CourseVideoUpload::guard($request)) {
            return $response;
        }

        $data = $request->validate(PreviewVideo::rules(), CourseVideoUpload::messages());
        PreviewVideo::store($assessment, $data, $request->file('video_file'));

        return CourseVideoUpload::successResponse(
            $request,
            'บันทึกวิดีโอแนะนำข้อสอบเรียบร้อยแล้ว',
            route('exams.show', $assessment),
        );
    }

    public function destroy(Request $request, Assessment $assessment): RedirectResponse|JsonResponse
    {
        abort_unless($assessment->is_independent, 404);

        PreviewVideo::clear($assessment);

        return CourseVideoUpload::successResponse(
            $request,
            'ลบวิดีโอแนะนำข้อสอบแล้ว',
            route('exams.show', $assessment),
        );
    }
}
