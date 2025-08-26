<x-admin::layouts>
    <x-slot:title>
        Odoo Logs
    </x-slot:title>
    <div class="flex flex-col min-h-[80vh] pt-10 bg-gray-50">
    <h2 class="font-semibold mb-3">Lịch sử đồng bộ</h2>
        <div class="w-full overflow-x-auto">
            <table class="w-full max-w-[1600px] min-w-[800px] mx-auto mt-8 bg-white rounded-lg shadow border border-gray-200">
                <thead>
                    <tr class="bg-gray-100 text-gray-600 text-sm leading-normal">
                        <th class="px-4 py-3 font-bold text-left w-[50px]">ID</th>
                        <th class="px-4 py-3 font-bold text-left w-[100px]">Ngày / Thời gian</th>
                        <th class="px-4 py-3 font-bold text-left w-[200px]">Mô tả</th>
                        <th class="px-4 py-3 font-bold text-left w-[150px]">Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    @if (!empty($logs) && $logs->count())
                        @foreach ($logs as $i => $error)
                            <tr class="hover:bg-gray-50 border-b border-gray-100">
                                <td class="px-4 py-3 font-mono text-sm text-gray-700">
                                    {{ $logs->firstItem() + $i }}
                                </td>
                                <td class="px-4 py-3 font-mono text-sm text-gray-700">
                                {{ \Carbon\Carbon::parse($error->ngay)->format('d/m/Y H:i:s') }}
                                </td>
                                <td class="px-4 py-3 text-gray-700">
                                    {{ $error->mo_ta }}
                                </td>
                                <td class="px-4 py-3 flex items-center gap-2 font-semibold 
                                    @if($error->trang_thai == 'Thành công') text-green-600
                                    @elseif($error->trang_thai == 'Thất bại') text-red-600
                                    @else text-black-600 @endif">
                                    <span>{{ $error->trang_thai }}</span>
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="4" class="px-3 py-3 text-center italic text-gray-400 bg-gray-50">Không có bản ghi nào.</td>
                        </tr>
                    @endif
                </tbody>
            </table>
            @if (!empty($logs) && $logs->hasPages())
                <div class="mt-6 flex justify-center">
                    {{ $logs->links('pagination::tailwind') }}
                </div>
            @endif
        </div>
    </div>
</x-admin::layouts>
