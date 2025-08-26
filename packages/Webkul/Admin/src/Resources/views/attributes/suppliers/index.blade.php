<x-admin::layouts>
    <x-slot:title>
        Danh sách nhà cung cấp
    </x-slot>

    <div class="flex gap-4 justify-between items-center max-sm:flex-wrap">
        <p class="text-xl text-gray-800 dark:text-slate-50 font-bold">
            Danh sách nhà cung cấp
        </p>

    </div>

    <x-admin::datagrid
        src="{{ route('admin.suppliers.index') }}" 
    >

    <template #body="{ columns, records, performAction, applied, actions, isLoading }">
        <template v-if="isLoading">
            <x-admin::shimmer.datagrid.table.body :isMultiRow="true" />
        </template>

        <template v-else>
            <div 
                v-for="record in records"
                class="row grid gap-2.5 items-center px-4 py-4 border-b dark:border-cherry-800 text-gray-600 dark:text-gray-300 transition-all hover:bg-violet-50 hover:bg-opacity-30 dark:hover:bg-cherry-800"
                :style="'grid-template-columns: 1fr repeat(' + (actions.length ? columns.length : (columns.length -1 )) + ', 1fr)'"
            >
                <p v-text="record.num"></p>
                <p>
                    <a :href="`{{ route('admin.catalog.products.index') }}?filters[supplier][0]=${encodeURIComponent(record.name)}`">
                        <span v-text="record.name"></span>
                    </a>
                </p>
                <p>
                    <a :href="`{{ route('admin.catalog.products.index') }}?filters[supplier][0]=${encodeURIComponent(record.name)}`">
                        <span v-text="record.product_count"></span>
                    </a>
                </p>

                <div class="flex justify-end">
                    <span
                        class="cursor-pointer rounded-md p-1.5 text-2xl transition-all hover:bg-violet-100 dark:hover:bg-gray-800 max-sm:place-self-center"
                        :class="action.icon"
                        v-text="!action.icon ? action.title : ''"
                        v-for="action in record.actions"
                        :title="action.title ?? ''"
                        @click="performAction(action)"
                    >
                    </span>
                </div>
            </div>

        </template>
    </template>

    </x-admin::datagrid>
</x-admin::layouts>