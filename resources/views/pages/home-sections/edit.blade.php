@extends('layouts.app')

@section('content')
<x-common.page-breadcrumb pageTitle="จัดหน้าแรก" />

@if (session('success'))
<div class="mb-6 rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-400">
    {{ session('success') }}
</div>
@endif

@if ($errors->any())
<div class="mb-6 rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-400">
    @foreach ($errors->all() as $error)
        <p>{{ $error }}</p>
    @endforeach
</div>
@endif

<form method="POST" action="{{ route('home-sections.update') }}" class="space-y-6">
    @csrf
    @method('PUT')

    <p class="text-sm text-gray-500 dark:text-gray-400">
        เลือกรายการที่จะแสดงในหน้าแรกของเว็บนักเรียน ได้ไม่เกิน {{ $limit }} รายการต่อหัวข้อ
        หัวข้อที่ไม่ได้เลือก ระบบจะแสดงรายการแนะนำก่อน แล้วตามด้วยรายการอื่นตามลำดับ
    </p>

    @foreach ($sections as $section)
    <section
        x-data="homeSection(@js(['items' => $section['items'], 'selected' => $section['selected'], 'automatic' => $section['automatic'], 'limit' => $limit]))"
        class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $section['label'] }}</h3>
            <span class="text-sm text-gray-500 dark:text-gray-400">
                เลือกแล้ว <span class="font-medium text-gray-800 dark:text-white/90" x-text="selected.length"></span> จาก {{ $limit }}
            </span>
        </div>

        <div class="grid grid-cols-1 gap-6 p-5 lg:grid-cols-2">
            <div class="min-w-0">
                <p class="mb-3 text-sm font-medium text-gray-700 dark:text-gray-400">แสดงในหน้าแรก (ลากเพื่อเรียงลำดับ)</p>

                <div x-show="selected.length === 0" class="rounded-lg border border-dashed border-gray-300 p-4 text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">
                    <template x-if="automaticItems.length > 0">
                        <div>
                            <p>ยังไม่ได้เลือก ตอนนี้ระบบแสดงรายการเหล่านี้ให้อัตโนมัติ</p>
                            <ol class="mt-2 list-decimal space-y-1 ps-5">
                                <template x-for="item in automaticItems" :key="item.id">
                                    <li x-text="item.name"></li>
                                </template>
                            </ol>
                            <button type="button" @click="selected = automaticItems.map(item => item.id)"
                                class="mt-3 text-sm font-medium text-brand-500 hover:text-brand-600">
                                ใช้รายการเหล่านี้แล้วแก้ไขต่อ
                            </button>
                        </div>
                    </template>
                    <template x-if="automaticItems.length === 0">
                        <p>ยังไม่มี{{ $section['label'] }}ที่เปิดขาย</p>
                    </template>
                </div>

                <ul x-ref="list" class="space-y-2">
                    <template x-for="(item, index) in selectedItems" :key="item.id">
                        <li data-home-item class="flex items-center gap-3 rounded-lg border border-gray-200 bg-white p-2 dark:border-gray-800 dark:bg-gray-900">
                            <input type="hidden" name="sections[{{ $section['type'] }}][]" :value="item.id">
                            <span data-drag-handle class="shrink-0 cursor-grab px-1 text-gray-400" title="ลากเพื่อเรียงลำดับ" aria-hidden="true">
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M7 4a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3Zm6 0a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM7 8.5a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3Zm6 0a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM7 13a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3Zm6 0a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3Z"/></svg>
                            </span>
                            <span class="w-4 shrink-0 text-center text-sm text-gray-500" x-text="index + 1"></span>
                            <span class="hidden h-12 w-16 shrink-0 sm:block overflow-hidden rounded bg-gray-100 dark:bg-gray-800">
                                <img x-show="item.thumbnail" :src="item.thumbnail" alt="" loading="lazy" class="h-full w-full object-cover">
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-gray-800 dark:text-white/90" x-text="item.name"></span>
                                <span class="block truncate text-xs text-gray-500 dark:text-gray-400" x-text="item.detail"></span>
                                <span x-show="!item.for_sale" class="text-xs font-medium text-error-500">ปิดขายอยู่ จึงไม่แสดงในหน้าแรก</span>
                            </span>
                            <span class="flex shrink-0 items-center text-gray-500">
                                <button type="button" @click="move(index, index - 1)" :disabled="index === 0" class="p-1.5 hover:text-gray-800 disabled:opacity-30 dark:hover:text-white" :aria-label="'เลื่อนขึ้น ' + item.name">↑</button>
                                <button type="button" @click="move(index, index + 1)" :disabled="index === selected.length - 1" class="p-1.5 hover:text-gray-800 disabled:opacity-30 dark:hover:text-white" :aria-label="'เลื่อนลง ' + item.name">↓</button>
                                <button type="button" @click="remove(item.id)" class="p-1.5 text-sm text-error-500 hover:text-error-600" :aria-label="'เอาออก ' + item.name">เอาออก</button>
                            </span>
                        </li>
                    </template>
                </ul>
            </div>

            <div class="min-w-0">
                <label for="search-{{ $section['type'] }}" class="mb-3 block text-sm font-medium text-gray-700 dark:text-gray-400">เพิ่มรายการที่เปิดขาย</label>
                <input id="search-{{ $section['type'] }}" type="search" x-model="search" @keydown.enter.prevent placeholder="ค้นหาชื่อหรือรหัส" autocomplete="off"
                    class="shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                <p x-show="full" class="mt-2 text-sm text-gray-500 dark:text-gray-400">ครบ {{ $limit }} รายการแล้ว เอารายการเดิมออกก่อนถ้าต้องการเพิ่ม</p>
                <ul class="mt-2 max-h-96 divide-y divide-gray-100 overflow-y-auto dark:divide-gray-800">
                    <template x-for="item in available" :key="item.id">
                        <li class="flex items-center gap-3 py-2">
                            <span class="h-12 w-16 shrink-0 overflow-hidden rounded bg-gray-100 dark:bg-gray-800">
                                <img x-show="item.thumbnail" :src="item.thumbnail" alt="" loading="lazy" class="h-full w-full object-cover">
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="line-clamp-2 text-sm text-gray-800 dark:text-white/90" x-text="item.name"></span>
                                <span class="block truncate text-xs text-gray-500 dark:text-gray-400" x-text="item.detail"></span>
                            </span>
                            <button type="button" @click="add(item.id)" :disabled="full" :aria-label="'เพิ่ม ' + item.name"
                                class="me-1 shrink-0 rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/[0.03]">
                                เพิ่ม
                            </button>
                        </li>
                    </template>
                </ul>
                <p x-show="available.length === 0" class="py-4 text-sm text-gray-500 dark:text-gray-400"
                    x-text="search.trim() ? 'ไม่พบรายการที่ค้นหา' : 'ไม่มีรายการให้เพิ่มแล้ว'"></p>
            </div>
        </div>
    </section>
    @endforeach

    <button type="submit"
        class="bg-brand-500 shadow-theme-xs hover:bg-brand-600 inline-flex items-center justify-center rounded-lg px-4 py-2.5 text-sm font-medium text-white">
        บันทึก
    </button>
