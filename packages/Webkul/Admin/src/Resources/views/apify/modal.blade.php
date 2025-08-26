<!-- Import và sử dụng component VueJS modal nhập dữ liệu -->
<v-actor-modal></v-actor-modal>

<!-- Button Craw data mở modal JS thuần -->
<button type="button"
    class="inline-flex w-full max-w-max cursor-pointer appearance-none items-center justify-between rounded-md border dark:border-cherry-800 bg-white dark:bg-cherry-900 px-2.5 py-1.5 text-center leading-6 text-gray-600 dark:text-gray-300 transition-all marker:shadow hover:border-gray-400 dark:hover:border-gray-400 focus:border-gray-400 dark:focus:border-gray-400 mr-2"
    onclick="document.getElementById('modalActors').style.display='flex'">
    <svg width="16" height="16" fill="currentColor" style="margin-right:6px;vertical-align:middle;"
        viewBox="0 0 16 16">
        <path
            d="M8 0C3.58 0 0 1.79 0 4v8c0 2.21 3.58 4 8 4s8-1.79 8-4V4c0-2.21-3.58-4-8-4zm0 1c4.08 0 7 1.61 7 3s-2.92 3-7 3-7-1.61-7-3 2.92-3 7-3zm7 7.08c0 1.39-2.92 3-7 3s-7-1.61-7-3V6.92C2.42 8.13 5.08 9 8 9s5.58-.87 7-2.08v1.16zm0 3c0 1.39-2.92 3-7 3s-7-1.61-7-3v-1.16C2.42 11.13 5.08 12 8 12s5.58-.87 7-2.08v1.16z" />
    </svg>
    Nhập dữ liệu
</button>
<x-admin::datagrid.manage-columns />

<!-- Modal Chọn Actor -->
<div id="modalActors" data-apify-token="{{ env('APIFY_API_KEY') }}"
    style="display:none;position:fixed;inset:0;z-index:9999;align-items:center;justify-content:center;background:rgba(0,0,0,0.5);">
    <div style="background:#fff;border-radius:8px;padding:24px;max-width:400px;width:100%;margin:auto;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <h2 style="font-size:20px;font-weight:bold;">Chọn Actor</h2>
            <button onclick="document.getElementById('modalActors').style.display='none'"
                style="font-size:24px;background:none;border:none;">&times;</button>
        </div>
        <!-- Nút chọn Actor -->
        <div style="margin-bottom:16px;position:relative;">
            <!-- Dropdown Actor -->
            <button id="actorDropdownBtn" type="button"
                style="width:100%;padding:8px;border-radius:4px;border:1px solid #ccc;text-align:left;position:relative;">
                <span id="actorDropdownLabel">Chọn Actor</span>
                <span style="float:right;">▼</span>
            </button>
            <div id="actorDropdownList"
                style="display:none;position:absolute;z-index:10000;background:#fff;border:1px solid #ccc;width:100%;border-radius:4px;box-shadow:0 2px 8px rgba(0,0,0,0.1);">
                <div class="actor-option" data-actor="category" style="padding:8px;cursor:pointer;">Cào sản phẩm theo
                    url danh mục</div>
                <div class="actor-option" data-actor="alibaba" style="padding:8px;cursor:pointer;">Alibaba 1 hoặc Nhiều
                    URL</div>
                <div class="actor-option" data-actor="inax" style="padding:8px;cursor:pointer;">Inax 1 hoặc Nhiều URL
                </div>
            </div>
            <!-- Đảm bảo container nằm ngoài dropdown -->
            <div id="actorInputContainer" style="margin-bottom:16px; margin-top: 10px;"></div>
            <button id="btnStartCrawl"
                style="width:100%;padding:10px 0;background:#7c3aed;color:#fff;border:none;border-radius:4px;font-weight:bold;">
                Bắt đầu
            </button>
        </div>
    </div>
</div>

@pushOnce('scripts')
    @include('admin::apify.services')
@endPushOnce
