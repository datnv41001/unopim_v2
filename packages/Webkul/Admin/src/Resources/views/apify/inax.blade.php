<x-admin::layouts>
    <x-slot:title>
        Cào dữ liệu từ Inax
    </x-slot:title>

    {!! view_render_event('unopim.admin.apify.inax.before') !!}

    <div class="min-h-screen bg-gray-100">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <!-- Form Card -->
            <div class="max-w-4xl mx-auto mb-8">
                <div class="bg-white border border-gray-200 rounded-lg shadow px-6 py-6">
                    <div class="mb-4">
                        <h2 class="text-xl font-semibold text-gray-900">Cấu hình cào dữ liệu Inax</h2>
                        <p class="text-sm text-gray-600">Nhập các URL sản phẩm Inax cần cào dữ liệu</p>
                    </div>

                    <!-- Product URLs Section -->
                    <div class="mb-5">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Product URLs <span class="text-red-600">*</span>
                        </label>
                        <div id="urlInputsContainer"><!-- URL input rows here --></div>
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
                        <p class="text-xs text-gray-500 mt-2">Nhập URL sản phẩm Inax cần cào dữ liệu</p>
                    </div>

                    <!-- Actions (left-aligned + spacing) -->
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
                            class="ml-5 px-6 py-2 text-white font-semibold rounded-md border border-teal-700 hover:bg-teal-700"
                            style="background:#0d9488;margin-left:16px"  {{-- fallback màu nền teal --}}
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
                <div class="bg-white border border-gray-200 rounded-lg shadow overflow-hidden px-6 py-6">
                    <div class="p-6 border-b border-gray-200 pb-4">
                        <h2 class="text-xl font-semibold text-gray-900">Lịch sử cào dữ liệu Inax</h2>
                        <p class="text-sm text-gray-600 mt-1">Theo dõi các hoạt động cào dữ liệu từ Inax gần đây</p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full table-fixed text-sm">
                            <thead class="bg-gray-50">
                                <tr class="text-gray-700">
                                    <th class="px-4 py-3 text-left font-semibold">Thời gian</th>
                                    <th class="px-4 py-3 text-left font-semibold">Actor</th>
                                    <th class="px-4 py-3 text-left font-semibold">Số URL</th>
                                    <th class="px-4 py-3 text-left font-semibold">Trạng thái</th>
                                    <th class="px-4 py-3 text-left font-semibold">Run ID</th>
                                    <th class="px-4 py-3 text-left font-semibold">Thông tin chi tiết</th>
                                </tr>
                            </thead>
                            <tbody id="historyTableBody" class="divide-y divide-gray-200">
                                <!-- Rows are inserted by JS -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Empty State -->
                    <div id="emptyState" class="p-10 text-center">
                        <div class="w-14 h-14 mx-auto mb-3 bg-gray-100 rounded-full flex items-center justify-center">
                            <svg class="w-7 h-7 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                            </svg>
                        </div>
                        <h3 class="text-base font-semibold text-gray-900 mb-1">Chưa có lịch sử cào dữ liệu Inax</h3>
                        <p class="text-sm text-gray-600">Bắt đầu cào dữ liệu để xem lịch sử hoạt động</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {!! view_render_event('unopim.admin.apify.inax.after') !!}

    @pushOnce('scripts')
    <style>
        /* Fallback spinner cho Tailwind cũ */
        @keyframes spin { from {transform: rotate(0)} to {transform: rotate(360deg)} }
    </style>
    <script>
        // ===== JS an toàn cho Tailwind cũ =====
        let isLoading = false;
        let urlFieldCount = 0;

        document.addEventListener('DOMContentLoaded', function () {
            addUrlField();
            loadAndDisplayHistory();
        });

        // Add URL row (không dùng gap, dùng mr-3 + mb-3)
        function addUrlField() {
            urlFieldCount++;
            const container = document.getElementById('urlInputsContainer');
            const row = document.createElement('div');
            row.className = 'flex items-start mb-3';
            row.id = 'urlField-' + urlFieldCount;

            row.innerHTML =
                '<div class="flex-1 mr-3">' +
                    '<input type="url" id="productUrl-' + urlFieldCount + '"' +
                    ' class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-teal-500"' +
                    ' placeholder="Dán URL sản phẩm Inax..." required>' +
                '</div>' +
                '<button type="button" onclick="removeUrlField(' + urlFieldCount + ')"' +
                ' class="px-3 py-2 text-red-600 rounded-md hover:bg-red-50 border border-transparent"' +
                (urlFieldCount === 1 ? ' disabled' : '') + '>' +
                    '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">' +
                        '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>' +
                    '</svg>' +
                '</button>';

            container.appendChild(row);
        }

        function removeUrlField(id) {
            const el = document.getElementById('urlField-' + id);
            if (el) el.parentNode.removeChild(el);
        }

        function resetForm() {
            const container = document.getElementById('urlInputsContainer');
            container.innerHTML = '';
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
            txt.innerHTML = message;
        }
        function hideStatus(){ document.getElementById('statusMessage').classList.add('hidden'); }

        // Helpers
        function getProductUrls() {
            const urls = [];
            var fields = document.querySelectorAll('[id^="productUrl-"]');
            for (var i = 0; i < fields.length; i++) {
                var u = fields[i].value.trim();
                if (u) urls.push(u);
            }
            return urls;
        }

        function validateForm() {
            const urls = getProductUrls();

            if (!urls.length) { showStatus('error','Lỗi xác thực','Vui lòng nhập ít nhất một URL sản phẩm!'); return false; }

            for (var i=0;i<urls.length;i++) {
                if (urls[i].indexOf('inax.com') === -1 && urls[i].indexOf('inax.co.jp') === -1) {
                    showStatus('error','Lỗi xác thực','URL thứ ' + (i+1) + ' không phải URL Inax hợp lệ!');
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
            const startBtn = document.getElementById('startBtn');
            const btnText  = document.getElementById('btnText');

            startBtn.disabled = true;
            btnText.innerHTML = '<svg class="w-4 h-4 mr-2 inline" style="animation:spin 1s linear infinite" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4z"></path></svg>Đang cào dữ liệu...';

            hideStatus();

            try {
                showStatus('info','Đang xử lý','Đang gửi yêu cầu cào dữ liệu từ Inax, vui lòng chờ...');

                const urls = getProductUrls();
                const actorId = 'AAEj5j1Dc63Iwo58V'; // Actor ID cho Inax từ logic gốc

                const formData = { productUrls: urls };

                const response = await fetch(`https://api.apify.com/v2/acts/${actorId}/runs?token={{ config("apify.api_key") }}`, {
                    method: 'POST',
                    headers: { 'Content-Type':'application/json' },
                    body: JSON.stringify(formData)
                });
                const data = await response.json();

                if (response.ok && data.data && data.data.id) {
                    const runId = data.data.id;
                    showStatus('success','Thành công!',
                        'Đã bắt đầu cào dữ liệu từ Inax thành công!<br>'
                        + '<strong>Actor ID:</strong> ' + actorId + '<br>'
                        + '<strong>Run ID:</strong> ' + runId + '<br>'
                        + '<strong>Số URL:</strong> ' + urls.length
                    );

                    saveToRecentActivity({
                        id: Date.now(),
                        actorId: 'Inax Actor',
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
                    'Không thể bắt đầu quá trình cào dữ liệu từ Inax.<br><strong>Lỗi:</strong> ' + e.message);
            } finally {
                isLoading = false;
                startBtn.disabled = false;
                btnText.textContent = 'Bắt đầu cào dữ liệu';
            }
        }

        // History (localStorage) – chỉ xem
        function saveToRecentActivity(a){
            try{
                const saved = localStorage.getItem('inax-scrape-activity');
                let arr = saved ? JSON.parse(saved) : [];
                arr.unshift(a);
                if (arr.length > 50) arr = arr.slice(0,50);
                localStorage.setItem('inax-scrape-activity', JSON.stringify(arr));
            }catch(e){ console.error(e); }
        }

        function loadAndDisplayHistory(){
            try{
                const saved = localStorage.getItem('inax-scrape-activity');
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
            }catch(e){ console.error(e); }
        }

        function createHistoryRow(activity){
            const tr = document.createElement('tr');
            tr.className = 'hover:bg-gray-50';
            tr.innerHTML =
                '<td class="px-4 py-3"><div class="text-sm font-medium text-gray-900">'+activity.createdAt+'</div></td>' +
                '<td class="px-4 py-3"><div class="text-sm font-medium text-gray-900">'+activity.actorId+'</div></td>' +
                '<td class="px-4 py-3"><div class="text-sm font-medium text-gray-900">'+activity.urlCount+'</div></td>' +
                '<td class="px-4 py-3">'+getStatusBadge(activity.status)+'</td>' +
                '<td class="px-4 py-3"><div class="text-sm font-mono text-gray-700">'+(activity.runId || 'N/A')+'</div></td>' +
                '<td class="px-4 py-3"><div class="text-sm text-gray-700">'+getActivityDetails(activity)+'</div></td>';
            return tr;
        }

        function getStatusBadge(status){
            if (status === 'running') return '<span class="inline-block px-2 py-1 text-xs rounded bg-blue-100 text-blue-800">Đang chạy</span>';
            if (status === 'success') return '<span class="inline-block px-2 py-1 text-xs rounded bg-green-100 text-green-800">Hoàn thành</span>';
            if (status === 'error')   return '<span class="inline-block px-2 py-1 text-xs rounded bg-red-100 text-red-800">Lỗi</span>';
            return '<span class="inline-block px-2 py-1 text-xs rounded bg-yellow-100 text-yellow-800">Chờ xử lý</span>';
        }

        function getActivityDetails(a){
            var d = [];
            if (a.urlCount) d.push('Số URL: ' + a.urlCount);
            if (a.urls && a.urls.length){
                var f = a.urls[0];
                if (f.length > 50) f = f.substring(0,50) + '...';
                d.push('URL đầu: ' + f);
            }
            return d.length ? d.join(' • ') : 'Không có thông tin chi tiết';
        }
    </script>
    @endPushOnce
</x-admin::layouts>
