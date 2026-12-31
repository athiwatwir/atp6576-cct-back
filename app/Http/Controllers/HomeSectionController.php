<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\HomeSections;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HomeSectionController extends Controller
{
    public function edit(): View
    {
        $sections = [];

        foreach (HomeSections::TYPES as $type => $label) {
            $selected = session()->hasOldInput()
                ? array_map('intval', (array) old("sections.{$type}", []))
                : HomeSections::selected($type);
            $forSale = HomeSections::forSale($type)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $nameColumn = $type === 'exam' ? 'title' : 'name';

            // รวมรายการที่เลือกไว้แต่ปิดขายแล้ว เพื่อให้แอดมินเห็นและเอาออกได้
            $items = HomeSections::query($type)
                ->when($type !== 'exam', fn ($query) => $query->with('category:id,name'))
                ->whereKey(array_unique([...$forSale, ...$selected]))
                ->orderBy($nameColumn)
                ->get()
                ->map(fn ($item) => [
                    'id' => (int) $item->id,
                    'name' => $item->{$nameColumn},
                    'detail' => collect([
                        $type !== 'curriculum' ? $item->code : null,
                        $type !== 'exam' ? $item->category?->name : null,
                    ])->filter()->implode(' · '),
                    'thumbnail' => $item->thumbnail_url,
                    'for_sale' => in_array((int) $item->id, $forSale, true),
                ])
                ->values();

            $sections[] = [
                'type' => $type,
                'label' => $label,
                'items' => $items,
                'selected' => array_values(array_intersect($selected, $items->pluck('id')->all())),
                'automatic' => HomeSections::automaticIds($type),
            ];
        }

        return view('pages.home-sections.edit', [
            'title' => 'จัดหน้าแรก',
            'sections' => $sections,
            'limit' => HomeSections::LIMIT,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = ['sections' => ['nullable', 'array:'.implode(',', array_keys(HomeSections::TYPES))]];
        $messages = [];

        foreach (HomeSections::TYPES as $type => $label) {
            $rules["sections.{$type}"] = ['nullable', 'array', 'max:'.HomeSections::LIMIT];
            $rules["sections.{$type}.*"] = ['integer', 'distinct'];
            $messages["sections.{$type}.max"] = "{$label}เลือกได้ไม่เกิน ".HomeSections::LIMIT.' รายการ';
            $messages["sections.{$type}.*.distinct"] = "{$label}มีรายการซ้ำกัน";
        }

        $input = $request->validate($rules, $messages)['sections'] ?? [];
        $old = [];
        $new = [];

        foreach (HomeSections::TYPES as $type => $label) {
            $old[$type] = HomeSections::selected($type);
            $new[$type] = array_map('intval', array_values($input[$type] ?? []));

            if (HomeSections::query($type)->whereKey($new[$type])->count() !== count($new[$type])) {
                throw ValidationException::withMessages([
                    "sections.{$type}" => "{$label}บางรายการถูกลบไปแล้ว โปรดเลือกใหม่",
                ]);
            }
        }

        HomeSections::save($new);

        if ($old !== $new) {
            Audit::log(
                action: 'home_sections.updated',
                old: $old,
                new: $new,
                description: 'แก้ไขรายการที่แสดงในหน้าแรก',
            );
        }

        return redirect()
            ->route('home-sections.edit')
            ->with('success', 'บันทึกรายการหน้าแรกเรียบร้อยแล้ว');
    }
}
