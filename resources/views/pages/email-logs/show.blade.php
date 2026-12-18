@extends('layouts.app')

@section('content')
@php
    $tone = $log->status->tone();
    $badge = match ($tone) {
        'success' => 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400',
        'error' => 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400',
        default => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400',
    };
@endphp

<x-common.page-breadcrumb pageTitle="รายละเอียดอีเมล" />

<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">อีเมล #{{ $log->id }}</h2>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $log->created_at?->format('d/m/Y H:i:s') }}</p>
    </div>
    <a href="{{ route('email-logs.index') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
        กลับ
    </a>
</div>

<div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
    <div class="space-y-6 xl:col-span-5">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">สถานะการส่ง</h3>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-3">
                    <dt class="text-gray-500">สถานะ</dt>
                    <dd>
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $badge }}">
                            {{ $log->status->label() }}
                        </span>
                    </dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-gray-500">โหมด</dt>
                    <dd class="text-gray-800 dark:text-white/90">{{ $log->queued ? 'Queue' : 'Sync' }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-gray-500">ส่งเมื่อ</dt>
                    <dd class="text-gray-800 dark:text-white/90">{{ $log->sent_at?->format('d/m/Y H:i:s') ?: '-' }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-gray-500">ล้มเหลวเมื่อ</dt>
                    <dd class="text-gray-800 dark:text-white/90">{{ $log->failed_at?->format('d/m/Y H:i:s') ?: '-' }}</dd>
                </div>
                @if ($log->error)
                <div>
                    <dt class="mb-1 text-gray-500">Error</dt>
                    <dd class="rounded-lg bg-error-50 px-3 py-2 text-xs text-error-700 dark:bg-error-500/10 dark:text-error-400 whitespace-pre-wrap">{{ $log->error }}</dd>
                </div>
                @endif
            </dl>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">ผู้รับ / ผู้ส่ง</h3>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-3">
                    <dt class="text-gray-500">ผู้รับ</dt>
                    <dd class="text-right">
                        <div class="font-medium text-gray-800 dark:text-white/90">{{ $log->to_name ?: '-' }}</div>
                        <div class="text-xs text-gray-400">{{ $log->to_email }}</div>
                    </dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-gray-500">บัญชีในระบบ</dt>
                    <dd class="text-right text-gray-800 dark:text-white/90">
                        @if ($log->user)
                            {{ $log->user->name }}
                            <div class="text-xs text-gray-400">#{{ $log->user->id }}</div>
                        @else
                            -
                        @endif
                    </dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-gray-500">จาก</dt>
                    <dd class="text-right">
                        <div class="text-gray-800 dark:text-white/90">{{ $log->from_name ?: '-' }}</div>
                        <div class="text-xs text-gray-400">{{ $log->from_address ?: '-' }}</div>
                    </dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-gray-500">Mailer</dt>
                    <dd class="font-mono text-xs text-gray-500">{{ $log->mailer ?: '-' }}</dd>
                </div>
            </dl>
        </div>
    </div>

    <div class="space-y-6 xl:col-span-7">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">เนื้อหาอีเมล</h3>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-3">
                    <dt class="text-gray-500">กลุ่ม</dt>
                    <dd class="text-gray-800 dark:text-white/90">{{ $log->audience->label() }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-gray-500">หัวข้อ</dt>
                    <dd class="text-right text-gray-800 dark:text-white/90">{{ $log->subject }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-gray-500">Template</dt>
                    <dd class="font-mono text-xs text-gray-500">{{ $log->view }}</dd>
                </div>
            </dl>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Meta</h3>
            @if (! empty($log->meta))
                <pre class="mt-4 overflow-x-auto rounded-lg bg-gray-50 p-4 text-xs text-gray-700 dark:bg-white/5 dark:text-gray-300">{{ json_encode($log->meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
            @else
                <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">ไม่มีข้อมูลเพิ่มเติม</p>
            @endif
        </div>
    </div>
</div>
@endsection
