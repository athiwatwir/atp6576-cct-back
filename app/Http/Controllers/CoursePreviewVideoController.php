<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Support\CourseVideoUpload;
use App\Support\PreviewVideo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CoursePreviewVideoController extends Controller
{
    public function store(Request $request, Course $course): RedirectResponse|JsonResponse
    {
        if ($response = CourseVideoUpload::guard($request)) {
            return $response;
        }

        $data = $request->validate(PreviewVideo::rules(), CourseVideoUpload::messages());
        PreviewVideo::store($course, $data, $request->file('video_file'));

        return CourseVideoUpload::successResponse(
            $request,
            'บันทึกวิดีโอแนะนำคอร์สเรียบร้อยแล้ว',
            route('courses.show', $course),
        );
    }

    public function destroy(Request $request, Course $course): RedirectResponse|JsonResponse
    {
        PreviewVideo::clear($course);

        return CourseVideoUpload::successResponse(
            $request,
            'ลบวิดีโอแนะนำคอร์สแล้ว',
            route('courses.show', $course),
        );
    }
}
