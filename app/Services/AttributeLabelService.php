<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class AttributeLabelService
{
    protected array $labelCache = [];

    /**
     * Lấy 1 label từ cache hoặc DB
     */
    public function getLabel(string $attributeCode, string $optionCode, string $locale = 'vi_VN'): ?string
    {
        return $this->getLabels($attributeCode, [$optionCode], $locale)[$optionCode] ?? $optionCode;
    }

    /**
     * Lấy nhiều label cùng lúc, giảm truy vấn
     *
     * @param string $attributeCode
     * @param array $optionCodes
     * @param string $locale
     * @return array
     */
    public function getLabels(string $attributeCode, array $optionCodes, string $locale = 'vi_VN'): array
    {
        $results = [];

        // Tìm những code chưa có trong cache
        $uncached = [];
        foreach ($optionCodes as $code) {
            $key = "{$attributeCode}|{$code}|{$locale}";
            if (isset($this->labelCache[$key])) {
                $results[$code] = $this->labelCache[$key];
            } else {
                $uncached[] = $code;
            }
        }

        // Truy vấn những code chưa có
        if (!empty($uncached)) {
            $rows = DB::table('attribute_option_translations as aot')
                ->join('attribute_options as ao', 'aot.attribute_option_id', '=', 'ao.id')
                ->join('attributes as a', 'ao.attribute_id', '=', 'a.id')
                ->where('a.code', $attributeCode)
                ->where('aot.locale', $locale)
                ->whereIn('ao.code', $uncached)
                ->select('ao.code as option_code', 'aot.label')
                ->get();

            foreach ($uncached as $code) {
                $found = $rows->firstWhere('option_code', $code);
                $label = $found?->label ?? $code;

                $key = "{$attributeCode}|{$code}|{$locale}";
                $this->labelCache[$key] = $label;
                $results[$code] = $label;
            }
        }

        return $results;
    }
}
