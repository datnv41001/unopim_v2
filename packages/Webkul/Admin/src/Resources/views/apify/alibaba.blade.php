<x-admin::layouts>
    <x-slot:title>
        Cào dữ liệu từ Alibaba
    </x-slot:title>

    {!! view_render_event('unopim.admin.apify.alibaba.before') !!}

    <div class="min-h-screen bg-gray-100">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <!-- Form Card -->
            <div class="max-w-4xl mx-auto mb-8">
                <div class="bg-white rounded-lg shadow border border-gray-200 px-6 py-6">
                    <div class="mb-4">
                        <h2 class="text-xl font-semibold text-gray-900">Cấu hình cào dữ liệu Alibaba</h2>
                        <p class="text-gray-600 text-sm">Nhập các URL sản phẩm Alibaba cần cào dữ liệu</p>
                    </div>

                    <!-- Product URLs Section -->
                    <div class="mb-5">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Product URLs <span class="text-red-600">*</span>
                        </label>
                        <div id="urlInputsContainer"><!-- các ô URL sẽ chèn vào đây --></div>
                        <button
                            onclick="addUrlField()"
                            type="button"
                            class="mt-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-md border border-gray-300 hover:bg-gray-200 font-medium inline-flex items-center"
                        >
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                            </svg>
                            Thêm URL
                        </button>
                        <p class="text-xs text-gray-500 mt-2">Nhập URL sản phẩm Alibaba cần cào dữ liệu</p>
                    </div>

                    <!-- Action Buttons (canh trái + cách nhau rộng) -->
                    <div class="mt-6 flex flex-row items-center">
                        <button
                            onclick="resetForm()"
                            type="button"
                            class="px-5 py-2 border border-gray-300 text-gray-700 rounded-md bg-white hover:bg-gray-50 font-medium"
                        >
                            Đặt lại
                        </button>
                        <button
                            onclick="startScraping()"
                            id="startBtn"
                            type="button"
                            class="ml-5 px-6 py-2 text-white font-semibold rounded-md border border-orange-700 hover:bg-orange-700"
                            style="background:#EA580C;margin-left:16px"  {{-- fallback màu nền nếu tailwind màu không ăn --}}
                        >
                            <span id="btnText">Bắt đầu cào dữ liệu</span>
                        </button>
                    </div>
                </div>

                <!-- Status Messages -->
                <div id="statusMessage" class="mt-4 hidden">
                    <div id="statusContent" class="rounded-md p-4 border">
                        <div class="flex items-start">
                            <svg id="statusIcon" class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"></svg>
                            <div class="flex-1">
                                <h3 id="statusTitle" class="text-sm font-semibold mb-1"></h3>
                                <div id="statusText" class="text-sm"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- History Table -->
            <div class="max-w-6xl mx-auto">
                <div class="bg-white rounded-lg shadow border border-gray-200 overflow-hidden px-6 py-6">
                    <div class="p-6 border-b border-gray-200 pb-4">
                        <h2 class="text-xl font-semibold text-gray-900">Lịch sử cào dữ liệu Alibaba</h2>
                        <p class="text-sm text-gray-600 mt-1">Theo dõi các hoạt động cào dữ liệu từ Alibaba gần đây</p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full table-fixed text-sm">
                            <thead class="bg-gray-50">
                                <tr class="text-gray-700">
                                    <th class="px-6 py-3 text-left font-semibold">Thời gian</th>
                                    <th class="px-6 py-3 text-left font-semibold">Actor</th>
                                    <th class="px-6 py-3 text-left font-semibold">Số URL</th>
                                    <th class="px-6 py-3 text-left font-semibold">Trạng thái</th>
                                    <th class="px-6 py-3 text-left font-semibold">Run ID</th>
                                    <th class="px-6 py-3 text-left font-semibold">Thông tin chi tiết</th>
                                </tr>
                            </thead>
                            <tbody id="historyTableBody" class="divide-y divide-gray-100">
                                <!-- Rows injected by JS -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Empty State -->
                    <div id="emptyState" class="p-10 text-center">
                        <div class="w-14 h-14 mx-auto mb-3 bg-gray-100 rounded-full flex items-center justify-center">
                            <svg class="w-7 h-7 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9v-9m0-9v9m0 9c-5 0-9-4-9-9s4-9 9-9"></path>
                            </svg>
                        </div>
                        <h3 class="text-base font-semibold text-gray-900 mb-1">Chưa có lịch sử cào dữ liệu Alibaba</h3>
                        <p class="text-sm text-gray-600">Bắt đầu cào dữ liệu để xem lịch sử hoạt động</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {!! view_render_event('unopim.admin.apify.alibaba.after') !!}

    @pushOnce('scripts')
    <script>
        // ====== JS an toàn cho Tailwind cũ (không dùng animate-spin, ring, gap...) ======
        let isLoading = false;
        let urlFieldCount = 0;

        document.addEventListener('DOMContentLoaded', function () {
            addUrlField(); // thêm ô URL đầu tiên
            loadAndDisplayHistory();
        });

        // Thêm 1 dòng URL
        function addUrlField() {
            urlFieldCount++;
            const c = document.getElementById('urlInputsContainer');
            const row = document.createElement('div');
            row.className = 'flex items-start mb-3';
            row.id = 'urlField-' + urlFieldCount;

            row.innerHTML = ''
              + '<div class="flex-1 mr-3">'
              + '  <input type="url" id="productUrl-'+urlFieldCount+'"'
              + '    class="w-full px-3 py-2 rounded-md border border-gray-300 focus:outline-none focus:border-orange-500"'
              + '    placeholder="Dán URL sản phẩm Alibaba..." required>'
              + '</div>'
              + '<button type="button" onclick="removeUrlField('+urlFieldCount+')"'
              + '  class="px-3 py-2 text-red-600 rounded-md hover:bg-red-50 border border-transparent"'
              + (urlFieldCount === 1 ? ' disabled' : '') + '>'
              + '  <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">'
              + '    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>'
              + '  </svg>'
              + '</button>';

            c.appendChild(row);
        }

        function removeUrlField(id) {
            const el = document.getElementById('urlField-' + id);
            if (el) el.parentNode.removeChild(el);
        }

        function resetForm() {
            const c = document.getElementById('urlInputsContainer');
            c.innerHTML = '';
            urlFieldCount = 0;
            addUrlField();
            hideStatus();
        }

        // Status helpers
        function showStatus(type, title, message) {
            const wrap = document.getElementById('statusMessage');
            const box  = document.getElementById('statusContent');
            const icon = document.getElementById('statusIcon');
            const ttl  = document.getElementById('statusTitle');
            const txt  = document.getElementById('statusText');

            box.className = 'rounded-md p-4 border';
            icon.className = 'w-5 h-5 mr-2';
            wrap.classList.remove('hidden');

            if (type === 'success') {
                box.className += ' bg-green-100 border-green-200';
                icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>';
            } else if (type === 'error') {
                box.className += ' bg-red-100 border-red-200';
                icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>';
            } else {
                box.className += ' bg-blue-100 border-blue-200';
                icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>';
            }

            ttl.textContent = title;
            txt.innerHTML   = message;
        }
        function hideStatus(){ document.getElementById('statusMessage').classList.add('hidden'); }

        // Helpers
        function getProductUrls() {
            const urls = [];
            var fields = document.querySelectorAll('[id^="productUrl-"]');
            for (var i=0;i<fields.length;i++) {
                var v = fields[i].value.trim();
                if (v) urls.push(v);
            }
            return urls;
        }

        function validateForm() {
            const urls = getProductUrls();

            if (urls.length === 0) { showStatus('error','Lỗi xác thực','Vui lòng nhập ít nhất một URL sản phẩm!'); return false; }

            for (var i=0;i<urls.length;i++) {
                if (urls[i].indexOf('alibaba.com') === -1) {
                    showStatus('error','Lỗi xác thực','URL thứ ' + (i+1) + ' không phải URL Alibaba hợp lệ!');
                    return false;
                }
            }
            return true;
        }

        // Start scraping
        async function startScraping() {
            if (isLoading) return;
            if (!validateForm()) return;

            isLoading = true;
            const btn = document.getElementById('startBtn');
            const txt = document.getElementById('btnText');
            btn.disabled = true;
            txt.textContent = 'Đang cào dữ liệu...';
            hideStatus();

            try {
                showStatus('info','Đang xử lý','Đang gửi yêu cầu cào dữ liệu từ Alibaba, vui lòng chờ...');

                const urls = getProductUrls();
                const actorId = 'gCNsnFU0PGCnHKSTi'; // Actor ID cho Alibaba từ logic gốc

                const formData = { productUrls: urls };

                const resp = await fetch(`https://api.apify.com/v2/acts/${actorId}/runs?token={{ config("apify.api_key") }}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(formData)
                });
                const data = await resp.json();

                if (resp.ok && data.data && data.data.id) {
                    const runId = data.data.id;
                    showStatus('success','Thành công!',
                        'Đã bắt đầu cào dữ liệu từ Alibaba!<br>'
                        + '<strong>Actor ID:</strong> ' + actorId + '<br>'
                        + '<strong>Run ID:</strong> ' + runId + '<br>'
                        + '<strong>Số URL:</strong> ' + urls.length
                    );

                    saveToRecentActivity({
                        id: Date.now(),
                        actorId: 'Alibaba Actor',
                        urls: urls,
                        urlCount: urls.length,
                        status: 'running',
                        statusText: 'Đang chạy',
                        runId: runId,
                        createdAt: new Date().toLocaleString('vi-VN')
                    });

                    loadAndDisplayHistory();
                } else {
                    throw new Error('Server trả về lỗi: ' + JSON.stringify(data));
                }
            } catch (e) {
                console.error('Lỗi khi cào dữ liệu:', e);
                showStatus('error','Lỗi khi cào dữ liệu',
                    'Không thể bắt đầu quá trình cào dữ liệu từ Alibaba.<br><strong>Lỗi:</strong> ' + e.message);
            } finally {
                isLoading = false;
                btn.disabled = false;
                txt.textContent = 'Bắt đầu cào dữ liệu';
            }
        }

        // Lưu/Load lịch sử (localStorage) – chỉ xem
        function saveToRecentActivity(a){
            try{
                const saved = localStorage.getItem('alibaba-scrape-activity');
                let arr = saved ? JSON.parse(saved) : [];
                arr.unshift(a);
                if (arr.length > 50) arr = arr.slice(0,50);
                localStorage.setItem('alibaba-scrape-activity', JSON.stringify(arr));
            }catch(e){console.error(e);}
        }

        function loadAndDisplayHistory(){
            try{
                const saved = localStorage.getItem('alibaba-scrape-activity');
                const activities = saved ? JSON.parse(saved) : [];
                const body = document.getElementById('historyTableBody');
                const empty = document.getElementById('emptyState');

                if (!activities.length){
                    body.innerHTML = '';
                    empty.classList.remove('hidden');
                    return;
                }
                empty.classList.add('hidden');
                body.innerHTML = '';
                for (var i=0;i<activities.length;i++){
                    body.appendChild(createHistoryRow(activities[i]));
                }
            }catch(e){console.error(e);}
        }

        function createHistoryRow(activity){
            const tr = document.createElement('tr');
            tr.className = 'hover:bg-gray-50';
            tr.innerHTML = ''
              + '<td class="px-6 py-3"><div class="text-sm font-medium text-gray-900">'+activity.createdAt+'</div></td>'
              + '<td class="px-6 py-3"><div class="text-sm font-medium text-gray-900">'+activity.actorId+'</div></td>'
              + '<td class="px-6 py-3"><div class="text-sm font-medium text-gray-900">'+activity.urlCount+'</div></td>'
              + '<td class="px-6 py-3">'+getStatusBadge(activity.status)+'</td>'
              + '<td class="px-6 py-3"><div class="text-sm font-mono text-gray-700">'+(activity.runId || 'N/A')+'</div></td>'
              + '<td class="px-6 py-3"><div class="text-sm text-gray-700">'+getActivityDetails(activity)+'</div></td>';
            return tr;
        }

        function getStatusBadge(status){
            if (status === 'running') return '<span class="inline-block px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800">Đang chạy</span>';
            if (status === 'success') return '<span class="inline-block px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">Hoàn thành</span>';
            if (status === 'error')   return '<span class="inline-block px-2 py-1 text-xs rounded-full bg-red-100 text-red-800">Lỗi</span>';
            return '<span class="inline-block px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800">Chờ xử lý</span>';
        }

        function getActivityDetails(a){
            var arr = [];
            if (a.urlCount) arr.push('Số URL: ' + a.urlCount);
            if (a.urls && a.urls.length){
                var first = a.urls[0];
                if (first.length > 50) first = first.substring(0,50) + '...';
                arr.push('URL đầu: ' + first);
            }
            return arr.length ? arr.join(' • ') : 'Không có thông tin chi tiết';
        }
    </script>
    @endPushOnce
</x-admin::layouts>
