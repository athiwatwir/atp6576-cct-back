<?php

namespace App\Support;

use App\Models\Assessment;
use App\Models\Course;
use App\Models\Curriculum;
use Illuminate\Database\Eloquent\Builder;

/**
 * รายการที่แสดงในหน้าแรกของเว็บนักเรียน แยกตามหัวข้อ เก็บเป็น JSON ใน settings
 */
class HomeSections
{
    public const SETTING_KEY = 'home_sections';

    public const LIMIT = 6;

    /** ลำดับเดียวกับที่แสดงในหน้าแรก */
    public const TYPES = [
        'curriculum' => 'หลักสูตร',
        'course' => 'คอร์สเรียน',
        'exam' => 'ข้อสอบ',
    ];

    /**
     * รายการที่แอดมินเลือกไว้ เรียงตามที่จัด (อาจมีรายการที่ปิดขายไปแล้ว)
     *
     * @return list<int>
     */
    public static function selected(string $type): array
    {
        $saved = json_decode((string) SystemSettings::get(self::SETTING_KEY, '{}'), true);

        return self::normalize(is_array($saved) ? ($saved[$type] ?? []) : []);
    }

    /**
     * @param  array<string, mixed>  $sections
     */
    public static function save(array $sections): void
    {
        $value = [];

        foreach (array_keys(self::TYPES) as $type) {
            $value[$type] = self::normalize($sections[$type] ?? []);
        }

        SystemSettings::put(self::SETTING_KEY, json_encode($value));
    }

    /**
     * รายการที่แสดงจริง ถ้ายังไม่ได้เลือก หรือที่เลือกไว้ปิดขายทั้งหมด ระบบเลือกให้เอง
     *
     * @return list<int>
     */
    public static function visibleIds(string $type): array
    {
        $selected = self::selected($type);

        if ($selected !== []) {
            $forSale = self::forSale($type)->whereKey($selected)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $visible = array_values(array_intersect($selected, $forSale));

            if ($visible !== []) {
                return $visible;
            }
        }

        return self::automaticIds($type);
    }

    /**
     * รายการแนะนำก่อน แล้วตามลำดับระดับชั้นและลำดับของรายการเอง
     *
     * @return list<int>
     */
    public static function automaticIds(string $type): array
    {
        $query = self::forSale($type);

        if ($type === 'exam') {
            $query->orderBy('title');
        } else {
            $table = $query->getModel()->getTable();
            $query
                ->leftJoin('categories', fn ($join) => $join
                    ->on('categories.id', '=', $table.'.category_id')
                    ->whereNull('categories.deleted_at'))
                ->orderByDesc($table.'.is_featured')
                ->orderByRaw('categories.sort_order IS NULL')
                ->orderBy('categories.sort_order')
                ->orderBy('categories.id')
                ->orderBy($table.'.sort_order')
                ->orderBy($table.'.name');
        }

        $key = $query->getModel()->getQualifiedKeyName();

        return $query->orderBy($key)
            ->limit(self::LIMIT)
            ->pluck($key)
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public static function query(string $type): Builder
    {
        return match ($type) {
            'course' => Course::query(),
            'curriculum' => Curriculum::query(),
            'exam' => Assessment::query(),
        };
    }

    public static function forSale(string $type): Builder
    {
        $query = self::query($type);

        return $type === 'exam'
            ? $query->forSale()
            : $query->where($query->getModel()->getTable().'.status', 'published');
    }

    /**
     * @return list<int>
     */
    private static function normalize(mixed $ids): array
    {
        return collect(is_array($ids) ? $ids : [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->take(self::LIMIT)
            ->values()
            ->all();
    }
}
