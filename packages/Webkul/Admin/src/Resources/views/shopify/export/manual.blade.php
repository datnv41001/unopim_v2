<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.catalog.attribute-groups.index.title')
    </x-slot>
    <div class="content">
        <form action="{{ route('shopify.manual.export.products.export') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-primary">Export tất cả sản phẩm sang Shopify</button>
        </form>
    </div>
</x-admin::layouts>
