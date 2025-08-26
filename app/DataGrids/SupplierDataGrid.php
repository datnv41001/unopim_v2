<?php

namespace App\DataGrids;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;

use Webkul\Core\Facades\ElasticSearch;

use Webkul\DataGrid\DataGrid;

class SupplierDataGrid extends DataGrid {

    const MAX_UNIQUE_ITEMS = 10000;
    const DEFAULT_LANG = 'vi_VN';

    public function getAttrCode() {
        return 'supplier';
    }

    public function prepareQueryBuilder() {
    }

    public function prepareColumns() {

        $this->addColumn([
            'index'      => 'num',
            'label'      => 'Số thứ tự',
            'type'       => 'number',
            'searchable' => false,
            'filterable' => false,
            'sortable'   => false,
        ]);

        $this->addColumn([
            'index'      => 'name',
            'label'      => 'Nhà cung cấp',
            'type'       => 'string',
            'searchable' => false,
            'filterable' => false,
            'sortable'   => false,
        ]);

        $this->addColumn([
            'index'      => 'product_count',
            'label'      => 'Số lượng sản phẩm',
            'type'       => 'number',
            'searchable' => false,
            'filterable' => false,
            'sortable'   => false,
        ]);
    }

    public function prepareActions() {
        // $this->addAction([
        //     'index'     => 'editr',
        //     'icon'      => 'icon-edit',
        //     'title'     => 'Sửa nhà bán',
        //     'method'    => 'GET',
        //     'url'       => function ($row) {
        //         return route('admin.suppliers.edit', $row->key);
        //     },
        // ]);
        $this->addAction([
            'index'     => 'delete',
            'icon'      => 'icon-delete',
            'title'     => 'Xóa nhà bán',
            'method'    => 'DELETE',
            'url'       => function ($row) {
                return route('admin.suppliers.delete', $row->key);
            },
        ]);
    }

    public function getProductIndexName() {
        return strtolower(config('elasticsearch.prefix').'_products');
    }

    public function getAttrPath($name, $lang = '', $type = 'text') {
        if (empty($lang)) {
            $prefix = 'common';
        }
        else {
            $prefix = 'channel_locale_specific.default.'.$lang;
        }
        return 'values.'.$prefix.'.'.$name.'-'.$type;
    }

    public function getKeyword($requestedParams = []) {
        return trim($requestedParams['filters']['all'][0]?? '');
    }

    public function getDataFromElasticsearch($requestedParams = []) {
        $attrPath = $requestedParams['attr_path'];

        $keyword = $this->getKeyword($requestedParams);
        $query = [];

        if (!empty($keyword)) {
            $query['bool'] = [
                'should' => [
                    // [
                    //     'match' => [
                    //         $attrPath => $keyword
                    //     ]
                    // ],
                    [
                        'wildcard' => [
                            $attrPath.'.keyword' => '*' . $keyword . '*'
                        ]
                    ]
                ],
                'minimum_should_match' => 1
            ];
        }

        $body = [
            'size' => 0,
            'aggs' => [
                'unique_suppliers' => [
                    'terms' => [
                        'field' => $attrPath.'.keyword',
                        'size' => self::MAX_UNIQUE_ITEMS
                    ],
                    'aggs' => [
                        'detail' => [
                            'top_hits' => [
                                'size' => 1,
                                '_source' => [
                                    'includes' => [$attrPath]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];

        if ($query) {
            $body['query'] = $query;
        }

        $response = Elasticsearch::search([
            'index' => $this->getProductIndexName(),
            'body' => $body
        ]);

        return $response;
    }

    public function mappingRecordsFromElasticsearch($requestedParams, $elasticData) {
        $attrPath = $requestedParams['attr_path'];

        $buckets = $elasticData['aggregations']['unique_suppliers']['buckets'] ?? [];
        $records = [];

        foreach ($buckets as $bucketItem) {
            $detail = $bucketItem['detail']['hits']['hits'][0]['_source'] ?? [];

            $item = [
                'key' => $bucketItem['key'] ?? '',
                'name' => Arr::get($detail, $attrPath, ''),
                'product_count' => $bucketItem['doc_count'] ?? 0
            ];

            $records[] = (object) $item;
        }

        return $records;
    }

    public function isAttrUseChannel($attrCode) {
        $row = DB::table('attributes')->where('code', $attrCode)->select('value_per_channel')->limit(1)->first();
        return $row? $row->value_per_channel: 0;
    }

    public function getRecords($requestedParams = []) {
        $requestedParams['attr_use_channel'] = $this->isAttrUseChannel($this->getAttrCode());
        if ($requestedParams['attr_use_channel']) {
            $requestedParams['attr_path'] = $this->getAttrPath($this->getAttrCode(), self::DEFAULT_LANG);
        }
        else {
            $requestedParams['attr_path'] = $this->getAttrPath($this->getAttrCode());
        }
        return $this->mappingRecordsFromElasticsearch(
                $requestedParams,
                $this->getDataFromElasticsearch($requestedParams)
            );
    }

    public function splitPage($records, $perPage, $page = 1) {
        $offset = ($page - 1) * $perPage;
        $pageRecords = array_slice($records, $offset, $perPage);
        
        $num = $offset;

        foreach ($pageRecords as $record) {
            $num = $num + 1;
            $record->num = $num;
        }

        return $pageRecords;
    }

    public function processRequest(): void {

        if (!config('elasticsearch.enabled')) {
            parent::processRequest();
            return;
        }

        $requestedParams = $this->validatedRequest();
        $pagination = $requestedParams['pagination'];

        $records = $this->getRecords($requestedParams);
        $total = count($records);

        $perPage = $pagination['per_page'];
        $page = $pagination['page'];

        $pagedRecords = $this->splitPage($records, $perPage, $page);

        $this->paginator = new LengthAwarePaginator(
            $pagedRecords,
            $total,
            $perPage,
            $page,
            [
                'path'  => request()->url(),
                'query' => [],
            ]
        );
        
        // Lọc loại thuộc tính
        // -> Nếu loại text thì dùng elasticsearch
        // -> Nếu option thì dùng cơ sở dũ liệu
    }
}