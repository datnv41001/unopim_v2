<?php

namespace Webkul\Admin\Traits;

use Illuminate\Support\Facades\Storage;

trait AttributeColumnTrait
{
    /**
     * Build column definition based on attribute properties.
     *
     * @param  object  $attribute
     * @return array
     */
    protected function buildColumnDefinition($attribute)
    {
        $attributeArray = $attribute->toArray();

        // cột image trong datagrid tự động trả về đúng link ngoài (http/https), base64 hoặc file nội bộ
        $column = [
            'index' => $attributeArray['code'],
            'label' => $attributeArray['name'] ?: '[' . $attributeArray['code'] . ']',
            'type' => $attribute->getFilterType(),
            'searchable' => false,
            'filterable' => $attributeArray['is_filterable'] ?? false,
            'sortable' => true,
        ];

        return $this->applyFilterTypeOptions($column, $attribute);
    }

    /**
     * Apply specific filter type options to the column.
     *
     * @param  object  $attribute
     * @return array
     */
    protected function applyFilterTypeOptions(array $column, $attribute)
    {
        switch ($column['type']) {
            case 'boolean':
                $column['options'] = $this->getBooleanOptions();
                break;
            case 'price':
                $column['options'] = $this->getPriceOptions();
                break;
            case 'image':
                $column['closure'] = $this->getImageClosure();
                break;
            case 'dropdown':
                $column['options'] = $this->getDropdownOptions($attribute);
                break;
        }

        return $column;
    }

    protected function getBooleanOptions()
    {
        return [
            ['label' => trans('admin::app.common.enable'), 'value' => true],
            ['label' => trans('admin::app.common.disable'), 'value' => false],
        ];
    }

    protected function getPriceOptions()
    {
        return array_map(fn($currency) => [
            'label' => $currency->name ?: '[' . $currency->code . ']',
            'value' => $currency->code,
        ], core()->getAllActiveCurrencies()->all());
    }

    protected function getImageClosure()
    {
        return fn($value) => !empty($value)
            ? (is_array($value) ? (
                preg_match('/^(http|https|data:image)/', $value[0]) ? $value[0] : Storage::url($value[0])
            ) : (
                preg_match('/^(http|https|data:image)/', $value) ? $value : Storage::url($value)
            ))
            : '';
    }

    protected function getDropdownOptions($attribute)
    {
        return [
            'type' => 'sync',
            'route' => route('admin.catalog.options.fetch-all'),
            'params' => [
                'attributeId' => $attribute->id,
                'entityName' => 'attribute',
            ],
        ];
    }
}
