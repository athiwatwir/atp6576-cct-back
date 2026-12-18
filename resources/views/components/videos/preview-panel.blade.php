@props([
    'owner',
    'storeUrl',
    'destroyUrl',
    'uploadScope',
    'entityAttr' => 'data-course-id',
    'entityId',
    'label' => null,
])

@php
    $previewVideo = $owner->previewVideo;
    $label = $label ?: \App\Support\PreviewVideo::label(\App\Support\PreviewVideo::typeOf($owner));
@endphp

<div class="rounded-xl border px-4 py-4 {{ $previewVideo ? 'border-success-200 bg-success-50/60 dark:border-success-500/30 dark:bg-success-500/10' : 'border-dashed border-gray-300 bg-white/80 dark:border-gray-700 dark:bg-white/5' }}">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div class="flex items-start gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $previewVideo ? 'bg-success-500 text-white' : 'bg-gray-100 text-gray-400 dark:bg-gray-800 dark:text-gray-500' }}">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9a2.25 2.25 0 00-2.25-2.25h-9A2.25 2.25 0 002.25 7.5v9a2.25 2.25 0 002.25 2.25z" />
                </svg>
            </span>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <div class="text-xs font-medium {{ $previewVideo ? 'text-success-700 dark:text-success-400' : 'text-gray-400 dark:text-gray-500' }}">{{ $label }}</div>
                    @if ($previewVideo)
                        <span class="inline-flex rounded-full bg-success-100 px-2 py-0.5 text-[11px] font-medium text-success-700 dark:bg-success-500/20 dark:text-success-400">มีวิดีโอแล้ว</span>
                    @else
                        <span class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-500 dark:bg-white/10 dark:text-gray-400">ยังไม่มี</span>
                    @endif
                </div>
                <div class="mt-0.5 text-sm font-semibold text-gray-800 dark:text-white/90">
                    {{ $previewVideo?->title ?: 'ยังไม่อัปโหลดวิดีโอแนะนำ' }}
                </div>
                <p class="mt-0.5 text-xs leading-5 text-gray-500 dark:text-gray-400">
                    @if ($previewVideo)
                        ความยาว {{ \App\Models\Video::secondsLabel((int) $previewVideo->duration_seconds) }}
                        @if ($previewVideo->storage_key)
                            · <code class="rounded bg-white/70 px-1 dark:bg-black/20">{{ $previewVideo->storage_key }}</code>
                        @endif
                        · ส่งใน API เป็น <code class="rounded bg-white/70 px-1 dark:bg-black/20">preview_video</code> (ดูได้โดยไม่ต้องซื้อ)
                    @else
                        มีหรือไม่มีก็ได้ อัปโหลดขึ้น R2 แล้วเว็บนักเรียนจะได้ลิงก์สตรีมจาก API
                    @endif
                </p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($previewVideo?->url)
                <button type="button"
                    class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-blue-light-300 bg-blue-light-50 px-3 py-1.5 text-xs font-medium text-blue-light-700 hover:bg-blue-light-100 dark:border-blue-light-500/40 dark:bg-blue-light-500/10 dark:text-blue-light-400"
                    @click="typeof openVideoPlayer === 'function'
                        ? openVideoPlayer(@js($previewVideo->url), @js($previewVideo->title))
                        : window.open(@js($previewVideo->url), '_blank')">ดูวิดีโอ</button>
            @endif
            <button type="button"
                class="bg-brand-500 hover:bg-brand-600 inline-flex items-center justify-center rounded-lg px-3 py-1.5 text-xs font-medium text-white shadow-theme-xs"
                @click="showPreviewUploadForm = true; uploadVideoError = null; uploadProgress = 0; uploadStage = 'idle'">
                {{ $previewVideo ? 'เปลี่ยนไฟล์' : 'อัปโหลดวิดีโอ' }}
            </button>
            @if ($previewVideo)
                <form method="POST" action="{{ $destroyUrl }}" onsubmit="return confirm('ลบ{{ $label }}นี้หรือไม่?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-error-300 bg-error-50 px-3 py-1.5 text-xs font-medium text-error-600 hover:bg-error-100 dark:border-error-500/40 dark:bg-error-500/10 dark:text-error-400">ลบ</button>
                </form>
            @endif
        </div>
    </div>

    <div x-show="showPreviewUploadForm" x-cloak class="mt-4 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900/40">
        <form data-no-loading @submit="uploadVideo($event)"
            action="{{ $storeUrl }}" enctype="multipart/form-data" class="space-y-4"
            data-direct-upload-url="{{ route('video-uploads.start') }}"
            data-upload-scope="{{ $uploadScope }}"
            {{ $entityAttr }}="{{ $entityId }}">
            @csrf
            <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-500 dark:text-gray-400">ไฟล์วิดีโอแนะนำ</label>
                <input type="file" name="video_file" required accept="video/mp4,video/webm,video/quicktime" :disabled="uploadingVideo"
                    class="dark:bg-dark-900 w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm shadow-theme-xs disabled:opacity-60 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
                <p class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">รองรับ mp4, webm, mov · สูงสุด {{ \App\Support\DirectUpload::available() ? \App\Support\DirectUpload::maxLabel() : '500MB' }} · ภาพ H.264 เสียง AAC</p>
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-500 dark:text-gray-400">ความยาว (วินาที)</label>
                <input type="number" name="duration_seconds" min="0" placeholder="เว้นว่างให้ระบบอ่านจากไฟล์" :disabled="uploadingVideo"
                    class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm shadow-theme-xs disabled:opacity-60 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
            </div>
            <div x-show="uploadingVideo || uploadStage === 'done'" x-cloak class="space-y-2 rounded-xl border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-white/[0.03]">
                <div class="flex items-center justify-between text-xs text-gray-600 dark:text-gray-300">
                    <span x-text="uploadStage === 'uploading' ? 'กำลังอัปโหลดไฟล์...' : (uploadStage === 'saving' ? 'กำลังบันทึก...' : 'อัปโหลดสำเร็จ')"></span>
                    <span x-text="uploadProgress + '%'"></span>
                </div>
                <div class="h-2 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                    <div class="bg-brand-500 h-full rounded-full transition-all duration-200" :style="'width: ' + uploadProgress + '%'"></div>
                </div>
            </div>
            <template x-if="uploadVideoError">
                <p class="text-sm text-error-600" x-text="uploadVideoError"></p>
            </template>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" @click="if (!uploadingVideo) showPreviewUploadForm = false" :disabled="uploadingVideo"
                    class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-60 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">ยกเลิก</button>
                <button type="submit" :disabled="uploadingVideo"
                    class="bg-brand-500 hover:bg-brand-600 inline-flex items-center justify-center rounded-lg px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs disabled:opacity-60">
                    <span x-show="!uploadingVideo">บันทึกวิดีโอแนะนำ</span>
                    <span x-show="uploadingVideo" x-cloak x-text="uploadStage === 'saving' ? 'กำลังบันทึก...' : 'กำลังอัปโหลด...'"></span>
                </button>
            </div>
        </form>
    </div>
</div>
