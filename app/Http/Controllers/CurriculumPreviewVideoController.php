<?php

namespace App\Http\Controllers;

use App\Models\Curriculum;
use App\Support\CourseVideoUpload;
use App\Support\PreviewVideo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CurriculumPreviewVideoController extends Controller
{
    public function store(Request $request, Curriculum $curriculum): RedirectResponse|JsonResponse
    {
        if ($response = CourseVideoUpload::guard($request)) {
            return $response;
        }

        $data = $request->validate(PreviewVideo::rules(), CourseVideoUpload::messages());
        PreviewVideo::store($curriculum, $data, $request->file('video_file'));

        return CourseVideoUpload::successResponse(
            $request,
            'บันทึกวิดีโอแนะนำหลักสูตรเรียบร้อยแล้ว',
            route('curriculums.show', $curriculum),
        );
    }

    public function destroy(Request $request, Curriculum $curriculum): RedirectResponse|JsonResponse
    {
        PreviewVideo::clear($curriculum);

        return CourseVideoUpload::successResponse(
            $request,
            'ลบวิดีโอแนะนำหลักสูตรแล้ว',
            route('curriculums.show', $curriculum),
        );
    }
}
