<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FCE7F0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — SI-KIA</title>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

        <script>
        // Tema SweetAlert2 SI-KIA
        const sikiaKelasPopup = {
            popup: 'rounded-3xl p-6 sm:p-8 shadow-2xl',
            title: 'text-lg font-bold leading-snug text-[#542D3D]',
            htmlContainer: 'text-sm leading-6 text-gray-500',
            actions: 'mt-5 gap-3',
            confirmButton: 'sk-btn sk-btn-primary',
            cancelButton: 'sk-btn sk-btn-secondary'
        };

        // Hilangkan kata ganda, misalnya "Kecamatan Kecamatan Cerme"
        function sikiaRapikan(popup) {
            const ganda = /\b(kecamatan|puskesmas|kelurahan|desa|posyandu|wilayah|akun|admin|bidan|kader|jadwal|rw|rt)(?:\s+\1\b)+/gi;

            popup.querySelectorAll('.swal2-title, .swal2-html-container').forEach(function (el) {
                const jalan = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
                let teks;
                while ((teks = jalan.nextNode())) {
                    teks.nodeValue = teks.nodeValue.replace(ganda, '$1');
                }
            });
        }

        window.SikiaSwal = Swal.mixin({
            buttonsStyling: false,
            reverseButtons: true,
            backdrop: 'rgba(84,45,61,0.5)',
            confirmButtonText: 'Kembali',
            cancelButtonText: 'Batal',
            customClass: sikiaKelasPopup,
            didOpen: sikiaRapikan
        });

        window.SikiaConfirm = function (opts, onConfirm) {
            const danger = !!opts.danger;
            const teks = opts.confirmText || '';

            // Warna tombol "Ya" mengikuti jenis aksinya
            const warna = danger ? 'sk-btn-delete'
                : /nonaktif/i.test(teks) ? 'sk-btn-off'
                : /aktif/i.test(teks) ? 'sk-btn-on'
                : 'sk-btn-primary';

            SikiaSwal.fire({
                icon: danger ? 'warning' : 'question',
                iconColor: '#B83265',
                title: opts.title,
                text: opts.text,
                showCancelButton: true,
                confirmButtonText: opts.confirmText,
                customClass: Object.assign({}, sikiaKelasPopup, {
                    confirmButton: 'sk-btn ' + warna
                })
            }).then(function (r) {
                if (r.isConfirmed && typeof onConfirm === 'function') {
                    onConfirm();
                }
            });
        };
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* Matikan translate bawaan Tailwind agar tidak bergeser dua kali */
        #sidebar {
            translate: none !important;
            transform: translateX(-100%) !important;
            transition: transform 200ms ease-in-out;
        }

        /* Sidebar selalu terlihat di desktop */
        @media (min-width: 768px) {
            #sidebar {
                translate: none !important;
                transform: translateX(0) !important;
            }
        }
    </style>

    <style>
        /* ===== Tombol SI-KIA: satu sumber warna untuk semua halaman ===== */
        .sk-btn{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;box-sizing:border-box;
            height:2.75rem;min-width:8rem;padding:0 1.25rem;border:2px solid transparent;border-radius:.75rem;
            font-size:.875rem;font-weight:700;line-height:1;white-space:nowrap;cursor:pointer;
            transition:filter .15s,transform .1s}
        .sk-btn:hover{filter:brightness(.92)}
        .sk-btn:focus-visible{outline:3px solid #542D3D;outline-offset:2px}
        .sk-btn:active{transform:scale(.97)}
        .sk-btn-sm{height:2.25rem;min-width:5.25rem;padding:0 .75rem;border-radius:.625rem;font-size:.75rem}
        .sk-btn.sk-btn-kecil{height:2.25rem;min-width:6.5rem;padding:0 .875rem;gap:.375rem;font-size:.8125rem;border-radius:.625rem}

        .sk-btn-primary{background:#B83265;border-color:#8C1F49;color:#fff}
        .sk-btn-secondary{background:#fff;border-color:#A8285C;color:#8E2059}
        .sk-btn-sm.sk-btn-secondary{background:#F4DCE7;border-color:#A8285C;color:#8E2059}
        .sk-btn-edit{background:#6C63B6;border-color:#433B8A;color:#fff}
        .sk-btn-delete{background:#B4232C;border-color:#851920;color:#fff}
        .sk-btn-on{background:#187A68;border-color:#0F5546;color:#fff}
        .sk-btn-off{background:#FFE5D2;border-color:#C9672F;color:#8A3A16}
        .sk-btn-input{background:#8E5BBE;border-color:#65398F;color:#fff}

        @media (max-width:639px){.sk-btn-add{width:100%}}
        @media (prefers-reduced-motion:reduce){.sk-btn{transition:none}.sk-btn:active{transform:none}}
        
        /* ===== Dropdown SI-KIA ===== */
        .sk-dd{margin-top:.375rem}
        .sk-dd-btn{display:flex;width:100%;min-height:2.75rem;align-items:center;justify-content:space-between;gap:.75rem;
            padding:.5rem .875rem;border:1.5px solid #E99AB7;border-radius:.75rem;background:#fff;
            font-size:.875rem;font-weight:600;color:#542D3D;text-align:left;cursor:pointer}
        .sk-dd-btn:hover,.sk-dd.buka .sk-dd-btn{border-color:#B83265}
        .sk-dd-btn:focus-visible{outline:3px solid #E99AB7;outline-offset:1px}
        .sk-dd-teks{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .sk-dd-teks.kosong{color:#8A6B78;font-weight:500}
        .sk-dd-panah{color:#B83265;transition:transform .15s}
        .sk-dd.buka .sk-dd-panah{transform:rotate(180deg)}
        .sk-dd-panel{display:none;margin-top:.5rem;border:1.5px solid #E99AB7;border-radius:.75rem;background:#fff;
            box-shadow:0 6px 16px rgba(184,50,101,.12);overflow:hidden}
        .sk-dd.buka .sk-dd-panel{display:block}
        .sk-dd-list{max-height:15rem;overflow-y:auto;padding:.375rem;margin:0;list-style:none}
        .sk-dd-item{display:flex;width:100%;align-items:center;gap:.75rem;padding:.5rem .625rem;border-radius:.5rem;
            font-size:.875rem;font-weight:500;color:#542D3D;text-align:left;cursor:pointer}
        .sk-dd-item:hover{background:#FCE7F0}
        .sk-dd-item.pilih{background:#F4DCE7;font-weight:700}
        .sk-dd-avatar{display:flex;flex:none;width:2rem;height:2rem;align-items:center;justify-content:center;
            border-radius:999px;background:#FCE7F0;color:#8E2059;font-size:.75rem;font-weight:700}
        .sk-dd-nama{flex:1;min-width:0}
        .sk-dd-cek{display:flex;flex:none;width:1.25rem;height:1.25rem;align-items:center;justify-content:center;
            border:2px solid #E99AB7;border-radius:999px;font-size:.75rem;color:transparent}
        .sk-dd-item.pilih .sk-dd-cek{background:#B83265;border-color:#B83265;color:#fff}
        .sk-dd-info{padding:.75rem .625rem;font-size:.8125rem;color:#8A6B78}
        .sk-dd-native{position:absolute;width:1px;height:1px;opacity:0;pointer-events:none}
    </style>
    <style>
        /* ===== Garis kolom form tambah dan edit ===== */
        form[method="post" i] input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not(.opacity-0):not(.sk-dd-native):not(.border-red-400),
        form[method="post" i] select:not(.sk-dd-native):not(.border-red-400),
        form[method="post" i] textarea:not(.border-red-400),
        form[method="post" i] .sk-dd-btn,
        form[method="post" i] [data-drill-btn]{border-width:1.5px;border-style:solid;border-color:#D4739A}
        form[method="post" i] :is(input,select,textarea):not(.border-red-400):focus,
        form[method="post" i] :is(.sk-dd-btn,[data-drill-btn]):focus-visible{border-color:#B83265}
    </style>
    <style>
        /* ===== Dropdown melayang: tidak mendorong kolom di bawahnya ===== */
        .sk-dd{position:relative}
        .sk-dd-panel{position:absolute;top:100%;left:0;right:0;z-index:40;min-width:13rem}
        [data-drill-panel]{position:absolute;left:0;right:0;z-index:40}
        main .overflow-hidden:has(.sk-dd,[data-drill],[data-pp],input[type="date"]){overflow:visible}
        main .overflow-hidden:has(.sk-dd,[data-drill],[data-pp],input[type="date"])>:first-child{border-radius:.95rem .95rem 0 0}
        .sk-dd-panah{font-size:0;width:.5rem;height:.5rem;margin-right:.25rem;border:solid currentColor;border-width:0 2px 2px 0;transform:rotate(45deg)}
        .sk-dd.buka .sk-dd-panah{transform:rotate(225deg)}
        .sk-dd:not(.ganda) .sk-dd-cek{border-color:transparent}
        .sk-dd-cari{display:block;width:calc(100% - .75rem);margin:.375rem;padding:.5rem .75rem;border:1.5px solid #D4739A;border-radius:.5rem;font-size:.875rem;outline:none}
    </style>
</head>

@php
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $user      = auth()->user();
    $role      = $user->primaryRole();
    $roleKey   = $role ? Str::before($role->dashboard(), '.') : null;
    $roleLabel = $roleKey === 'orang-tua' ? 'Ibu' : $role?->label();
    $initial   = Str::upper(Str::substr($user->name, 0, 1));

    $dashboardUrl = $role ? route($role->dashboard()) : url('/');

    $icons = [
        'home'     => 'M3 11.5 12 4l9 7.5M5 10v10h5v-6h4v6h5V10',
        'users'    => 'M16 11a3 3 0 1 0 0-6m-8 6a3 3 0 1 0 0-6m-6 13a6 6 0 0 1 12 0m2-5a6 6 0 0 1 6 5',
        'user'     => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 9a7 7 0 0 1 14 0',
        'child'    => 'M12 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm-4 14v-6l-2-4h12l-2 4v6',
        'building' => 'M3 21h18M5 21V8l7-5 7 5v13M10 21v-6h4v6',
        'pin'      => 'M12 21s-7-6.2-7-11a7 7 0 1 1 14 0c0 4.8-7 11-7 11Zm0-8.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z',
        'calendar' => 'M7 3v4m10-4v4M4 9h16M5 5h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z',
        'report'   => 'M8 3h8l4 4v14H4V3h4Zm0 9h8m-8 4h8',
        'chat'     => 'M21 11.5a8.5 8.5 0 0 1-12.8 7.3L3 20l1.2-4.2A8.5 8.5 0 1 1 21 11.5Z',
        'book'     => 'M4 19.5A2.5 2.5 0 0 1 6.5 17H20M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z',
        'bell'     => 'M6 9a6 6 0 1 1 12 0c0 5 2 6.5 2 6.5H4S6 14 6 9Zm4 9.5a2 2 0 0 0 4 0',
        'shield'   => 'M12 3l7 3v5c0 5-3.5 8.5-7 10-3.5-1.5-7-5-7-10V6l7-3Z',
        'key'      => 'M21 2l-2 2m-7.6 7.6a5.5 5.5 0 1 1-7.8 7.8 5.5 5.5 0 0 1 7.8-7.8Zm0 0L15.5 7.5m0 0 3 3L22 7l-3-3m-3.5 3.5L19 4',
    ];

    $to = function (string $route, string $slug) {
        if (Route::has($route)) return route($route);
        return Route::has('panel.module') ? route('panel.module', $slug) : '#';
    };

    $iconFor = function (string $label) {
        $l = Str::lower($label);

        return match (true) {
            str_contains($l, 'dashboard') => 'home',
            str_contains($l, 'anak') || str_contains($l, 'balita') => 'child',
            str_contains($l, 'ibu') || str_contains($l, 'hamil') => 'user',
            str_contains($l, 'jadwal') => 'calendar',
            str_contains($l, 'konsultasi') => 'chat',
            str_contains($l, 'edukasi') => 'book',
            str_contains($l, 'notifikasi') => 'bell',
            str_contains($l, 'role') => 'shield',
            str_contains($l, 'permission') => 'key',
            str_contains($l, 'admin') => 'users',
            str_contains($l, 'posyandu') || str_contains($l, 'wilayah') => 'building',
            default => 'report',
        };
    };

    // Menu per role
    $menu = [];

    foreach (\App\Support\Navigation::for($user) as $section) {
        $heading = trim($section['heading'] ?? '');

        if (preg_match('/akun|profil/i', $heading)) continue;
        if ($roleKey === 'admin' && preg_match('/akses|hak/i', $heading)) continue;

        $items = [];

        foreach ($section['items'] as $item) {
            $label = trim($item['label']);

            if (preg_match('/profil|akun/i', $label)) continue;

            $items[] = [
                'label'  => $label,
                'icon'   => $iconFor($label),
                'href'   => Route::has($item['route']) ? route($item['route'], $item['params'] ?? []) : '#',
                'active' => \App\Support\Navigation::isActive($item),
            ];
        }

        if (!$items) continue;

        if (preg_match('/^(utama|dashboard|beranda)$/i', $heading) || $heading === '') {
            foreach ($items as $item) {
                $menu[] = $item;
            }
        } else {
            $menu[] = [
                'label' => $heading,
                'icon' => $iconFor($heading),
                'items' => $items,
            ];
        }
    }

    // Penyusunan ulang sidebar
    $extract = function (array &$daftar, string $pola): array {
        $ditemukan = [];
        $sisa = [];

        foreach ($daftar as $entry) {
            if (isset($entry['items'])) {
                $tinggal = [];

                foreach ($entry['items'] as $item) {
                    if (preg_match($pola, $item['label'])) {
                        $ditemukan[] = $item;
                    } else {
                        $tinggal[] = $item;
                    }
                }

                if ($tinggal) {
                    $entry['items'] = $tinggal;
                    $sisa[] = $entry;
                }
            } elseif (preg_match($pola, $entry['label'])) {
                $ditemukan[] = $entry;
            } else {
                $sisa[] = $entry;
            }
        }

        $daftar = $sisa;

        return $ditemukan;
    };

    $roleKeyNorm = str_replace(['-', '_'], '', (string) $roleKey);

    if ($roleKeyNorm === 'superadmin') {
        $urutan = ['admin' => 1, 'ibu' => 2, 'kader' => 3, 'bidan' => 4];

        $kunci = fn ($m) => $urutan[Str::lower(Str::afterLast(trim($m['label']), ' '))] ?? 9;

        $userItems = $extract($menu, '/^kelola\s+(admin|bidan|kader|ibu)\b/i');
        usort($userItems, fn ($a, $b) => $kunci($a) <=> $kunci($b));

        $aksesItems = $extract($menu, '/^kelola\s+(role|permission)\b/i');
        $dashItems = $extract($menu, '/^dashboard$/i');
        $laporanItems = $extract($menu, '/laporan/i');
        $wilayahItems = $extract($menu, '/^kelola\s+wilayah/i');
        $edukasiItems = $extract($menu, '/edukasi/i');

        $menu = array_merge(
            $dashItems,
            $userItems ? [['label' => 'Manajemen User', 'icon' => 'users', 'items' => $userItems]] : [],
            $wilayahItems,
            $edukasiItems,
            $laporanItems,
            $menu,
            $aksesItems ? [['label' => 'Akses & Hak', 'icon' => 'shield', 'items' => $aksesItems]] : []
        );
    } elseif ($roleKey === 'admin') {
        $menu = collect($menu)->flatMap(function ($entry) {
            if (!isset($entry['items'])) return [$entry];

            if (preg_match('/^data(\s+master)?$/i', $entry['label'])) {
                $entry['label'] = 'Data Master';
                $entry['icon'] = 'building';

                return [$entry];
            }

            if (preg_match('/laporan|rekap/i', $entry['label'])) {
                if (count($entry['items']) === 1) {
                    return $entry['items'];
                }

                return [[
                    'label' => $entry['label'],
                    'icon' => $entry['icon'],
                    'href' => $entry['items'][0]['href'],
                    'active' => collect($entry['items'])->contains(fn ($i) => !empty($i['active'])),
                ]];
            }

            return [$entry];
        })->values()->all();
    } elseif (in_array($roleKey, ['ibu', 'orang-tua'], true)) {
        $extract($menu, '/^jadwal\s+pemeriksaan$/i');
    }

    if (in_array($roleKey, ['bidan', 'kader', 'ibu', 'orang-tua'], true)) {
        $menu = collect($menu)
            ->flatMap(fn ($entry) => isset($entry['items']) ? $entry['items'] : [$entry])
            ->values()
            ->all();
    }

    $isActive = function (array $item) {
        if (array_key_exists('active', $item)) return $item['active'];

        $href = $item['href'] ?? '#';

        if ($href === '#') return false;

        $current = url()->current();

        return !empty($item['exact'])
            ? $current === $href
            : ($current === $href || Str::startsWith($current, rtrim($href, '/') . '/'));
    };
@endphp

<body class="h-full bg-white font-sans text-slate-800 antialiased">

    {{-- HEADER --}}
    <header class="fixed inset-x-0 top-0 z-40 flex h-16 items-center justify-between border-b border-[#F1D5E0] bg-white px-4 sm:px-6">
        <div class="flex items-center gap-3">
            <button
                type="button"
                id="sidebarOpen"
                aria-label="Buka menu"
                aria-expanded="false"
                aria-controls="sidebar"
                class="rounded-lg p-2 text-[#C9517E] transition hover:bg-[#FCE7F0] md:hidden"
            >
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <a href="{{ $dashboardUrl }}" class="flex items-center gap-2.5">
                <span class="flex h-9 w-9 items-center justify-center overflow-hidden rounded-xl bg-[#FCE7F0] p-1">
                    <img src="{{ asset('images/logo-kia-new.png') }}" alt="" class="h-full w-full object-contain">
                </span>
                <span class="text-lg font-bold tracking-wide text-[#C9517E]">SI-KIA</span>
            </a>
        </div>

        <div class="flex items-center gap-2 sm:gap-3">

                    {{-- Notifikasi: hanya untuk Bidan, Kader, dan Ibu --}}
            @if (!in_array($roleKey, ['superadmin', 'admin'], true))
                <a href="{{ route('notifikasi.index') }}"
                aria-label="Notifikasi"
                class="relative rounded-full p-2 text-[#C9517E] transition hover:bg-[#FCE7F0] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C9517E]">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['bell'] }}"/>
                    </svg>

                    @php
                        $jumlahNotifikasiBelumDibaca = \App\Support\NotifikasiQuery::belumDibaca($user)->count();
                    @endphp

                    @if ($jumlahNotifikasiBelumDibaca > 0)
                        <span class="absolute right-1 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">
                            {{ $jumlahNotifikasiBelumDibaca > 99 ? '99+' : $jumlahNotifikasiBelumDibaca }}
                        </span>
                    @endif
                </a>
            @endif

            {{-- Dropdown profil --}}
            <div class="relative" id="profileMenu">
                <button
                    type="button"
                    id="profileBtn"
                    aria-haspopup="true"
                    aria-expanded="false"
                    class="flex items-center gap-2 rounded-full py-1 pl-1 pr-3 transition hover:bg-[#FCE7F0] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C9517E]"
                >
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#C9517E] text-sm font-bold text-white">
                        {{ $initial }}
                    </span>

                    <span class="hidden text-sm font-semibold text-[#542D3D] sm:block">
                        {{ $roleLabel ?? $user->name }}
                    </span>

                    <svg class="h-4 w-4 text-[#C9517E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                    </svg>
                </button>

                <div
                    id="profileDropdown"
                    role="menu"
                    class="invisible absolute right-0 mt-2 w-56 origin-top-right scale-95 rounded-2xl border border-[#F1D5E0] bg-white p-1.5 opacity-0 shadow-xl transition"
                >
                    <div class="border-b border-[#F7E6ED] px-3 py-2.5">
                        <p class="truncate text-sm font-semibold text-[#542D3D]">{{ $user->name }}</p>
                        <p class="truncate text-xs text-slate-600">{{ $user->email }}</p>
                    </div>

                    <a
                        href="{{ route('profile.edit') }}"
                        role="menuitem"
                        class="mt-1 flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-medium text-[#542D3D] transition hover:bg-[#FCE7F0]"
                    >
                        <svg class="h-4 w-4 text-[#C9517E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['user'] }}"/>
                        </svg>
                        Profil Saya
                    </a>

                    <button
                        type="button"
                        role="menuitem"
                        data-open-logout
                        class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-left text-sm font-medium text-[#542D3D] transition hover:bg-[#FCE7F0]"
                    >
                        <svg class="h-4 w-4 text-[#C9517E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17l5-5-5-5M20 12H9m4 8H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h7"/>
                        </svg>
                        Logout
                    </button>
                </div>
            </div>
        </div>
    </header>

    {{-- OVERLAY MOBILE --}}
    <div
        id="sidebarOverlay"
        class="fixed inset-0 z-40 hidden bg-[#542D3D]/40 md:hidden"
        aria-hidden="true"
    ></div>

    {{-- SIDEBAR --}}
    <aside
    id="sidebar"
    class="fixed bottom-0 left-0 top-16 z-50 w-64 overflow-y-auto border-r border-[#F1D5E0] bg-[#FCE7F0] p-4 shadow-xl md:shadow-none"
>
        <nav class="space-y-1" aria-label="Menu utama">
            @foreach ($menu as $entry)
                @if (isset($entry['items']))
                    @php
                        $groupOpen = collect($entry['items'])->contains(fn ($i) => $isActive($i));
                    @endphp

                    <div data-menu-group>
                        <button
                            type="button"
                            data-menu-toggle
                            aria-expanded="{{ $groupOpen ? 'true' : 'false' }}"
                            class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-bold text-[#542D3D] transition hover:bg-white/80 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C9517E]"
                        >
                            <svg class="h-5 w-5 shrink-0 text-[#C9517E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$entry['icon']] ?? $icons['report'] }}"/>
                            </svg>

                            <span class="flex-1">{{ $entry['label'] }}</span>

                            <svg
                                data-menu-chevron
                                class="h-4 w-4 shrink-0 text-[#C9517E] transition-transform duration-200 {{ $groupOpen ? 'rotate-180' : '' }}"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>

                        <div data-menu-panel class="{{ $groupOpen ? '' : 'hidden' }} ml-5 mt-1 space-y-1 border-l border-[#E99AB7]/60 pl-3">
                            @foreach ($entry['items'] as $item)
                                @php
                                    $active = $isActive($item);
                                @endphp

                                <a
                                    href="{{ $item['href'] }}"
                                    @if($active) aria-current="page" @endif
                                    class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium transition {{ $active ? 'bg-[#C9517E] text-white shadow-sm' : 'text-[#542D3D] hover:bg-white/80' }}"
                                >
                                    <svg
                                        class="h-4 w-4 shrink-0 {{ $active ? 'text-white' : 'text-[#C9517E]' }}"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$item['icon']] ?? $icons['report'] }}"/>
                                    </svg>

                                    {{ $item['label'] }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @else
                    @php
                        $active = $isActive($entry);
                    @endphp

                    <a
                        href="{{ $entry['href'] }}"
                        @if($active) aria-current="page" @endif
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ $active ? 'bg-[#C9517E] text-white shadow-sm' : 'text-[#542D3D] hover:bg-white/80' }}"
                    >
                        <svg
                            class="h-5 w-5 shrink-0 {{ $active ? 'text-white' : 'text-[#C9517E]' }}"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$entry['icon']] ?? $icons['report'] }}"/>
                        </svg>

                        {{ $entry['label'] }}
                    </a>
                @endif
            @endforeach
        </nav>
    </aside>

    {{-- KONTEN --}}
    <main class="min-h-screen bg-gradient-to-br from-white via-[#FCE7F0]/70 to-[#E99AB7]/25 pt-16 md:pl-64">
        <div class="p-4 sm:p-6 lg:p-8">
            @hasSection('hide_flash')
            @else
                @php
                    $routeName = request()->route()?->getName() ?? '';
                    $segments = explode('.', $routeName);
                    $pageAction = end($segments);

                    $entities = [
                        'bidan' => 'Akun Bidan',
                        'kader' => 'Akun Kader',
                        'ibu' => 'Akun Ibu',
                        'orang-tua' => 'Akun Ibu',
                        'admins' => 'Akun Admin',
                        'wilayah-kerja' => 'Wilayah',
                        'roles' => 'Role',
                        'permissions' => 'Permission',
                        'data-ibu' => 'Akun Ibu',
                        'data-anak' => 'Data Anak',
                        'jadwal' => 'Jadwal',
                    ];

                    $entity = $entities[$segments[1] ?? ''] ?? null;
                    $failVerb = ['create' => 'Tambah', 'edit' => 'Edit'][$pageAction] ?? null;

                    $popupSuccess = session('success') ?? session('status') ?? session('message');
                    $popupError = session('error');
                    $popupInvalid = $errors->any() && $failVerb;
                    $popupType = ($popupError || $popupInvalid) ? 'error' : ($popupSuccess ? 'success' : null);

                    $popupTitle = $popupType === 'error'
                        ? (($failVerb && $entity) ? "{$failVerb} {$entity} Gagal" : 'Proses Gagal')
                        : $popupSuccess;

                    $popupText = $popupType === 'error'
                        ? ($popupError ?: 'Periksa kembali data yang Anda masukkan.')
                        : null;
                @endphp

                @if ($popupType)
                    <script>
                        document.addEventListener('DOMContentLoaded', function () {
                            SikiaSwal.fire({
                                icon: @json($popupType),
                                iconColor: @json($popupType === 'success' ? '#C9517E' : '#DC2626'),
                                title: @json($popupTitle),
                                text: @json($popupText),
                                confirmButtonText: 'Kembali'
                            });
                        });
                    </script>
                @endif
            @endif

            @yield('content')
        </div>
    </main>

    {{-- MODAL KONFIRMASI LOGOUT --}}
    <div
        id="logoutModal"
        class="fixed inset-0 z-[60] hidden items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="logoutTitle"
    >
        <div class="absolute inset-0 bg-[#542D3D]/50" data-close-logout></div>

        <div class="relative w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl sm:p-8">
            <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-[#FCE7F0] text-[#C9517E]">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17l5-5-5-5M20 12H9m4 8H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h7"/>
                </svg>
            </div>

            <h2 id="logoutTitle" class="text-lg font-bold text-[#542D3D]">
                Apakah Anda yakin ingin keluar dari akun?
            </h2>

            <div class="mt-6 flex justify-center gap-3">
                <button
                    type="button"
                    data-close-logout
                    class="sk-btn sk-btn-secondary"
                >
                    Batal
                </button>

                <form method="POST" action="{{ route('logout') }}" class="m-0 w-32">
                    @csrf

                    <button
                        type="submit"
                        class="sk-btn sk-btn-primary"
                    >
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        // ==========================================
        // DROPDOWN PROFIL
        // ==========================================
        const btn = document.getElementById('profileBtn');
        const dd = document.getElementById('profileDropdown');
        const box = document.getElementById('profileMenu');

        const setDd = (open) => {
            if (!btn || !dd) return;

            dd.classList.toggle('invisible', !open);
            dd.classList.toggle('opacity-0', !open);
            dd.classList.toggle('scale-95', !open);

            btn.setAttribute('aria-expanded', String(open));
        };

        if (btn && dd && box) {
            btn.addEventListener('click', function () {
                setDd(dd.classList.contains('invisible'));
            });

            document.addEventListener('click', function (e) {
                if (!box.contains(e.target)) {
                    setDd(false);
                }
            });
        }

        // ==========================================
        // MODAL LOGOUT
        // ==========================================
        const modal = document.getElementById('logoutModal');

        const setModal = (open) => {
            if (!modal) return;

            modal.classList.toggle('hidden', !open);
            modal.classList.toggle('flex', open);
        };

        document.querySelectorAll('[data-open-logout]').forEach(button => {
            button.addEventListener('click', function () {
                setDd(false);
                setModal(true);
            });
        });

        document.querySelectorAll('[data-close-logout]').forEach(button => {
            button.addEventListener('click', function () {
                setModal(false);
            });
        });

        // ==========================================
        // SIDEBAR MOBILE DAN DESKTOP
        // ==========================================
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const openBtn = document.getElementById('sidebarOpen');

        const isMobile = () => window.innerWidth < 768;

        const setSidebar = (open) => {
            if (!sidebar || !overlay) return;

            if (isMobile()) {
                sidebar.style.setProperty(
                    'transform',
                    open ? 'translateX(0)' : 'translateX(-100%)',
                    'important'
                );

                overlay.classList.toggle('hidden', !open);
                document.body.classList.toggle('overflow-hidden', open);
            } else {
                // Desktop: sidebar selalu tampil
                sidebar.style.setProperty(
                    'transform',
                    'translateX(0)',
                    'important'
                );

                overlay.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }

            if (openBtn) {
                openBtn.setAttribute(
                    'aria-expanded',
                    String(isMobile() && open)
                );
            }
        };

        // Kondisi awal
        setSidebar(false);

        // Tombol hamburger HP
        if (openBtn) {
            openBtn.addEventListener('click', function () {
                setSidebar(true);
            });
        }

        // Klik overlay untuk menutup
        if (overlay) {
            overlay.addEventListener('click', function () {
                setSidebar(false);
            });
        }

        // Klik menu di HP untuk menutup sidebar
        if (sidebar) {
            sidebar.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', function () {
                    if (isMobile()) {
                        setSidebar(false);
                    }
                });
            });
        }

        // Ketika ukuran layar berubah
        window.addEventListener('resize', function () {
            setSidebar(false);
        });


        // ==========================================
        // TOMBOL ESCAPE
        // ==========================================
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                setDd(false);
                setModal(false);
                setSidebar(false);
            }
        });

    });
</script>


    {{-- DROPDOWN GRUP MENU SIDEBAR --}}
    <script>
        document.querySelectorAll('[data-menu-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const group = btn.closest('[data-menu-group]');

                if (!group) return;

                const panel = group.querySelector('[data-menu-panel]');
                const chevron = group.querySelector('[data-menu-chevron]');

                if (!panel) return;

                const isOpen = !panel.classList.contains('hidden');

                panel.classList.toggle('hidden', isOpen);
                btn.setAttribute('aria-expanded', String(!isOpen));

                if (chevron) {
                    chevron.classList.toggle('rotate-180', !isOpen);
                }
            });
        });
    </script>

    {{-- SAPAAN SESUAI JAM --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const h = new Date().getHours();

            const sapaan = h < 4 ? 'Selamat malam'
                : h < 11 ? 'Selamat pagi'
                : h < 15 ? 'Selamat siang'
                : h < 18 ? 'Selamat sore'
                : 'Selamat malam';

            document.querySelectorAll('[data-greeting]').forEach(function (el) {
                el.textContent = sapaan;
            });
        });
    </script>

    {{-- KONFIRMASI HAPUS DAN AKTIF/NONAKTIF --}}
    <script>
        document.addEventListener('submit', function (e) {
            const form = e.target;

            if (!(form instanceof HTMLFormElement) || form.dataset.confirmed) {
                return;
            }

            if (form.hasAttribute('data-confirm-delete')) {
                e.preventDefault();

                SikiaConfirm({
                    danger: true,
                    title: form.dataset.title || (
                        'Apakah akan menghapus akun ' + (form.dataset.name || '') + '?'
                    ),
                    text: form.dataset.text || 'Data akun akan dihapus secara permanen dan tidak dapat dipulihkan. Lanjutkan?',
                    confirmText: form.dataset.confirmText || 'Ya, Hapus Akun'
                }, function () {
                    form.dataset.confirmed = '1';
                    form.submit();
                });

            } else if (form.hasAttribute('data-confirm-toggle')) {
                e.preventDefault();

                const active = form.dataset.active === '1';

                SikiaConfirm({
                    title: (active ? 'Apakah akan menonaktifkan akun ' : 'Apakah akan mengaktifkan akun ') + (form.dataset.name || ''),
                    text: active
                        ? 'Akun nonaktif tidak dapat login ke sistem. Lanjutkan?'
                        : 'Akun aktif dapat kembali login dan menggunakan sistem. Lanjutkan?',
                    confirmText: active ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan'
                }, function () {
                    form.dataset.confirmed = '1';
                    form.submit();
                });
            }
        });
    </script>

    {{-- PENCARIAN --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('input[type="search"][name="search"]').forEach(function (input) {
                const url = new URL(window.location.href);
                const sedangMencari = (url.searchParams.get('search') || '').trim() !== '';

                if (!sedangMencari) return;

                let sudahPindah = false;

                const kembali = function () {
                    if (sudahPindah || input.value.trim() !== '') return;

                    sudahPindah = true;

                    url.searchParams.delete('search');
                    url.searchParams.delete('page');

                    window.location.href = url.toString();
                };

                input.addEventListener('input', kembali);
                input.addEventListener('search', kembali);
            });
        });
    </script>

    {{-- VALIDASI FORM BAHASA INDONESIA --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('form').forEach(function (form) {
                form.querySelectorAll('input, select, textarea').forEach(function (field) {

                    field.addEventListener('invalid', function () {
                        if (field.validity.valueMissing) {
                            field.setCustomValidity('Harap isi kolom ini.');
                        } else if (field.validity.typeMismatch) {
                            field.setCustomValidity('Masukkan format yang benar.');
                        } else if (field.validity.tooShort) {
                            field.setCustomValidity('Isian terlalu pendek.');
                        } else if (field.validity.tooLong) {
                            field.setCustomValidity('Isian terlalu panjang.');
                        } else if (field.validity.patternMismatch) {
                            field.setCustomValidity('Format isian tidak sesuai.');
                        }
                    });

                    field.addEventListener('input', function () {
                        field.setCustomValidity('');
                    });

                    field.addEventListener('change', function () {
                        field.setCustomValidity('');
                    });
                });
            });
        });
    </script>
<script>
    document.addEventListener('DOMContentLoaded', function () {

        // Catat aktivitas pengguna
        function kirimAktivitas() {
            if (document.visibilityState !== 'visible') {
                return;
            }

            fetch("{{ route('aktivitas.heartbeat') }}", {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({})
            });
        }

        // Catat saat halaman dibuka
        kirimAktivitas();

        // Perbarui setiap 20 detik
        setInterval(kirimAktivitas, 20000);

        // Perbarui saat pengguna kembali membuka tab
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible') {
                kirimAktivitas();
            }
        });

    });
</script>

    {{-- DROPDOWN PINK: hanya tampilan, <select> asli tetap dipakai form --}}
        
    <script>
    (function () {
        function buat(tag, kelas, isi) {
            const el = document.createElement(tag);
            el.className = kelas;
            if (isi !== undefined) el.textContent = isi;
            return el;
        }

        function pasang(sel) {
            const orang = sel.hasAttribute('data-pink-orang');
            const wrap = buat('div', 'sk-dd');
            const btn = buat('button', 'sk-dd-btn');
            const teks = buat('span', 'sk-dd-teks');
            const panel = buat('div', 'sk-dd-panel');
            const list = buat('ul', 'sk-dd-list');

            btn.type = 'button';
            btn.setAttribute('aria-haspopup', 'listbox');
            btn.append(teks, buat('span', 'sk-dd-panah', '▾'));
            list.setAttribute('role', 'listbox');
            panel.appendChild(list);
            if (sel.multiple) wrap.classList.add('ganda');

            // Kolom cari untuk daftar panjang (mis. Pilih Ibu)
            if (sel.options.length > 9) {
                const cari = buat('input', 'sk-dd-cari');
                cari.type = 'search';
                cari.placeholder = 'Ketik untuk mencari';
                cari.setAttribute('aria-label', 'Cari pilihan');
                cari.addEventListener('input', function (e) {
                    e.stopPropagation();
                    const kata = cari.value.trim().toLowerCase();
                    Array.from(list.children).forEach(li => li.hidden = !li.textContent.toLowerCase().includes(kata));
                });
                cari.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
                panel.prepend(cari);
            }

            sel.parentNode.insertBefore(wrap, sel);
            wrap.append(btn, panel, sel);
            sel.className = 'sk-dd-native';
            sel.tabIndex = -1;

            function atur(buka) {
                wrap.classList.toggle('buka', buka);
                btn.setAttribute('aria-expanded', String(buka));
            }

            function gambar() {
                const semua = Array.from(sel.options);
                const dipilih = semua.filter(o => o.selected && o.value !== '');
                const kosong = semua.find(o => o.value === '');

                teks.textContent = dipilih.length
                    ? dipilih.map(o => o.text.trim()).join(', ')
                    : (kosong ? kosong.text.trim() : 'Pilih');
                teks.classList.toggle('kosong', !dipilih.length);
                btn.disabled = sel.disabled;
                list.innerHTML = '';

                const tampil = semua.filter(o => o.value !== '' && !o.hidden);

                if (!tampil.length) {
                    list.appendChild(buat('li', 'sk-dd-info', sel.dataset.kosong || 'Belum ada pilihan.'));
                }

                tampil.forEach(function (o) {
                    const li = buat('li', '');
                    const b = buat('button', 'sk-dd-item' + (o.selected ? ' pilih' : ''));
                    const nama = o.text.trim();

                    b.type = 'button';
                    b.disabled = o.disabled;
                    b.setAttribute('role', 'option');
                    b.setAttribute('aria-selected', String(o.selected));

                    if (orang) b.appendChild(buat('span', 'sk-dd-avatar', nama.charAt(0).toUpperCase()));
                    b.appendChild(buat('span', 'sk-dd-nama', nama));
                    b.appendChild(buat('span', 'sk-dd-cek', '✓'));

                    b.addEventListener('click', function () {
                        const maks = Number(sel.dataset.maks || 0);

                        if (sel.multiple && !o.selected && maks && sel.selectedOptions.length >= maks) {
                            SikiaSwal.fire({ icon: 'info', iconColor: '#B83265', title: 'Maksimal ' + maks + ' Kader.' });
                            return;
                        }

                        if (sel.multiple) o.selected = !o.selected; else sel.value = o.value;

                        const bertahap = o.value.startsWith('kelurahan:') || o.value === 'ganti_kelurahan';
                        sel.dispatchEvent(new Event('change', { bubbles: true }));
                        gambar();
                        if (!sel.multiple && !bertahap) atur(false);
                    });

                    li.appendChild(b);
                    list.appendChild(li);
                });
            }

            btn.addEventListener('click', function () {
                const buka = !wrap.classList.contains('buka');
                if (buka) gambar();
                atur(buka);
            });

            sel.labels.forEach(l => l.addEventListener('click', e => { e.preventDefault(); btn.click(); }));

            document.addEventListener('click', function (e) {
                const jalur = e.composedPath();
                if (!jalur.includes(wrap) && !Array.from(sel.labels).some(l => jalur.includes(l))) atur(false);
            });

            wrap.addEventListener('keydown', e => { if (e.key === 'Escape') { atur(false); btn.focus(); } });
            sel.addEventListener('change', gambar);
            new MutationObserver(gambar).observe(sel, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'hidden', 'selected'] });
            gambar();
        }

        // Jadwal: Bidan dan Kader disaring sesuai kelurahan/desa
        function saringPetugas() {
            const sumber = document.getElementById('rw_id') || document.getElementById('id_wilayah_kerja');
            const petugas = ['id_kader', 'id_bidan'].map(id => document.getElementById(id)).filter(Boolean);

            if (!sumber || !petugas.length) return;

            function saring() {
                const kel = sumber.dataset.kelurahan || sumber.selectedOptions[0]?.dataset.kelurahan || '';

                petugas.forEach(function (sel) {
                    sel.dataset.kosong = kel ? 'Belum ada petugas di desa ini.' : 'Pilih kelurahan/desa terlebih dahulu.';

                    Array.from(sel.options).forEach(function (o) {
                        if (o.value === '') return;
                        const sesuai = !!kel && o.dataset.kelurahan === kel;
                        if (!sesuai) o.selected = false;
                        o.hidden = !sesuai;
                        o.disabled = !sesuai;
                    });

                    sel.dispatchEvent(new Event('change', { bubbles: true }));
                });
            }

            sumber.addEventListener('change', saring);
            saring();
        }

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('select[data-pink]').forEach(pasang);
            saringPetugas();
        });
    })();
    </script>

    {{-- Kalender tanggal: kodenya ada di components/periode-pink --}}
    <x-periode-pink hanya-script />

    <style>
    .sk-dd-panel.sk-jam{right:auto;width:12rem;min-width:0}
        .sk-waktu{display:grid;grid-template-columns:1fr 1fr;gap:.375rem;padding:.375rem}
        .sk-waktu p{margin:0;padding:.375rem 0;border-radius:.5rem;background:#FCE7F0;text-align:center;font-size:.75rem;font-weight:700;color:#8E2059}
        .sk-waktu ul{height:10rem;overflow-y:auto;margin:.25rem 0 0;padding:0;list-style:none;scrollbar-width:thin;scrollbar-color:#E99AB7 transparent}
        .sk-waktu button{display:block;width:100%;height:2rem;border-radius:.5rem;font-size:.875rem;font-weight:600;color:#542D3D;cursor:pointer}
        .sk-waktu button:hover{background:#FCE7F0}
        .sk-waktu button.pilih{background:#B83265;color:#fff}
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const dua = n => String(n).padStart(2, '0');

            document.querySelectorAll('input[type="time"][data-pink-time]').forEach(function (input) {
                const wrap = document.createElement('div');
                const btn = document.createElement('button');
                const teks = document.createElement('span');
                const panel = document.createElement('div');

                wrap.className = 'sk-dd';
                btn.type = 'button';
                btn.className = 'sk-dd-btn';
                panel.className = 'sk-dd-panel sk-jam';

                const ikon = document.createElement('span');
                ikon.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#C9517E" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/></svg>';
                btn.append(teks, ikon);

                input.parentNode.insertBefore(wrap, input);
                wrap.append(btn, panel, input);
                input.className = 'sk-dd-native';
                input.tabIndex = -1;

                function label() {
                    teks.textContent = input.value ? input.value.replace(':', '.') : 'Pilih waktu';
                    teks.className = 'sk-dd-teks' + (input.value ? '' : ' kosong');
                }

                function atur(jam, menit, tutup) {
                    input.value = jam + ':' + menit;
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                    label();
                    if (tutup) wrap.classList.remove('buka'); else gambar();
                }

                function kolom(judul, daftar, aktif, klik) {
                const bungkus = document.createElement('div');
                const p = document.createElement('p');
                const ul = document.createElement('ul');
                p.textContent = judul;
                daftar.forEach(function (nilai) {
                    const li = document.createElement('li');
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.textContent = nilai;
                    b.className = nilai === aktif ? 'pilih' : '';
                    b.addEventListener('click', e => { e.stopPropagation(); klik(nilai); });
                    li.appendChild(b);
                    ul.appendChild(li);
                });
                bungkus.append(p, ul);
                return bungkus;
            }

            function gambar() {
                const [jam, menit] = input.value ? input.value.split(':') : ['', ''];
                const daftarJam = Array.from({ length: 24 }, (_, i) => dua(i));
                const daftarMenit = Array.from({ length: 60 }, (_, i) => dua(i));
                const isi = document.createElement('div');
                isi.className = 'sk-waktu';
                isi.append(
                    kolom('Jam', daftarJam, jam, v => atur(v, menit || '00', false)),
                    kolom('Menit', daftarMenit, menit, v => atur(jam || '09', v, true))
                );
                panel.replaceChildren(isi);
                gulir();
            }

            // Geser tiap kolom ke angka yang dipilih
            function gulir() {
                panel.querySelectorAll('ul').forEach(function (ul) {
                    const t = ul.querySelector('.pilih');
                    if (t) ul.scrollTop = t.parentElement.offsetTop - ul.offsetTop - 64;
                });
            }

            btn.addEventListener('click', function () {
                    const buka = !wrap.classList.contains('buka');
                    if (buka) gambar();
                    wrap.classList.toggle('buka', buka);
                if (buka) gulir();
                });

                input.labels.forEach(l => l.addEventListener('click', e => { e.preventDefault(); btn.click(); }));

                document.addEventListener('click', function (e) {
                    const jalur = e.composedPath();
                    if (!jalur.includes(wrap) && !Array.from(input.labels).some(l => jalur.includes(l))) wrap.classList.remove('buka');
                });

                label();
            });
        });
    </script>
    @stack('scripts')

</body>
</html>