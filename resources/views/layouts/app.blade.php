<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CargoTrace') - Global Shipment Visibility & Tracking Platform</title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#f0f7ff',
                            100: '#e0effe',
                            500: '#0284c7',
                            600: '#0369a1',
                            700: '#075985',
                            800: '#0c4a6e',
                            900: '#082f49',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Leaflet CSS & JS for OpenStreetMap -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        [x-cloak] { display: none !important; }
        .leaflet-container { font-family: inherit; }
    </style>
</head>
<body class="h-full flex flex-col text-slate-800 antialiased font-sans">

    <!-- Top Navigation Bar -->
    <header class="bg-slate-900 text-white shadow-md sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 gap-2">
                <!-- Brand / Logo -->
                <div class="flex items-center space-x-2 shrink-0">
                    <a href="{{ Auth::check() ? route('dashboard') : route('home') }}" class="flex items-center space-x-2">
                        <div class="w-8 h-8 rounded-lg bg-sky-500 flex items-center justify-center font-bold text-white shadow text-sm">
                            CT
                        </div>
                        <span class="text-lg font-bold tracking-tight text-white">Cargo<span class="text-sky-400">Trace</span></span>
                    </a>
                </div>

                <!-- Navigation Links -->
                @auth
                <nav class="hidden md:flex items-center space-x-1 text-xs lg:text-sm font-medium">
                    <a href="{{ route('dashboard') }}" class="px-2.5 py-1.5 rounded-md transition {{ request()->routeIs('dashboard') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        Dashboard
                    </a>

                    @if(Auth::user()->isCustomer())
                        <a href="{{ route('catalog.index') }}" class="px-2.5 py-1.5 rounded-md transition flex items-center gap-1 {{ request()->routeIs('catalog.*') ? 'bg-amber-600 text-white font-bold' : 'text-amber-200 hover:bg-slate-800 hover:text-white' }}">
                            <span>☕</span> Katalog Komoditas
                        </a>
                        <a href="{{ route('orders.index') }}" class="px-2.5 py-1.5 rounded-md transition flex items-center gap-1 {{ request()->routeIs('orders.*') || request()->routeIs('payments.*') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <span>📋</span> Pesanan Saya
                        </a>
                    @else
                        <a href="{{ route('map.index') }}" class="px-2.5 py-1.5 rounded-md transition flex items-center gap-1 {{ request()->routeIs('map.*') ? 'bg-[#C49A55] text-slate-900 font-bold' : 'text-[#E8D7B9] hover:bg-slate-800 hover:text-white' }}">
                            <span>🌍</span> Global Map
                        </a>
                        <a href="{{ route('orders.index') }}" class="px-2.5 py-1.5 rounded-md transition flex items-center gap-1 {{ request()->routeIs('orders.*') || request()->routeIs('payments.*') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <span>📋</span> Pesanan Customer
                        </a>
                        <a href="{{ route('products.index') }}" class="px-2.5 py-1.5 rounded-md transition flex items-center gap-1 {{ request()->routeIs('products.*') ? 'bg-amber-600 text-white font-bold' : 'text-amber-200 hover:bg-slate-800 hover:text-white' }}">
                            <span>📦</span> Produk
                        </a>
                    @endif

                    <a href="{{ route('shipments.index') }}" class="px-2.5 py-1.5 rounded-md transition {{ request()->routeIs('shipments.*') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        Shipments
                    </a>

                    @if(Auth::user()->isCustomer())
                        <a href="{{ route('tracking.public') }}" class="px-2.5 py-1.5 rounded-md transition {{ request()->routeIs('tracking.*') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            Public Tracking
                        </a>
                    @endif

                    @if(Auth::user()->isAdmin() || Auth::user()->isOperator())
                        <a href="{{ route('locations.index') }}" class="px-2.5 py-1.5 rounded-md transition flex items-center gap-1 {{ request()->routeIs('locations.*') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <span>📍</span> Ports
                        </a>
                    @endif

                    @if(Auth::user()->isAdmin())
                        <a href="{{ route('carriers.index') }}" class="px-2.5 py-1.5 rounded-md transition {{ request()->routeIs('carriers.*') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            Carriers
                        </a>
                        <a href="{{ route('users.index') }}" class="px-2.5 py-1.5 rounded-md transition {{ request()->routeIs('users.*') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            Users
                        </a>
                        <a href="{{ route('audit_logs.index') }}" class="px-2.5 py-1.5 rounded-md transition {{ request()->routeIs('audit_logs.*') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            Audit Logs
                        </a>
                    @endif
                </nav>

                <!-- Right profile & notifications -->
                <div class="flex items-center space-x-2 shrink-0">
                    <!-- Notifications Link with Live FX & Weather Indicator -->
                    <a href="{{ route('notifications.index') }}" class="relative p-1.5 text-slate-300 hover:text-white transition rounded-xl hover:bg-slate-800 flex items-center gap-1" title="Market News, FX & Global Port Weather">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <span class="hidden xl:inline text-[10px] font-bold text-amber-300 bg-amber-950/70 px-1.5 py-0.5 rounded-full border border-amber-500/40">
                            FX & Cuaca
                        </span>
                        @php $unreadCount = Auth::user()->unreadNotificationsCount(); @endphp
                        @if($unreadCount > 0)
                            <span class="absolute top-0.5 right-0.5 inline-flex items-center justify-center px-1.5 py-0.5 text-[10px] font-bold leading-none text-white transform translate-x-1/4 -translate-y-1/4 bg-red-600 rounded-full animate-pulse">
                                {{ $unreadCount }}
                            </span>
                        @endif
                    </a>

                    <!-- User role badge & Sign Out -->
                    <div class="flex items-center space-x-2 border-l border-slate-700 pl-2">
                        <div class="text-right hidden sm:block">
                            <div class="text-xs font-semibold text-white leading-tight truncate max-w-[140px]">{{ Auth::user()->name }}</div>
                            <span class="inline-block px-1.5 py-0.2 rounded text-[9px] font-bold uppercase
                                @if(Auth::user()->isAdmin()) bg-purple-900 text-purple-200 border border-purple-700
                                @elseif(Auth::user()->isOperator()) bg-emerald-900 text-emerald-200 border border-emerald-700
                                @else bg-sky-900 text-sky-200 border border-sky-700 @endif">
                                {{ Auth::user()->role }}
                            </span>
                        </div>

                        <!-- Logout Form -->
                        <form action="{{ route('logout') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="px-2.5 py-1.5 rounded text-xs font-semibold bg-slate-800 hover:bg-red-900/60 hover:text-red-300 text-slate-200 transition border border-slate-700 whitespace-nowrap">
                                Sign Out
                            </button>
                        </form>
                    </div>
                </div>
                @else
                <div class="flex items-center space-x-3 text-sm">
                    <a href="{{ route('login') }}" class="text-slate-300 hover:text-white px-3 py-2 font-medium">Log in</a>
                    <a href="{{ route('register') }}" class="bg-sky-500 hover:bg-sky-400 text-white font-medium px-4 py-2 rounded-lg shadow transition">Register</a>
                </div>
                @endauth
            </div>
        </div>
    </header>

    <!-- Flash Messages -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
        @if(session('success'))
            <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-4 rounded-md shadow-sm mb-4 flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <svg class="w-5 h-5 text-emerald-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900">&times;</button>
            </div>
        @endif

        @if(session('error'))
            <div class="bg-rose-50 border-l-4 border-rose-500 text-rose-800 p-4 rounded-md shadow-sm mb-4 flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <svg class="w-5 h-5 text-rose-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>{{ session('error') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-900">&times;</button>
            </div>
        @endif

        @if(session('warning'))
            <div class="bg-amber-50 border-l-4 border-amber-500 text-amber-800 p-4 rounded-md shadow-sm mb-4 flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <svg class="w-5 h-5 text-amber-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>{{ session('warning') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-amber-600 hover:text-amber-900">&times;</button>
            </div>
        @endif

        @if(session('info'))
            <div class="bg-sky-50 border-l-4 border-sky-500 text-sky-800 p-4 rounded-md shadow-sm mb-4 flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <svg class="w-5 h-5 text-sky-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('info') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-sky-600 hover:text-sky-900">&times;</button>
            </div>
        @endif

        @if($errors->any())
            <div class="bg-rose-50 border-l-4 border-rose-500 text-rose-800 p-4 rounded-md shadow-sm mb-4">
                <div class="font-semibold mb-1">Please correct the following errors:</div>
                <ul class="list-disc list-inside text-sm space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <!-- Main Content Area -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 mt-auto py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row items-center justify-between text-xs text-slate-500 gap-2">
            <div>
                <strong>CargoTrace</strong> &bull; Global Shipment Visibility & Tracking Platform &bull; Global Maritime Visibility System.
            </div>
            <div>
                Map data &copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener" class="underline hover:text-slate-800">OpenStreetMap contributors</a> | Weather via <a href="https://open-meteo.com/" target="_blank" rel="noopener" class="underline hover:text-slate-800">Open-Meteo API</a>.
            </div>
        </div>
    </footer>

    <!-- Reusable In-App Confirmation Modal -->
    <div id="app-confirm-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" role="dialog" aria-modal="true" aria-labelledby="app-confirm-title">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-md w-full overflow-hidden transform transition-all">
            <div class="p-6 space-y-4">
                <div class="flex items-start gap-3.5">
                    <div id="app-confirm-icon" class="w-10 h-10 rounded-xl bg-sky-100 text-sky-600 flex items-center justify-center text-lg shrink-0 font-bold">
                        ℹ️
                    </div>
                    <div class="space-y-1">
                        <h3 id="app-confirm-title" class="text-base font-black text-slate-900">Konfirmasi Tindakan</h3>
                        <p id="app-confirm-message" class="text-xs text-slate-600 leading-relaxed"></p>
                    </div>
                </div>
            </div>
            <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" id="app-confirm-cancel" class="px-4 py-2 rounded-xl text-xs font-bold bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 transition">
                    Batal
                </button>
                <button type="button" id="app-confirm-ok" class="px-4 py-2 rounded-xl text-xs font-black bg-sky-600 hover:bg-sky-700 text-white shadow-sm transition">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>

    <!-- Reusable In-App Toast Notification Container -->
    <div id="app-toast-container" class="fixed top-20 right-4 z-50 space-y-2 max-w-sm w-full pointer-events-none"></div>

    <script>
        (function () {
            const modal = document.getElementById('app-confirm-modal');
            const titleEl = document.getElementById('app-confirm-title');
            const msgEl = document.getElementById('app-confirm-message');
            const iconEl = document.getElementById('app-confirm-icon');
            const cancelBtn = document.getElementById('app-confirm-cancel');
            const okBtn = document.getElementById('app-confirm-ok');
            let pendingForm = null;

            const toneStyles = {
                primary: {
                    icon: '🚢',
                    iconClass: 'w-10 h-10 rounded-xl bg-sky-100 text-sky-600 flex items-center justify-center text-lg shrink-0 font-bold',
                    okClass: 'px-4 py-2 rounded-xl text-xs font-black bg-sky-600 hover:bg-sky-700 text-white shadow-sm transition',
                    okText: 'Ya, Lanjutkan'
                },
                success: {
                    icon: '✅',
                    iconClass: 'w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center text-lg shrink-0 font-bold',
                    okClass: 'px-4 py-2 rounded-xl text-xs font-black bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition',
                    okText: 'Ya, Konfirmasi'
                },
                danger: {
                    icon: '⚠️',
                    iconClass: 'w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-lg shrink-0 font-bold',
                    okClass: 'px-4 py-2 rounded-xl text-xs font-black bg-rose-600 hover:bg-rose-700 text-white shadow-sm transition',
                    okText: 'Ya, Hapus / Batalkan'
                }
            };

            function closeConfirmModal() {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                pendingForm = null;
            }

            document.addEventListener('submit', function (e) {
                const form = e.target;
                const msg = form.getAttribute('data-confirm');
                if (!msg || form.dataset.confirmed === 'true') {
                    return;
                }
                e.preventDefault();
                pendingForm = form;

                const tone = toneStyles[form.getAttribute('data-confirm-tone')] || toneStyles.primary;
                titleEl.textContent = form.getAttribute('data-confirm-title') || 'Konfirmasi Tindakan';
                msgEl.textContent = msg;
                iconEl.textContent = tone.icon;
                iconEl.className = tone.iconClass;
                okBtn.className = tone.okClass;
                okBtn.textContent = form.getAttribute('data-confirm-ok') || tone.okText;

                modal.classList.remove('hidden');
                modal.classList.add('flex');
            });

            okBtn.addEventListener('click', function () {
                if (pendingForm) {
                    const formToSubmit = pendingForm;
                    formToSubmit.dataset.confirmed = 'true';
                    closeConfirmModal();
                    formToSubmit.submit();
                }
            });

            cancelBtn.addEventListener('click', closeConfirmModal);
            modal.addEventListener('click', function (e) {
                if (e.target === modal) closeConfirmModal();
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeConfirmModal();
            });

            window.showAppToast = function (message, type = 'info') {
                const container = document.getElementById('app-toast-container');
                if (!container) return;
                const colors = {
                    success: 'bg-emerald-600 text-white',
                    error: 'bg-rose-600 text-white',
                    info: 'bg-slate-900 text-white'
                };
                const toast = document.createElement('div');
                toast.className = `pointer-events-auto px-4 py-3 rounded-xl shadow-lg text-xs font-bold flex items-center justify-between gap-3 ${colors[type] || colors.info}`;
                toast.innerHTML = `<span>${message}</span><button type="button" class="opacity-80 hover:opacity-100 text-sm">&times;</button>`;
                toast.querySelector('button').onclick = () => toast.remove();
                container.appendChild(toast);
                setTimeout(() => toast.remove(), 4000);
            };
        })();
    </script>

    @yield('scripts')
</body>
</html>
