@props([
    'entity' => null,
    'logs' => null,
    'limit' => 10,
    'title' => 'ประวัติการแก้ไข',
    'empty' => 'ยังไม่มีบันทึกกิจกรรม',
    'showLink' => true,
    'buttonLabel' => null,
])

@php
    use App\Models\AuditLog;
    use Illuminate\Database\Eloquent\Model;
    use Illuminate\Support\Collection;
    use Illuminate\Support\Str;

    $formatAuditValue = static function (mixed $value): string {
        if ($value === null) {
            return '—';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_scalar($value)) {
            return Str::limit((string) $value, 80);
        }

        return Str::limit((string) json_encode($value, JSON_UNESCAPED_UNICODE), 80);
    };

    if ($logs === null) {
        $logs = collect();

        if ($entity instanceof Model) {
            $logs = AuditLog::query()
                ->with('user:id,name,email')
                ->forEntity($entity)
                ->latest('id')
                ->limit((int) $limit)
                ->get();
        }
    } elseif ($logs instanceof Collection) {
        $logs = $logs->take((int) $limit);
    } else {
        $logs = collect($logs)->take((int) $limit);
    }

    $entityFilter = $entity instanceof Model
        ? Str::of(class_basename($entity->getMorphClass()))->snake()->append('.')->toString()
        : null;

    $buttonLabel = $buttonLabel ?: 'ดู'.$title;
@endphp

<div {{ $attributes->merge(['class' => '']) }} x-data="{ openLogs: false }">
    <button type="button" data-no-loading @click="openLogs = true"
        class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/[0.03]">
        <svg class="h-4 w-4 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span>{{ $buttonLabel }}</span>
        @if ($logs->isNotEmpty())
            <span class="inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-gray-100 px-1.5 text-[11px] font-semibold text-gray-600 dark:bg-white/10 dark:text-gray-300">{{ $logs->count() }}</span>
        @endif
    </button>

    <div x-show="openLogs" x-cloak @keydown.escape.window="if (openLogs) openLogs = false"
        class="modal fixed inset-0 z-99999 flex items-center justify-center overflow-y-auto p-5" data-modal>
        <div class="fixed inset-0 h-full w-full bg-gray-900/40" @click="openLogs = false"></div>
        <div @click.stop class="relative flex w-full max-w-2xl flex-col overflow-hidden rounded-3xl bg-white shadow-theme-lg dark:bg-gray-900" style="max-height: min(92vh, 40rem)">
            <div class="flex shrink-0 items-start justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800 sm:px-6">
                <div class="min-w-0 pr-8">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h3>
                    <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">ล่าสุด {{ $logs->count() }} รายการ</p>
                </div>
                <button type="button" @click="openLogs = false"
                    class="absolute right-3 top-3 z-10 flex h-9 w-9 items-center justify-center rounded-full bg-gray-100 text-gray-400 hover:bg-gray-200 hover:text-gray-700 dark:bg-gray-800 dark:hover:bg-gray-700 dark:hover:text-white sm:right-5 sm:top-4">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path fill-rule="evenodd" clip-rule="evenodd" d="M6.043 16.541a1 1 0 0 0 1.414 1.415L12 13.413l4.543 4.543a1 1 0 0 0 1.414-1.415L13.414 12l4.543-4.543a1 1 0 0 0-1.414-1.414L12 10.586 7.457 6.043A1 1 0 0 0 6.043 7.457L10.586 12l-4.543 4.541Z" fill="currentColor"/>
                    </svg>
                </button>
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto">
                @if ($logs->isEmpty())
                    <div class="px-5 py-12 text-center text-sm text-gray-500 dark:text-gray-400 sm:px-6">
                        {{ $empty }}
                    </div>
                @else
                    <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($logs as $log)
                            <li class="px-5 py-3.5 sm:px-6" x-data="{ open: false }">
                                <div class="flex items-start gap-3">
                                    <div class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-brand-500"></div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                            <span class="text-sm font-medium text-gray-800 dark:text-white/90">
                                                {{ $log->user?->name ?? 'ระบบ / ไม่ระบุ' }}
                                            </span>
                                            <code class="rounded bg-gray-100 px-1.5 py-0.5 text-[10px] text-gray-600 dark:bg-white/10 dark:text-gray-300">
                                                {{ $log->action }}
                                            </code>
                                        </div>

                                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                            {{ $log->description ?: 'มีการเปลี่ยนแปลงข้อมูล' }}
                                        </p>

                                        <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-gray-400">
                                            <span>{{ $log->created_at?->format('d/m/Y H:i') }}</span>
                                            @if ($log->ip_address)
                                                <span class="font-mono">{{ $log->ip_address }}</span>
                                            @endif
                                            @if (! empty($log->changed_attributes))
                                                <button type="button" data-no-loading @click="open = !open"
                                                    class="font-medium text-brand-600 hover:underline dark:text-brand-400"
                                                    x-text="open ? 'ซ่อนรายละเอียด' : 'ดูการเปลี่ยนแปลง'">
                                                </button>
                                            @endif
                                            @if ($showLink)
                                                <a href="{{ route('audit-logs.show', $log) }}" class="font-medium text-gray-500 hover:underline dark:text-gray-400">
                                                    รายละเอียด
                                                </a>
                                            @endif
                                        </div>

                                        @if (! empty($log->changed_attributes))
                                            <div x-show="open" x-cloak class="mt-3 overflow-hidden rounded-xl border border-gray-100 bg-gray-50 dark:border-gray-800 dark:bg-white/[0.03]">
                                                <div class="max-h-48 overflow-y-auto p-3">
                                                    <table class="w-full text-left text-[11px]">
                                                        <thead>
                                                            <tr class="text-gray-400">
                                                                <th class="pb-1.5 pr-2 font-medium">ฟิลด์</th>
                                                                <th class="pb-1.5 pr-2 font-medium">เดิม</th>
                                                                <th class="pb-1.5 font-medium">ใหม่</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody class="align-top text-gray-600 dark:text-gray-300">
                                                            @foreach ($log->changed_attributes as $field)
                                                                <tr class="border-t border-gray-100 dark:border-gray-800">
                                                                    <td class="py-1.5 pr-2 font-mono text-gray-500">{{ $field }}</td>
                                                                    <td class="py-1.5 pr-2 break-all">{{ $formatAuditValue($log->old_values[$field] ?? null) }}</td>
                                                                    <td class="py-1.5 break-all">{{ $formatAuditValue($log->new_values[$field] ?? null) }}</td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @if ($showLink)
                <div class="flex shrink-0 justify-end border-t border-gray-100 px-5 py-3 dark:border-gray-800 sm:px-6">
                    <a href="{{ route('audit-logs.index', array_filter(['action' => $entityFilter])) }}"
                        class="text-sm font-medium text-brand-600 hover:underline dark:text-brand-400">
                        ดูทั้งหมดใน Activity Log
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
