<x-admin::layouts>
    <x-slot:title>
        Đồng bộ sản phẩm từ UnoPIM sang Odoo
    </x-slot:title>

    {!! view_render_event('unopim.admin.odoo.sync.before') !!}

    <v-odoo-sync></v-odoo-sync>

    {!! view_render_event('unopim.admin.odoo.sync.after') !!}

    @pushOnce('styles')
    <style>
        .fade-enter-active, .fade-leave-active { transition: opacity .45s; }
        .fade-enter-from, .fade-leave-to { opacity: 0; }
        .fade-enter-to, .fade-leave-from { opacity: 1; }
        .glow {
            box-shadow: 0 0 0 0 #fff, 0 6px 32px 0 #6d28d960, 0 1.5px 6px 0 #a78bfa50;
        }
        .btn-odoo{
            background: #6d28d9;
            width: 25%;
            margin: 0 auto
        }
        .bg-odoo-import{
            height: 80vh;
        }
    </style>
    @endPushOnce

    @pushOnce('scripts')
    <script type="text/x-template" id="v-odoo-sync-template">
        <div class="flex bg-odoo-import items-center justify-center bg-gradient-to-tr from-[#ede9fe] via-[#f0f5ff] to-[#faf5ff] relative">
            <!-- Glow Decoration -->
            <div class="absolute top-0 left-0 w-full h-full z-0 pointer-events-none select-none">
                <div class="absolute left-[-90px] top-[16%] w-80 h-80 rounded-full bg-gradient-to-tr from-[#c7a5fa66] to-[#6d28d922] blur-3xl opacity-70 animate-pulse"></div>
                <div class="absolute right-[-100px] bottom-[8%] w-72 h-72 rounded-full bg-gradient-to-tr from-[#6d28d9cc] via-[#a78bfa77] to-transparent blur-3xl opacity-60 animate-pulse-slow"></div>
            </div>
            <!-- Main Card -->
            <div class="w-full max-w-md relative z-10 rounded-3xl glassmorph px-7 pt-7 pb-6 shadow-2xl border-0 ring-2 ring-[#a78bfa55] bg-white/70 backdrop-blur-xl">
                <div class="flex flex-col items-center mb-5">
                    <div class="mb-2">
                        <svg width="58" height="58" fill="none" viewBox="0 0 60 60">
                            <circle cx="30" cy="30" r="30" fill="url(#g1)" opacity="0.22"/>
                            <defs>
                                <linearGradient id="g1" x1="0" y1="0" x2="60" y2="60" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#6d28d9"/>
                                    <stop offset="1" stop-color="#a78bfa"/>
                                </linearGradient>
                            </defs>
                            <path d="M30 15v18M30 15l7 7M30 15l-7 7" stroke="url(#g1)" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                            <rect x="16" y="36" width="28" height="10" rx="4" fill="url(#g1)" opacity="0.16"/>
                        </svg>
                    </div>
                    <h2 class="font-extrabold text-2xl text-[#6d28d9] text-center drop-shadow-sm tracking-tight mb-0.5">
                        Đồng bộ sản phẩm <br class="sm:hidden">UnoPIM → Odoo
                    </h2>
                </div>
                <p class="text-purple-800/80 text-[0.99rem] mb-6 text-center font-medium leading-relaxed">
                    Đẩy toàn bộ sản phẩm từ <span class="font-bold text-[#6d28d9]">UnoPIM</span> lên <span class="font-bold text-[#a78bfa]">Odoo</span> chỉ với 1 click.<br>
                    <span class="block text-xs text-[#a78bfa] mt-1">Thao tác nhanh, an toàn &amp; đồng bộ hóa dữ liệu!</span>
                </p>
                <button
                    type="button"
                    class="btn-odoo w-full flex justify-center items-center gap-2 py-3 mt-2 mb-1 rounded-full bg-gradient-to-tr from-[#6d28d9] via-[#8b5cf6] to-[#a78bfa] text-white font-semibold text-lg shadow-xl hover:scale-105 focus:outline-none focus:ring-2 focus:ring-[#a78bfa88] active:scale-98 transition-all duration-150 glow"
                    :disabled="isLoading"
                    @click="runSync"
                >
                    <svg v-if="isLoading" class="animate-spin w-8 h-8 mr-1 text-[#6d28d9]" style="width:32px;height:32px;" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4z"></path>
                    </svg>
                    <span v-if="isLoading">Đang đồng bộ...</span>
                    <span v-else>
                        <svg class="inline w-7 h-7 mr-1 -mt-1" style="width:32px;height: 32px;margin: 0 auto;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4.5 17.25v1.5A2.25 2.25 0 006.75 21h10.5a2.25 2.25 0 002.25-2.25v-1.5M8.25 12l3.75 3.75m0 0l3.75-3.75m-3.75 3.75V3" />
                        </svg>
                        Bắt đầu Đồng bộ
                    </span>
                </button>

                <transition name="fade">
                <div v-if="result.message" class="mt-7">
                    <div v-if="result.isError"
                        class="bg-[#fff0f6] border border-[#fba5b5] text-[#e11d48] rounded-xl px-4 py-3 text-base flex items-center gap-2 shadow">
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2"/>
                            <line x1="12" y1="8" x2="12" y2="12"/>
                            <circle cx="12" cy="16" r="1" fill="currentColor"/>
                        </svg>
                        <span v-html="result.message"></span>
                    </div>
                    <div v-else
                        class="bg-gradient-to-br from-[#ede9fe] to-[#f1eaff] border border-[#a78bfa] text-[#6d28d9] rounded-xl px-4 py-3 text-base flex items-center gap-2 shadow">
                        <svg class="w-5 h-5 flex-shrink-0 text-[#6d28d9]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2"/>
                            <path stroke="currentColor" stroke-width="2" d="M8 12l2 2l4 -4"/>
                        </svg>
                        <span v-html="result.message"></span>
                    </div>
                </div>
                </transition>
            </div>
        </div>
    </script>
    

    <script type="module">
        app.component('v-odoo-sync', {
            template: '#v-odoo-sync-template',
            data() {
                return {
                    isLoading: false,
                    result: {
                        isError: false,
                        message: '',
                    },
                }
            },
            methods: {
                runSync() {
                    this.isLoading = true;
                    this.result.message = '<span class=\'italic\'>Đang gửi yêu cầu, vui lòng chờ...</span>';
                    this.result.isError = false;

                    fetch('{{ route('odoo.sync.action') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                            'Content-Type': 'application/json'
                        }
                    })
                    .then(response => {
                        if (!response.ok) {
                            return response.text().then(text => { 
                                throw new Error(`Server trả về lỗi ${response.status}: ${text}`);
                            });
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            let msg = `<b>Đồng bộ hoàn tất!</b>
                                <br><span class='text-[#6d28d9]'><b>Tạo mới:</b> ${data.data.created}</span>
                                <br><span class='ml-3 text-[#4ade80]'><b>Cập nhật:</b> ${data.data.updated}</span>`;
                            if (data.data.errors && data.data.errors.length > 0) {
                                msg += `<div class="bg-yellow-100 text-yellow-700 border border-yellow-300 mt-3 rounded-lg px-3 py-2">
                                    <b>Chi tiết lỗi:</b><br>${data.data.errors.join('<br>')}
                                </div>`;
                            }
                            this.result.message = msg;
                            this.result.isError = false;
                        } else {
                            this.result.message = `<b>Lỗi từ server:</b><br>${data.message}`;
                            this.result.isError = true;
                        }
                    })
                    .catch(err => {
                        this.result.message = `<b>Lỗi nghiêm trọng phía client:</b><br>${err.message}`;
                        this.result.isError = true;
                    })
                    .finally(() => {
                        this.isLoading = false;
                    });
                }
            }
        });
    </script>
    @endPushOnce
</x-admin::layouts>
