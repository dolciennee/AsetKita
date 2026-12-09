<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AsetKita - Sistem Peminjaman Inventaris Sekolah</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }

        /* --- Animated blobs --- */
        .blob {
            position: absolute;
            border-radius: 9999px;
            filter: blur(60px);
            opacity: 0.35;
            animation: float 12s ease-in-out infinite;
            pointer-events: none;
        }
        .blob-1 { top: -80px; left: -60px; width: 320px; height: 320px; background: #E6DEAD; animation-delay: 0s; }
        .blob-2 { top: 120px; right: -100px; width: 380px; height: 380px; background: #F2EEC2; animation-delay: -4s; }
        .blob-3 { bottom: -120px; left: 30%; width: 300px; height: 300px; background: #CDB775; opacity: 0.25; animation-delay: -8s; }

        @keyframes float {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33% { transform: translate(30px, -30px) scale(1.08); }
            66% { transform: translate(-20px, 20px) scale(0.95); }
        }

        /* --- Scroll reveal --- */
        .reveal {
            opacity: 0;
            transform: translateY(24px);
            transition: opacity 0.7s ease, transform 0.7s ease;
        }
        .reveal.in-view {
            opacity: 1;
            transform: translateY(0);
        }

        /* --- Status cycling --- */
        .status-badge { transition: all 0.4s ease; }

        /* --- Ticker line --- */
        @keyframes pulse-dot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.4; transform: scale(0.85); }
        }
        .pulse-dot { animation: pulse-dot 1.6s ease-in-out infinite; }

        /* --- Tab underline --- */
        .tab-btn { position: relative; }
        .tab-btn.active { color: #9A6723; }
        .tab-btn.active::after {
            content: '';
            position: absolute;
            left: 0; right: 0; bottom: -1px;
            height: 2px;
            background: linear-gradient(to right, #D9CC97, #B88A2F);
            border-radius: 2px;
        }

        /* --- Sticky nav shadow on scroll --- */
        #navbar { transition: box-shadow 0.3s ease, background-color 0.3s ease; }
        #navbar.scrolled { box-shadow: 0 4px 20px -6px rgba(154,103,35,0.12); background-color: rgba(255,255,255,0.85); backdrop-filter: blur(8px); }

        .hover-lift { transition: transform 0.25s ease, box-shadow 0.25s ease; }
        .hover-lift:hover { transform: translateY(-4px); }

        .marquee-track {
            display: flex;
            width: max-content;
            animation: marquee 22s linear infinite;
        }
        @keyframes marquee {
            from { transform: translateX(0); }
            to { transform: translateX(-50%); }
        }
    </style>
</head>
<body class="bg-slate-50 min-h-screen flex flex-col overflow-x-hidden">

    <!-- Navbar -->
    <header id="navbar" class="w-full sticky top-0 z-50">
        <div class="max-w-6xl mx-auto px-6 py-5 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-r from-gold-400 to-gold-700 flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
                <span class="text-lg font-bold text-slate-800 tracking-tight">AsetKita</span>
            </div>

            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ Auth::user()->isStaff() ? route('admin.dashboard') : route('user.dashboard') }}"
                        class="px-5 py-2.5 text-sm font-semibold text-white bg-gradient-to-r from-gold-400 to-gold-700 hover:from-gold-500 hover:to-gold-800 rounded-xl shadow-lg shadow-gold-300/40 transition duration-200 hover:-translate-y-0.5">
                        Buka Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}"
                        class="px-4 py-2 text-sm font-semibold text-slate-600 hover:text-gold-700 transition duration-200">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}"
                        class="px-5 py-2.5 text-sm font-semibold text-white bg-gradient-to-r from-gold-400 to-gold-700 hover:from-gold-500 hover:to-gold-800 rounded-xl shadow-lg shadow-gold-300/40 transition duration-200 hover:-translate-y-0.5">
                        Daftar
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">

        <!-- Hero -->
        <section class="relative overflow-hidden">
            <div class="blob blob-1"></div>
            <div class="blob blob-2"></div>
            <div class="blob blob-3"></div>

            <div class="relative max-w-6xl mx-auto px-6 pt-12 pb-20 grid md:grid-cols-2 gap-10 items-center">
                <div>
                    <span class="inline-flex items-center gap-2 px-3 py-1 text-xs font-semibold text-gold-800 bg-gold-100 rounded-full mb-5">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 pulse-dot"></span>
                        Sistem Inventaris Sekolah &middot; Live
                    </span>
                    <h1 class="text-4xl md:text-5xl font-bold text-slate-800 leading-tight mb-5">
                        Kelola Peminjaman Aset Sekolah,
                        <span class="bg-gradient-to-r from-gold-600 to-gold-800 bg-clip-text text-transparent">Lebih Mudah &amp; Rapi</span>
                    </h1>
                    <p class="text-slate-500 text-base md:text-lg leading-relaxed mb-8">
                        AsetKita membantu siswa, guru, dan staf TU/Sarpras mencatat peminjaman, pengembalian, dan
                        ketersediaan barang inventaris sekolah secara real-time — dari satu perangkat operator maupun
                        perangkat pribadi.
                    </p>
                    <div class="flex flex-wrap gap-3">
                        @auth
                            <a href="{{ Auth::user()->isStaff() ? route('admin.dashboard') : route('user.dashboard') }}"
                                class="px-7 py-3.5 text-sm font-semibold text-white bg-gradient-to-r from-gold-400 to-gold-700 hover:from-gold-500 hover:to-gold-800 rounded-xl shadow-lg shadow-gold-300/40 transition duration-200 active:scale-[0.99] hover:-translate-y-0.5">
                                Lanjut ke Dashboard
                            </a>
                        @else
                            <a href="{{ route('login') }}"
                                class="px-7 py-3.5 text-sm font-semibold text-white bg-gradient-to-r from-gold-400 to-gold-700 hover:from-gold-500 hover:to-gold-800 rounded-xl shadow-lg shadow-gold-300/40 transition duration-200 active:scale-[0.99] hover:-translate-y-0.5">
                                Masuk ke Akun
                            </a>
                            <a href="{{ route('register') }}"
                                class="px-7 py-3.5 text-sm font-semibold text-gold-700 bg-white border border-gold-200 hover:bg-gold-50 rounded-xl transition duration-200 hover:-translate-y-0.5">
                                Daftar Akun Baru
                            </a>
                        @endauth
                    </div>
                </div>

                <!-- Live-ish status card -->
                <div class="relative">
                    <div class="bg-white rounded-2xl shadow-xl border border-slate-100 p-6 hover-lift">
                        <div class="flex items-center justify-between mb-5">
                            <div class="flex items-center gap-2">
                                <div class="w-2.5 h-2.5 rounded-full bg-rose-300"></div>
                                <div class="w-2.5 h-2.5 rounded-full bg-amber-300"></div>
                                <div class="w-2.5 h-2.5 rounded-full bg-emerald-300"></div>
                            </div>
                            <span class="text-[11px] font-semibold text-slate-400 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 pulse-dot"></span>
                                Update otomatis
                            </span>
                        </div>
                        <div id="status-list" class="space-y-3"></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Stats strip -->
        <section class="max-w-6xl mx-auto px-6 -mt-2 pb-16">
            <div class="reveal bg-white rounded-2xl border border-slate-100 shadow-sm grid grid-cols-3 divide-x divide-slate-100">
                <div class="p-6 text-center">
                    <p class="text-3xl md:text-4xl font-bold text-gold-700"><span class="counter" data-target="120">0</span>+</p>
                    <p class="text-xs md:text-sm text-slate-500 mt-1">Aset Terdaftar</p>
                </div>
                <div class="p-6 text-center">
                    <p class="text-3xl md:text-4xl font-bold text-gold-700"><span class="counter" data-target="45">0</span></p>
                    <p class="text-xs md:text-sm text-slate-500 mt-1">Peminjaman/Bulan</p>
                </div>
                <div class="p-6 text-center">
                    <p class="text-3xl md:text-4xl font-bold text-gold-700"><span class="counter" data-target="98">0</span>%</p>
                    <p class="text-xs md:text-sm text-slate-500 mt-1">Pengembalian Tepat Waktu</p>
                </div>
            </div>
        </section>

        <!-- Features -->
        <section class="max-w-6xl mx-auto px-6 pb-20">
            <div class="reveal text-center max-w-xl mx-auto mb-10">
                <h2 class="text-2xl md:text-3xl font-bold text-slate-800 mb-3">Semua yang Kamu Butuhkan</h2>
            </div>
            <div class="grid sm:grid-cols-2 gap-5">
                <div class="reveal group bg-white rounded-2xl p-6 border border-slate-100 shadow-sm hover-lift hover:border-gold-200 hover:shadow-lg hover:shadow-gold-100">
                    <div class="w-10 h-10 rounded-xl bg-gold-100 flex items-center justify-center mb-4 transition-colors duration-300 group-hover:bg-gradient-to-r group-hover:from-gold-400 group-hover:to-gold-700">
                        <svg class="w-5 h-5 text-gold-700 transition-colors duration-300 group-hover:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-slate-800 mb-1.5">Peminjaman Cepat</h3>
                    <p class="text-sm text-slate-500 leading-relaxed">Ajukan peminjaman barang inventaris langsung dari katalog, tanpa formulir kertas.</p>
                </div>
                <div class="reveal group bg-white rounded-2xl p-6 border border-slate-100 shadow-sm hover-lift hover:border-gold-200 hover:shadow-lg hover:shadow-gold-100" style="transition-delay: 80ms">
                    <div class="w-10 h-10 rounded-xl bg-gold-100 flex items-center justify-center mb-4 transition-colors duration-300 group-hover:bg-gradient-to-r group-hover:from-gold-400 group-hover:to-gold-700">
                        <svg class="w-5 h-5 text-gold-700 transition-colors duration-300 group-hover:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-slate-800 mb-1.5">Pantau Status Aset</h3>
                    <p class="text-sm text-slate-500 leading-relaxed">Lihat ketersediaan, riwayat, dan status pengembalian barang secara real-time.</p>
                </div>
            </div>
        </section>

        <!-- Interactive tabs: Peminjam-->
        <section class="max-w-6xl mx-auto px-6 pb-20">
            <div class="reveal bg-white rounded-2xl border border-slate-100 shadow-sm p-6 md:p-8">
                <div class="flex items-center gap-6 border-b border-slate-100 mb-6">
                    <button type="button" data-tab="peminjam" class="tab-btn active pb-3 text-sm font-semibold text-slate-500 transition-colors">
                        Untuk Siswa &amp; Guru
                    </button>
                </div>

                <div id="tab-peminjam" class="tab-panel grid md:grid-cols-3 gap-5">
                    <div class="flex gap-3">
                        <div class="w-8 h-8 shrink-0 rounded-full bg-gold-100 text-gold-700 font-bold text-xs flex items-center justify-center">1</div>
                        <p class="text-sm text-slate-600"><span class="font-semibold text-slate-800 block">Pilih Barang</span>Cari barang di katalog inventaris yang tersedia.</p>
                    </div>
                    <div class="flex gap-3">
                        <div class="w-8 h-8 shrink-0 rounded-full bg-gold-100 text-gold-700 font-bold text-xs flex items-center justify-center">2</div>
                        <p class="text-sm text-slate-600"><span class="font-semibold text-slate-800 block">Ajukan Pinjam</span>Isi form singkat, tunggu persetujuan admin.</p>
                    </div>
                    <div class="flex gap-3">
                        <div class="w-8 h-8 shrink-0 rounded-full bg-gold-100 text-gold-700 font-bold text-xs flex items-center justify-center">3</div>
                        <p class="text-sm text-slate-600"><span class="font-semibold text-slate-800 block">Kembalikan</span>Ajukan pengembalian langsung dari dashboard.</p>
                    </div>
                </div>
        </section>
    </main>

    <footer class="border-t border-slate-100 py-6">
        <p class="text-center text-xs text-slate-400">&copy; {{ date('Y') }} AsetKita &mdash; Sistem Peminjaman Inventaris Sekolah</p>
    </footer>

    <script>
        // --- Sticky navbar shadow ---
        const navbar = document.getElementById('navbar');
        window.addEventListener('scroll', () => {
            navbar.classList.toggle('scrolled', window.scrollY > 8);
        });

        // --- Scroll reveal ---
        const revealEls = document.querySelectorAll('.reveal');
        const io = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('in-view');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15 });
        revealEls.forEach(el => io.observe(el));

        // --- Counter animation ---
        const counters = document.querySelectorAll('.counter');
        const countIO = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                const target = parseInt(el.dataset.target, 10);
                const duration = 1200;
                const start = performance.now();
                function tick(now) {
                    const progress = Math.min((now - start) / duration, 1);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    el.textContent = Math.round(eased * target);
                    if (progress < 1) requestAnimationFrame(tick);
                }
                requestAnimationFrame(tick);
                countIO.unobserve(el);
            });
        }, { threshold: 0.4 });
        counters.forEach(el => countIO.observe(el));

        // --- Rotating status card (auto-cycling asset demo) ---
        const assetSets = [
            [
                { code: 'LCD', name: 'Proyektor Epson', place: 'Lab Komputer 2', status: 'Tersedia' },
                { code: 'MIC', name: 'Mic Wireless', place: 'Ruang Aula', status: 'Dipinjam' },
                { code: 'BOL', name: 'Bola Basket', place: 'Gudang Olahraga', status: 'Tersedia' },
            ],
            [
                { code: 'LAP', name: 'Laptop Asus', place: 'Ruang Guru', status: 'Dipinjam' },
                { code: 'KAM', name: 'Kamera DSLR', place: 'Ruang Ekskul', status: 'Tersedia' },
                { code: 'PRO', name: 'Proyektor Epson', place: 'Lab Komputer 2', status: 'Tersedia' },
            ],
            [
                { code: 'GTR', name: 'Gitar Akustik', place: 'Ruang Musik', status: 'Tersedia' },
                { code: 'SPK', name: 'Speaker Aktif', place: 'Ruang Aula', status: 'Dipinjam' },
                { code: 'NET', name: 'Net Voli', place: 'Gudang Olahraga', status: 'Tersedia' },
            ],
        ];
        const statusList = document.getElementById('status-list');
        let setIndex = 0;

        function renderAssets(list) {
            statusList.innerHTML = list.map(item => {
                const ok = item.status === 'Tersedia';
                const badgeClass = ok ? 'text-emerald-600 bg-emerald-50' : 'text-amber-600 bg-amber-50';
                return `
                    <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg bg-gold-100 flex items-center justify-center text-gold-700 font-bold text-xs">${item.code}</div>
                            <div>
                                <p class="text-sm font-semibold text-slate-700">${item.name}</p>
                                <p class="text-xs text-slate-400">${item.place}</p>
                            </div>
                        </div>
                        <span class="status-badge text-xs font-semibold ${badgeClass} px-2.5 py-1 rounded-full">${item.status}</span>
                    </div>`;
            }).join('');
        }

        renderAssets(assetSets[0]);
        setInterval(() => {
            setIndex = (setIndex + 1) % assetSets.length;
            statusList.style.opacity = 0;
            setTimeout(() => {
                renderAssets(assetSets[setIndex]);
                statusList.style.transition = 'opacity 0.3s ease';
                statusList.style.opacity = 1;
            }, 250);
        }, 3200);

        // --- Tabs: Peminjam / Admin ---
        const tabBtns = document.querySelectorAll('.tab-btn');
        tabBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                tabBtns.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                document.querySelectorAll('.tab-panel').forEach(p => p.classList.add('hidden'));
                document.getElementById('tab-' + btn.dataset.tab).classList.remove('hidden');
            });
        });
    </script>

</body>
</html>