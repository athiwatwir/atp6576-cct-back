@extends('layouts.app')

@section('content')
<x-common.page-breadcrumb pageTitle="Email Log" />

<div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
    <div class="flex flex-col gap-4 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-gray-800">
        <div>
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Email Log</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">บันทึกการส่งอีเมลทั้งหมด ผู้รับ และสถานะการส่ง</p>
        </div>
    </div>

    <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-800">
        <form method="GET" action="{{ route('email-logs.index') }}" class="grid grid-cols-1 gap-3 lg:grid-cols-5">
            <div class="lg:col-span-2">
                <input type="text" name="search" value="{{ $filters['search'] }}"
                    placeholder="ค้นหาผู้รับ / หัวข้อ / template / error"
                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
            </div>
            <div>
                <select name="status" class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                    <option value="">ทุกสถานะ</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="audience" class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                    <option value="">ทุกกลุ่ม</option>
                    @foreach ($audiences as $audience)
                        <option value="{{ $audience->value }}" @selected($filters['audience'] === $audience->value)>{{ $audience->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="bg-brand-500 hover:bg-brand-600 inline-flex flex-1 items-center justify-center rounded-lg px-4 py-2.5 text-sm font-medium text-white">ค้นหา</button>
                <a href="{{ route('email-logs.index') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">ล้าง</a>
            </div>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full">
            <thead>
                <tr class="border-b border-gray-100 dark:border-gray-800">
                    <th class="px-5 py-3 text-left text-xs font-medium text-gray-500">เวลา</th>
                    <th class="px-5 py-3 text-left text-xs font-medium text-gray-500">ผู้รับ</th>
                    <th class="px-5 py-3 text-left text-xs font-medium text-gray-500">หัวข้อ</th>
                    <th class="px-5 py-3 text-left text-xs font-medium text-gray-500">กลุ่ม</th>
                    <th class="px-5 py-3 text-left text-xs font-medium text-gray-500">สถานะ</th>
                    <th class="px-5 py-3 text-right text-xs font-medium text-gray-500"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($logs as $log)
                @php
                    $tone = $log->status->tone();
                    $badge = match ($tone) {
                        'success' => 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400',
                        'error' => 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400',
                        default => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400',
                    };
                @endphp
                <tr>
                    <td class="px-5 py-4 text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
                        {{ $log->created_at?->format('d/m/Y H:i:s') }}
                        @if ($log->sent_at)
                            <div class="mt-1 text-[11px] text-gray-400">ส่งแล้ว {{ $log->sent_at->format('H:i:s') }}</div>
                        @endif
                    </td>
                    <td class="px-5 py-4 text-sm">
                        <div class="font-medium text-gray-800 dark:text-white/90">{{ $log->to_name ?: $log->to_email }}</div>
                        <div class="text-xs text-gray-400">{{ $log->to_email }}</div>
                    </td>
                    <td class="px-5 py-4 text-sm text-gray-600 dark:text-gray-400">
                        <div class="line-clamp-2">{{ $log->subject }}</div>
                        <div class="mt-1 font-mono text-[11px] text-gray-400">{{ $log->view }}</div>
                    </td>
                    <td class="px-5 py-4 text-sm text-gray-600 dark:text-gray-400">
                        {{ $log->audience->label() }}
                        @if ($log->queued)
                            <div class="mt-1 text-[11px] text-gray-400">queue</div>
                        @else
                            <div class="mt-1 text-[11px] text-gray-400">sync</div>
                        @endif
                    </td>
                    <td class="px-5 py-4">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $badge }}">
                            {{ $log->status->label() }}
                        </span>
                        @if ($log->error)
                            <div class="mt-1 line-clamp-2 text-[11px] text-error-500">{{ $log->error }}</div>
                        @endif
                    </td>
                    <td class="px-5 py-4 text-right">
                        <a href="{{ route('email-logs.show', $log) }}" class="bg-brand-500 hover:bg-brand-600 inline-flex items-center rounded-lg px-3 py-2 text-xs font-medium text-white">ดู</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400">ยังไม่มีบันทึกอีเมล</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($logs->hasPages())
    <div class="border-t border-gray-100 px-5 py-4 dark:border-gray-800">
        {{ $logs->links() }}
    </div>
    @endif
</div>
@endsection