</form>

<script>
    function homeSection({ items, selected, automatic, limit }) {
        const byId = new Map(items.map(item => [item.id, item]));

        return {
            selected,
            search: '',
            automaticItems: automatic.map(id => byId.get(id)).filter(Boolean),

            get selectedItems() {
                return this.selected.map(id => byId.get(id));
            },
            get full() {
                return this.selected.length >= limit;
            },
            get available() {
                const term = this.search.trim().toLowerCase();
                return items.filter(item => item.for_sale
                    && !this.selected.includes(item.id)
                    && (!term || `${item.name} ${item.detail}`.toLowerCase().includes(term)));
            },

            init() {
                window.addEventListener('load', () => this.enableDrag(), { once: true });
                if (document.readyState === 'complete') this.enableDrag();
            },
            enableDrag() {
                const list = this.$refs.list;
                window.Sortable.create(list, {
                    animation: 150,
                    handle: '[data-drag-handle]',
                    draggable: '[data-home-item]',
                    ghostClass: 'opacity-50',
                    onEnd: ({ item, oldDraggableIndex, newDraggableIndex }) => {
                        // คืนตำแหน่งเดิมก่อน ให้ Alpine เป็นคนย้ายแถวตามลำดับใหม่
                        const others = [...list.querySelectorAll('[data-home-item]')].filter(row => row !== item);
                        list.insertBefore(item, others[oldDraggableIndex] ?? null);
                        this.move(oldDraggableIndex, newDraggableIndex);
                    },
                });
            },
            add(id) {
                if (!this.full) this.selected.push(id);
            },
            remove(id) {
                this.selected = this.selected.filter(value => value !== id);
            },
            move(from, to) {
                if (to < 0 || to >= this.selected.length || from === to) return;
                const next = [...this.selected];
                next.splice(to, 0, next.splice(from, 1)[0]);
                this.selected = next;
            },
        };
    }
</script>
@endsection
