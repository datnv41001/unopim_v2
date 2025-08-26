<x-admin::layouts>
    <x-slot:title>
        Cào sản phẩm theo URL danh mục
    </x-slot:title>

    {!! view_render_event('unopim.admin.apify.scrape-category.before') !!}

    <div class="min-h-screen bg-gray-100">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pb-10">
            <div class="flex flex-col lg:flex-row -mx-0 lg:-mx-2">
                <!-- Form -->
                <div class="w-full lg:w-2/3 lg:px-2 mb-6 lg:mb-0">
                    <div class="bg-white border border-gray-200 rounded-lg shadow px-6 py-6">
                        <div class="mb-4">
                            <h2 class="text-xl font-semibold text-gray-900">Cấu hình cào dữ liệu</h2>
                            <p class="text-gray-600 text-sm">Điền thông tin cần thiết để bắt đầu</p>
                        </div>

                        <!-- Shop URL -->
                        <div class="mb-5">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                Shop URL <span class="text-red-600">*</span>
                            </label>
                            <input
                                type="url"
                                id="shopUrl"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-blue-600"
                                placeholder="https://example.com/category"
                                value="https://angsibike.en.alibaba.com/"
                                required
                            />
                            <p class="text-gray-500 text-xs mt-2">URL của trang danh mục sản phẩm cần cào dữ liệu</p>
                        </div>

                        <!-- Page Range -->
                        <div class="flex flex-col sm:flex-row sm:-mx-2">
                            <div class="sm:w-1/2 sm:px-2 mb-5 sm:mb-0">
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    Trang bắt đầu <span class="text-gray-500 font-normal">(tùy chọn)</span>
                                </label>
                                <input
                                    type="number"
                                    id="pageStart"
                                    min="1"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-blue-600"
                                    placeholder="1"
                                    value="1"
                                />
                            </div>
                            <div class="sm:w-1/2 sm:px-2">
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    Trang kết thúc <span class="text-gray-500 font-normal">(tùy chọn)</span>
                                </label>
                                <input
                                    type="number"
                                    id="pageEnd"
                                    min="1"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-blue-600"
                                    placeholder="20"
                                    value="20"
                                />
                            </div>
                        </div>

                        <!-- Delay -->
                        <div class="mt-5 flex flex-col sm:flex-row sm:-mx-2">
                            <div class="sm:w-1/2 sm:px-2 mb-5 sm:mb-0">
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    Độ trễ tối thiểu (ms) <span class="text-gray-500 font-normal">(tùy chọn)</span>
                                </label>
                                <input
                                    type="number"
                                    id="delayMin"
                                    min="0"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-blue-600"
                                    placeholder="500"
                                    value="500"
                                />
                                <p class="text-gray-500 text-xs mt-2">Thời gian chờ tối thiểu giữa các request</p>
                            </div>
                            <div class="sm:w-1/2 sm:px-2">
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    Độ trễ tối đa (ms) <span class="text-gray-500 font-normal">(tùy chọn)</span>
                                </label>
                                <input
                                    type="number"
                                    id="delayMax"
                                    min="0"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-blue-600"
                                    placeholder="1000"
                                    value="1000"
                                />
                                <p class="text-gray-500 text-xs mt-2">Thời gian chờ tối đa giữa các request</p>
                            </div>
                        </div>

                        <!-- Max Requests -->
                        <div class="mt-5">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                Số lượng request tối đa <span class="text-gray-500 font-normal">(tùy chọn)</span>
                            </label>
                            <input
                                type="number"
                                id="maxRequests"
                                min="1"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-blue-600"
                                placeholder="50000"
                                value="50000"
                            />
                            <p class="text-gray-500 text-xs mt-2">Giới hạn số lượng request để tránh quá tải</p>
                        </div>

                        <!-- Actions: canh TRÁI + khoảng cách rộng giữa 2 nút -->
                        <div class="mt-6 flex flex-row items-center">
                            <button
                                type="button"
                                onclick="resetForm()"
                                class="inline-block px-5 py-2 border border-gray-300 rounded-md text-gray-700 bg-white font-medium hover:bg-gray-50 mr-5"
                            >
                                Đặt lại
                            </button>
                            <button
                                type="button"
                                id="startBtn"
                                onclick="startScraping()"
                                class="inline-block px-6 py-2 text-white font-semibold rounded-md border border-blue-700 hover:bg-blue-700"
                                style="background:#2563eb;margin-left:16px"  {{-- đảm bảo có khoảng cách lớn + fallback màu --}}
                            >
                                <span id="btnText">Bắt đầu cào dữ liệu</span>
                            </button>
                        </div>

                        <!-- Status -->
                        <div id="statusMessage" class="mt-4 hidden">
                            <div id="statusContent" class="border rounded-md px-4 py-3">
                                <div class="flex">
                                    <svg id="statusIcon" class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"></svg>
                                    <div class="flex-1">
                                        <h3 id="statusTitle" class="text-sm font-semibold mb-1"></h3>
                                        <div id="statusText" class="text-sm text-gray-700"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- /Status -->
                    </div>
                </div>

                <!-- Tips -->
                <div class="w-full lg:w-1/3 lg:px-2">
                    <div class="bg-white border border-gray-200 rounded-lg shadow px-6 py-6">
                        <h3 class="text-lg font-semibold text-gray-900">Mẹo cấu hình nhanh</h3>
                        <ul class="mt-3 text-sm text-gray-700 list-disc ml-5">
                            <li>Phân trang hợp lý giúp giảm block IP (vd: 1–20).</li>
                            <li>Tăng <em>Độ trễ</em> nếu website chặn tần suất cao.</li>
                            <li>Theo dõi tiến trình qua <strong>Run ID</strong> sau khi bắt đầu.</li>
                        </ul>

                        <h4 class="mt-5 text-base font-semibold text-gray-900">Trạng thái / Lịch sử</h4>
                        <p class="text-sm text-gray-700 mt-1">Bảng lịch sử phía dưới chỉ hiển thị để xem, dữ liệu được đổ từ Controller.</p>
                    </div>
                </div>
            </div>

            <!-- History -->
            <div class="bg-white border border-gray-200 rounded-lg shadow px-6 py-6 mt-6">
                <div class="mb-4">
                    <h2 class="text-xl font-semibold text-gray-900">Lịch sử cào dữ liệu</h2>
                    <p class="text-sm text-gray-600">Theo dõi các hoạt động cào dữ liệu gần đây</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full table-fixed text-sm"> {{-- full width + table-fixed để header phủ hết --}}
                        <thead>
                            <tr class="bg-gray-50 text-gray-700">
                                <th class="px-4 py-3 text-left font-semibold">Thời gian</th>
                                <th class="px-4 py-3 text-left font-semibold">Shop URL</th>
                                <th class="px-4 py-3 text-left font-semibold">Trạng thái</th>
                                <th class="px-4 py-3 text-left font-semibold">Run ID</th>
                                <th class="px-4 py-3 text-left font-semibold">Thông tin chi tiết</th>
                            </tr>
                        </thead>
                        <tbody id="historyTableBody" class="divide-y divide-gray-100">
                            {{-- Đổ dữ liệu từ Controller tại đây --}}
                            {{-- Ví dụ:
                            @foreach($histories as $h)
                              <tr>
                                <td class="px-4 py-3">{{ $h->created_at }}</td>
                                <td class="px-4 py-3">{{ $h->shop_url }}</td>
                                <td class="px-4 py-3">{{ $h->status_text }}</td>
                                <td class="px-4 py-3">{{ $h->run_id }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ $h->details }}</td>
                              </tr>
                            @endforeach
                            --}}
                        </tbody>
                    </table>
                </div>

                <!-- Empty -->
                <div id="emptyState" class="text-center py-10">
                    <div class="w-14 h-14 mx-auto mb-3 rounded-full bg-gray-100 flex items-center justify-center">
                        <svg class="w-7 h-7 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-semibold text-gray-900">Chưa có lịch sử cào dữ liệu</h3>
                    <p class="text-gray-600">Bắt đầu cào dữ liệu để xem lịch sử hoạt động</p>
                </div>
            </div>
        </div>
    </div>

    {!! view_render_event('unopim.admin.apify.scrape-category.after') !!}

    @pushOnce('scripts')
    <script>
        // Giữ nguyên logic gọi Apify & status
        let isLoading = false;

        function resetForm() {
            document.getElementById('shopUrl').value = 'https://angsibike.en.alibaba.com/';
            document.getElementById('pageStart').value = '1';
            document.getElementById('pageEnd').value = '20';
            document.getElementById('delayMin').value = '500';
            document.getElementById('delayMax').value = '1000';
            document.getElementById('maxRequests').value = '50000';
            hideStatus();
        }

        function showStatus(type, title, message) {
            const wrap = document.getElementById('statusMessage');
            const box  = document.getElementById('statusContent');
            const icon = document.getElementById('statusIcon');
            const ttl  = document.getElementById('statusTitle');
            const txt  = document.getElementById('statusText');

            box.className = 'border rounded-md px-4 py-3';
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

        function hideStatus() {
            document.getElementById('statusMessage').classList.add('hidden');
        }

        function validateForm() {
            const shopUrl = document.getElementById('shopUrl').value.trim();
            if (!shopUrl) { showStatus('error','Lỗi xác thực','Vui lòng nhập Shop URL!'); return false; }

            const pageStart = parseInt(document.getElementById('pageStart').value);
            const pageEnd   = parseInt(document.getElementById('pageEnd').value);
            if (pageStart && pageEnd && pageStart > pageEnd) {
                showStatus('error','Lỗi xác thực','Trang bắt đầu không thể lớn hơn trang kết thúc!');
                return false;
            }

            const delayMin = parseInt(document.getElementById('delayMin').value);
            const delayMax = parseInt(document.getElementById('delayMax').value);
            if (delayMin && delayMax && delayMin > delayMax) {
                showStatus('error','Lỗi xác thực','Độ trễ tối thiểu không thể lớn hơn độ trễ tối đa!');
                return false;
            }
            return true;
        }

        async function startScraping() {
            if (isLoading) return;
            if (!validateForm()) return;

            isLoading = true;
            const startBtn = document.getElementById('startBtn');
            const btnText  = document.getElementById('btnText');

            startBtn.disabled = true;
            btnText.textContent = 'Đang cào dữ liệu...';
            hideStatus();

            try {
                showStatus('info','Đang xử lý','Đang gửi yêu cầu cào dữ liệu, vui lòng chờ...');

                const formData = {
                    shopUrl: document.getElementById('shopUrl').value.trim(),
                    pageStart: document.getElementById('pageStart').value || undefined,
                    pageEnd: document.getElementById('pageEnd').value || undefined,
                    delayMin: document.getElementById('delayMin').value || undefined,
                    delayMax: document.getElementById('delayMax').value || undefined,
                    maxRequestsPerCrawl: document.getElementById('maxRequests').value || undefined
                };
                Object.keys(formData).forEach(k => { if (!formData[k]) delete formData[k]; });
                if (formData.pageStart) formData.pageStart = parseInt(formData.pageStart);
                if (formData.pageEnd)   formData.pageEnd   = parseInt(formData.pageEnd);
                if (formData.delayMin)  formData.delayMin  = parseInt(formData.delayMin);
                if (formData.delayMax)  formData.delayMax  = parseInt(formData.delayMax);
                if (formData.maxRequestsPerCrawl) formData.maxRequestsPerCrawl = parseInt(formData.maxRequestsPerCrawl);

                const response = await fetch('https://api.apify.com/v2/acts/MC2I3B7Ypepecj2AQ/runs?token={{ config("apify.api_key") }}', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(formData)
                });
                const data = await response.json();

                if (response.ok && data.data && data.data.id) {
                    const runId = data.data.id;
                    showStatus('success','Thành công!',
                        'Đã bắt đầu cào dữ liệu thành công!<br>' +
                        '<strong>Run ID:</strong> ' + runId + '<br>' +
                        '<strong>Shop URL:</strong> ' + formData.shopUrl
                    );
                } else {
                    throw new Error('Server trả về lỗi: ' + JSON.stringify(data));
                }
            } catch (e) {
                console.error(e);
                showStatus('error','Lỗi khi cào dữ liệu',
                    'Không thể bắt đầu quá trình cào dữ liệu.<br><strong>Lỗi:</strong> ' + e.message);
            } finally {
                isLoading = false;
                startBtn.disabled = false;
                btnText.textContent = 'Bắt đầu cào dữ liệu';
            }
        }
    </script>
    @endPushOnce
</x-admin::layouts>
