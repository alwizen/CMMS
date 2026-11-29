<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Rumat') }} - Sistem Manajemen Pemeliharaan Aset</title>
    <meta name="description" content="Rumat mengelola jadwal perawatan preventif, work order, housekeeping, inspection HSSE, dokumen teknis, dan riwayat aset dalam satu sistem terpusat.">
    <link rel="icon" href="{{ asset('img/fav.svg') }}">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    <style>
        :root { color-scheme: light; }

        body {
            -webkit-font-smoothing: antialiased;
            text-rendering: optimizeLegibility;
        }

        .num {
            font-variant-numeric: tabular-nums;
            font-feature-settings: "tnum";
        }

        .tab {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            min-height: 44px;
            white-space: nowrap;
            border: 1px solid var(--color-rule);
            border-radius: .625rem;
            padding: .5rem .9rem;
            font-size: .8125rem;
            font-weight: 500;
            color: color-mix(in oklab, var(--color-ink) 70%, transparent);
            background: #fff;
            transition: background-color .18s ease, color .18s ease, border-color .18s ease;
        }

        .tab:hover {
            border-color: color-mix(in oklab, var(--color-ink) 30%, transparent);
            color: var(--color-ink);
        }

        .tab[aria-selected="true"] {
            background: var(--color-ink);
            border-color: var(--color-ink);
            color: #fff;
        }

        .tab .tab-count {
            font-size: .6875rem;
            line-height: 1;
            padding: .2rem .38rem;
            border-radius: .3rem;
            background: color-mix(in oklab, var(--color-ink) 7%, transparent);
            color: color-mix(in oklab, var(--color-ink) 55%, transparent);
        }

        .tab[aria-selected="true"] .tab-count {
            background: rgba(255, 255, 255, .16);
            color: rgba(255, 255, 255, .85);
        }

        .tab-strip {
            scrollbar-width: none;
            -ms-overflow-style: none;
        }

        .tab-strip::-webkit-scrollbar { display: none; }

        .reveal {
            opacity: 0;
            transform: translateY(12px);
            transition: opacity .55s ease, transform .55s ease;
        }

        .reveal.is-visible { opacity: 1; transform: translateY(0); }

        a, button { -webkit-tap-highlight-color: transparent; }

        :focus-visible {
            outline: 2px solid var(--color-gold);
            outline-offset: 3px;
            border-radius: .25rem;
        }

        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            .reveal { opacity: 1; transform: none; transition: none; }
            * { animation-duration: .001ms !important; transition-duration: .001ms !important; }
        }
    </style>
</head>
<body class="bg-paper font-sans text-ink">

    @php
        $moduleGroups = [
            'maintenance' => [
                'label' => 'Maintenance',
                'code' => 'MNT',
                'intro' => 'Siklus perawatan preventif dan korektif, dari rencana sampai arsip pekerjaan.',
                'items' => [
                    ['name' => 'Maintenance Dashboard', 'panel' => 'Admin', 'desc' => 'Ringkasan pekerjaan aktif, work order terlambat, dan status perawatan preventif.'],
                    ['name' => 'Work Order', 'panel' => 'Admin + Lapangan', 'desc' => 'Penerbitan work order otomatis maupun manual, penugasan koordinator dan teknisi, checklist per aktivitas, serta approval.'],
                    ['name' => 'Maintenance Request', 'panel' => 'Admin + Lapangan', 'desc' => 'Laporan kerusakan dari lapangan, persetujuan supervisor, dan konversi menjadi work order.'],
                    ['name' => 'Temuan', 'panel' => 'Admin + Lapangan', 'desc' => 'Temuan hasil checklist work order dengan tingkat keparahan, foto, dan tindak lanjut.'],
                    ['name' => 'Maintenance History', 'panel' => 'Admin', 'desc' => 'Arsip pekerjaan selesai berisi durasi, temuan, dan tindakan, siap diekspor ke PDF.'],
                    ['name' => 'Kalender Maintenance', 'panel' => 'Admin + Lapangan', 'desc' => 'Jadwal preventif dan work order dalam tampilan kalender per periode.'],
                    ['name' => 'Downtime', 'panel' => 'Admin', 'desc' => 'Perhitungan downtime tidak terencana dari waktu laporan sampai work order ditutup.'],
                ],
            ],
            'housekeeping' => [
                'label' => 'Housekeeping',
                'code' => 'HSK',
                'intro' => 'Pekerjaan kebersihan harian per area dan fasilitas, lengkap dengan SLA dan verifikasi.',
                'items' => [
                    ['name' => 'Housekeeping Dashboard', 'panel' => 'Admin', 'desc' => 'Progres plan harian, kepatuhan SLA, dan pekerjaan yang menunggu verifikasi supervisor.'],
                    ['name' => 'Plan Harian', 'panel' => 'Admin + Lapangan', 'desc' => 'Rencana kerja per area dan fasilitas, penugasan manpower, checklist harian, dan verifikasi.'],
                    ['name' => 'Housekeeping Request', 'panel' => 'Admin + Lapangan', 'desc' => 'Permintaan pekerjaan tambahan dari area dengan alur persetujuan dan penjadwalan.'],
                    ['name' => 'Master Checklist', 'panel' => 'Admin', 'desc' => 'Daftar item pekerjaan housekeeping per fasilitas sebagai dasar penyusunan plan.'],
                    ['name' => 'Housekeeping Area', 'panel' => 'Admin', 'desc' => 'Area dan fasilitas beserta batas SLA penyelesaian untuk setiap pekerjaan.'],
                    ['name' => 'Manpower', 'panel' => 'Admin', 'desc' => 'Data petugas housekeeping dan penugasan pada area yang menjadi tanggung jawabnya.'],
                    ['name' => 'Report Pekerjaan', 'panel' => 'Admin + Lapangan', 'desc' => 'Rekap pekerjaan housekeeping per periode dan ekspor laporan untuk evaluasi.'],
                ],
            ],
            'hsse' => [
                'label' => 'HSSE',
                'code' => 'HSE',
                'intro' => 'Inspeksi keselamatan bulanan per regu dengan pengisian kondisi awal dan akhir.',
                'items' => [
                    ['name' => 'HSSE Dashboard', 'panel' => 'Admin', 'desc' => 'Status inspection bulanan, progres pengisian, dan approval per regu.'],
                    ['name' => 'Inspection Bulanan', 'panel' => 'Admin + Lapangan', 'desc' => 'Checklist As Found dan As Left, dokumentasi foto, approval SPV, dan persetujuan final FTM.'],
                    ['name' => 'Equipment HSSE', 'panel' => 'Admin', 'desc' => 'Daftar peralatan keselamatan per area seperti APAR dan hydrant beserta kondisi terakhir.'],
                    ['name' => 'Tipe Equipment HSSE', 'panel' => 'Admin', 'desc' => 'Master tipe peralatan HSSE dan item checklist yang melekat pada tipe tersebut.'],
                    ['name' => 'Regu', 'panel' => 'Admin', 'desc' => 'Pengelompokan personel sebagai dasar penilaian inspection bulanan.'],
                ],
            ],
            'performance' => [
                'label' => 'Performance',
                'code' => 'KPI',
                'intro' => 'Pengukuran kinerja gabungan dari data maintenance, housekeeping, dan HSSE.',
                'items' => [
                    ['name' => 'KPI Dashboard', 'panel' => 'Admin', 'desc' => 'Skor KPI gabungan per periode dengan rincian capaian tiap metrik dan target.'],
                    ['name' => 'KPI Metric Settings', 'panel' => 'Admin', 'desc' => 'Pengaturan target, bobot, dan status aktif setiap metrik tanpa mengubah formula dasar.'],
                ],
            ],
            'master' => [
                'label' => 'Master Data',
                'code' => 'MST',
                'intro' => 'Fondasi data aset, area, aktivitas, dan dokumen teknis yang dipakai seluruh modul.',
                'items' => [
                    ['name' => 'Company', 'panel' => 'Admin', 'desc' => 'Data perusahaan dan entitas pemilik aset.'],
                    ['name' => 'Equipment Area', 'panel' => 'Admin', 'desc' => 'Area kerja dengan batas wilayah yang digambar langsung pada peta.'],
                    ['name' => 'Equipment', 'panel' => 'Admin + Lapangan', 'desc' => 'Registrasi aset dengan tag number, tipe, status operasi, dan tingkat kekritisan.'],
                    ['name' => 'Equipment Type', 'panel' => 'Admin', 'desc' => 'Master tipe aset sebagai dasar penyusunan aktivitas perawatan.'],
                    ['name' => 'Maintenance Checklist', 'panel' => 'Admin', 'desc' => 'Master aktivitas per tipe aset beserta satuan dan ambang nilai pengukuran.'],
                    ['name' => 'Arsip Dokumen', 'panel' => 'Admin + Lapangan', 'desc' => 'Sertifikat, P&ID, manual, dan drawing dengan penomoran otomatis serta pemantauan masa berlaku.'],
                ],
            ],
            'access' => [
                'label' => 'Akses',
                'code' => 'ACS',
                'intro' => 'Pengelolaan pengguna, hak akses, keamanan akun, dan notifikasi.',
                'items' => [
                    ['name' => 'Pengguna', 'panel' => 'Admin', 'desc' => 'Akun pengguna, peran, serta undangan bergaya tautan bertanda tangan yang sekali pakai.'],
                    ['name' => 'Peran & Izin', 'panel' => 'Admin', 'desc' => 'Hak akses per peran untuk panel administrasi dan panel lapangan.'],
                    ['name' => 'Site Setting', 'panel' => 'Admin', 'desc' => 'Konfigurasi situs dan format penomoran dokumen operasional.'],
                    ['name' => 'Profil & Keamanan', 'panel' => 'Admin + Lapangan', 'desc' => 'Profil, kata sandi, autentikasi dua faktor, dan token API untuk aplikasi lapangan.'],
                    ['name' => 'Notifikasi', 'panel' => 'Admin + Lapangan', 'desc' => 'Notifikasi dalam aplikasi dan email untuk approval, jadwal mendatang, dan work order terlambat.'],
                ],
            ],
        ];

        $totalModules = collect($moduleGroups)->sum(fn ($group) => count($group['items']));

        $workflow = [
            ['step' => '01', 'title' => 'Penjadwalan', 'desc' => 'Rencana perawatan per aset disusun dengan interval harian hingga tahunan, termasuk penyesuaian hari kerja.'],
            ['step' => '02', 'title' => 'Penerbitan work order', 'desc' => 'Jadwal diterjemahkan menjadi work order dengan checklist, koordinator, dan pelaksana yang ditetapkan.'],
            ['step' => '03', 'title' => 'Eksekusi lapangan', 'desc' => 'Teknisi memperbarui status, mengisi hasil pemeriksaan, dan mengunggah foto melalui panel lapangan.'],
            ['step' => '04', 'title' => 'Arsip & evaluasi', 'desc' => 'Work order yang ditutup menjadi riwayat berisi durasi, temuan, dan tindakan, siap diekspor untuk audit.'],
        ];

        $kpiGroups = [
            [
                'label' => 'Maintenance',
                'note' => 'Per periode work order',
                'metrics' => [
                    ['WO Completion Rate', 'WO selesai dibagi seluruh WO yang dikerjakan, tanpa Cancelled.'],
                    ['On-Time Completion', 'WO selesai tidak melewati akhir hari tanggal mulai.'],
                    ['Checklist Compliance', 'Item checklist tereksekusi dibagi seluruh item work order.'],
                    ['Preventive Ratio', 'Porsi work order preventif terhadap seluruh work order.'],
                    ['WO Terlambat', 'WO belum selesai padahal tanggal mulai sudah lewat.'],
                    ['WO Expired', 'WO melewati batas masa berlaku dan belum selesai.'],
                ],
            ],
            [
                'label' => 'Housekeeping',
                'note' => 'Indoor dan outdoor',
                'metrics' => [
                    ['Task Completion Rate', 'Item checklist berstatus selesai dibagi seluruh item pada plan.'],
                    ['SLA Compliance', 'Plan selesai tidak melewati batas SLA area.'],
                    ['Plan Consistency / SLA Efficiency', 'Konsistensi hari berplan dan efisiensi waktu penyelesaian terhadap SLA.'],
                    ['Window Coverage', 'Hari dalam periode yang tercakup plan dibagi jumlah hari periode.'],
                    ['Dokumentasi Foto', 'Fasilitas berfoto after dibagi seluruh fasilitas terdokumentasi.'],
                    ['Backlog', 'Task yang masih pending atau berjalan pada plan periode.'],
                ],
            ],
            [
                'label' => 'HSSE',
                'note' => 'Bulanan per regu',
                'metrics' => [
                    ['Checklist Completion', 'Item inspection terisi As Found dan As Left dibagi seluruh item regu.'],
                    ['Dokumentasi Foto', 'Item terisi yang memiliki minimal satu foto dibagi seluruh item terisi.'],
                    ['Temuan Abnormal', 'Item dengan hasil akhir abnormal dibagi item yang terisi.'],
                    ['Approval Compliance', 'Inspection yang sudah disetujui final FTM dibagi seluruh inspection regu.'],
                    ['Inspection Belum Final', 'Inspection periode yang masih menunggu persetujuan final.'],
                ],
            ],
        ];

        $specs = [
            ['label' => 'Akses', 'value' => 'Panel web untuk pengawas, supervisor, dan administrator. Panel lapangan untuk teknisi dan petugas.'],
            ['label' => 'Autentikasi', 'value' => 'Sesi web untuk panel, token API untuk aplikasi lapangan, dan autentikasi dua faktor opsional.'],
            ['label' => 'Penomoran', 'value' => 'Format nomor work order, request, plan, schedule, dan dokumen dapat dikonfigurasi.'],
            ['label' => 'Penjadwalan', 'value' => 'Pembuatan work order otomatis untuk rentang hari kerja yang dapat diatur.'],
            ['label' => 'Notifikasi', 'value' => 'Notifikasi dalam aplikasi dan email untuk approval, jadwal mendatang, dan work order terlambat.'],
            ['label' => 'Impor data', 'value' => 'Impor CSV untuk master data aset, area, tipe, dan aktivitas.'],
            ['label' => 'Keluaran', 'value' => 'Ekspor riwayat perawatan dan laporan pekerjaan ke PDF sesuai filter periode, aset, dan area.'],
            ['label' => 'Peta', 'value' => 'Batas wilayah area digambar pada peta untuk memudahkan identifikasi lokasi aset.'],
        ];

        $navLinks = [
            ['href' => '#modul', 'label' => 'Modul'],
            ['href' => '#alur', 'label' => 'Alur kerja'],
            ['href' => '#unduh', 'label' => 'Unduh'],
            ['href' => '#kpi', 'label' => 'KPI'],
            ['href' => '#spesifikasi', 'label' => 'Spesifikasi'],
        ];

        $user = auth()->user();
        $panelUrl = $user && ! $user->canAccessPanel(\Filament\Facades\Filament::getPanel('admin'))
            ? '/app'
            : '/admin';

        $heroSlides = [
            [
                'src' => asset('img/hero.webp'),
                'alt' => 'Teknisi memeriksa aset menggunakan tablet di area kilang',
                'width' => 1670,
                'height' => 941,
                'caption' => 'Pekerjaan lapangan terdokumentasi per aset',
            ],
            [
                'src' => asset('img/bg.webp'),
                'alt' => 'Petugas memeriksa jalur pipa dan valve di area instalasi',
                'width' => 1672,
                'height' => 941,
                'caption' => 'Perawatan preventif dijalankan sesuai jadwal',
            ],
            [
                'src' => asset('img/ft.webp'),
                'alt' => 'Deretan tangki penyimpanan di area operasi',
                'width' => 1672,
                'height' => 941,
                'caption' => 'Riwayat perawatan tersimpan untuk audit',
            ],
        ];
    @endphp

    <a href="#modul" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-[60] focus:rounded-lg focus:bg-ink focus:px-4 focus:py-3 focus:text-sm focus:text-white">
        Lewati ke daftar modul
    </a>

    <header class="fixed inset-x-0 top-0 z-50 px-3 pt-3 sm:px-5">
        <div class="mx-auto max-w-7xl overflow-hidden rounded-2xl border border-white/20 bg-white/70 shadow-lg shadow-ink/10 backdrop-blur-xl">
        <div class="flex h-16 items-center justify-between gap-4 px-5 sm:px-6">
            <a href="/" class="flex items-center" aria-label="Rumat, kembali ke beranda">
                <img src="{{ asset('img/lg.png') }}" alt="Rumat" width="513" height="138" class="h-8 w-auto object-contain">
            </a>

            <nav class="hidden items-center gap-7 text-[13px] font-medium text-ink/70 lg:flex" aria-label="Navigasi utama">
                @foreach ($navLinks as $link)
                    <a href="{{ $link['href'] }}" class="transition-colors hover:text-ink">{{ $link['label'] }}</a>
                @endforeach
            </nav>

            <div class="hidden items-center gap-2 sm:flex">
                @if ($user)
                    <a href="{{ $panelUrl }}" class="inline-flex min-h-11 items-center rounded-lg px-3.5 text-[13px] font-semibold text-ink transition-colors hover:bg-mist">
                        <span class="max-w-[12rem] truncate">{{ $user->name }}</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-rule px-3.5 text-[13px] font-medium text-ink/70 transition-colors hover:bg-mist hover:text-ink">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="/login" class="inline-flex min-h-11 items-center rounded-lg px-3.5 text-[13px] font-medium text-ink/70 transition-colors hover:bg-mist hover:text-ink">
                        Masuk
                    </a>
                    <a href="/admin" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg bg-ink px-4 text-[13px] font-semibold text-white transition-colors hover:bg-ink-2">
                        Panel admin
                    </a>
                @endif
            </div>

            <button
                type="button"
                id="menu-toggle"
                class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-rule text-ink transition-colors hover:bg-mist lg:hidden"
                aria-expanded="false"
                aria-controls="mobile-menu"
                aria-label="Buka menu navigasi"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/>
                </svg>
            </button>
        </div>

        <div id="mobile-menu" class="hidden border-t border-ink/10 bg-paper/95 backdrop-blur-xl lg:hidden" hidden>
            <nav class="px-5 py-4 sm:px-6" aria-label="Navigasi seluler">
                <ul class="grid gap-1">
                    @foreach ($navLinks as $link)
                        <li>
                            <a href="{{ $link['href'] }}" data-menu-link class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-ink/75 transition-colors hover:bg-mist hover:text-ink">
                                {{ $link['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-3 grid gap-2 border-t border-rule pt-3 sm:hidden">
                    @if ($user)
                        <div class="truncate px-3 py-1.5 text-sm font-semibold text-ink">
                            {{ $user->name }}
                        </div>
                        <a href="{{ $panelUrl }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-ink text-sm font-semibold text-white transition-colors hover:bg-ink-2">
                            Buka panel
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-rule text-sm font-medium text-ink/75 transition-colors hover:bg-mist">
                                Keluar
                            </button>
                        </form>
                    @else
                        <a href="/login" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-rule text-sm font-medium text-ink/75 transition-colors hover:bg-mist">
                            Masuk petugas
                        </a>
                        <a href="/admin" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-ink text-sm font-semibold text-white transition-colors hover:bg-ink-2">
                            Panel admin
                        </a>
                    @endif
                </div>
            </nav>
        </div>
        </div>
    </header>

    <main>
        <!-- Hero -->
        <section
            id="beranda"
            class="relative isolate flex min-h-[100svh] flex-col justify-end overflow-hidden bg-ink text-white sm:justify-center"
            aria-roledescription="carousel"
            aria-label="Sorotan Rumat"
            data-hero-slider
        >
            <div class="absolute inset-0" aria-hidden="true">
                @foreach ($heroSlides as $slide)
                    <div
                        class="absolute inset-0 transition-opacity duration-700 ease-out {{ $loop->first ? 'opacity-100' : 'opacity-0' }}"
                        data-slide="{{ $loop->index }}"
                        data-caption="{{ $slide['caption'] }}"
                    >
                        <img
                            src="{{ $slide['src'] }}"
                            alt=""
                            width="{{ $slide['width'] }}"
                            height="{{ $slide['height'] }}"
                            loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                            @if ($loop->first) fetchpriority="high" @endif
                            class="h-full w-full object-cover"
                        >
                    </div>
                @endforeach

                <div class="absolute inset-0 bg-gradient-to-r from-ink via-ink/90 to-ink/40"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-ink via-ink/20 to-transparent"></div>
            </div>

            <div class="relative mx-auto w-full max-w-7xl px-5 py-12 sm:px-8 sm:py-16">
                <div class="reveal is-visible max-w-2xl">
                    <div class="flex items-center gap-3 text-[11px] font-semibold uppercase tracking-[0.18em] text-gold">
                        <span class="h-px w-8 bg-gold"></span>
                        <span>Sistem manajemen pemeliharaan aset</span>
                    </div>

                    <h1 class="mt-5 text-[2rem] font-semibold leading-[1.12] tracking-[-0.02em] sm:text-[2.6rem] lg:text-[3.05rem]">
                        Kendali penuh atas jadwal, pekerjaan, dan riwayat perawatan aset.
                    </h1>

                    <p class="mt-5 text-[15px] leading-relaxed text-white/70">
                        Rumat mencatat siklus perawatan sejak penjadwalan preventif, penerbitan work order,
                        eksekusi di lapangan, hingga penutupan pekerjaan. Housekeeping, inspection HSSE, dan
                        pengukuran KPI berjalan di atas data yang sama.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <a href="/login" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-white px-5 text-[13px] font-semibold text-ink transition-colors hover:bg-white/90">
                            Buka panel administrasi
                        </a>
                    </div>

                    <ul class="mt-8 flex max-w-xl flex-wrap gap-x-5 gap-y-2 text-[12px] text-white/65">
                        @foreach (['Preventif & korektif', 'Housekeeping', 'Inspection HSSE', 'KPI & evaluasi', 'Dokumen teknis', 'Downtime tidak terencana'] as $chip)
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-gold" aria-hidden="true"></span>
                                {{ $chip }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="mt-9 flex flex-wrap items-center gap-x-4 gap-y-3 border-t border-white/15 pt-5">
                    <div class="flex items-center gap-1" role="group" aria-label="Indikator foto sorotan">
                        @foreach ($heroSlides as $slide)
                            <button
                                type="button"
                                data-slide-to="{{ $loop->index }}"
                                aria-label="Tampilkan foto {{ $loop->iteration }}"
                                aria-current="{{ $loop->first ? 'true' : 'false' }}"
                                class="h-11 min-w-6 cursor-pointer px-0.5"
                            >
                                <span class="block h-1 w-7 rounded-full bg-white/30 transition-colors" data-dot="{{ $loop->index }}"></span>
                            </button>
                        @endforeach
                    </div>

                    <p class="text-[11px] uppercase tracking-[0.14em] text-white/60" data-slide-caption>
                        {{ $heroSlides[0]['caption'] }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Modul -->
        <section id="modul" class="border-b border-rule bg-paper scroll-mt-20">
            <div class="mx-auto max-w-7xl px-5 py-14 sm:px-8 sm:py-16">
                <div class="reveal flex flex-wrap items-end justify-between gap-6">
                    <div class="max-w-2xl">
                        <p class="flex items-center gap-3 text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-2">
                            <span class="h-px w-6 bg-brand"></span>
                            01 - Modul
                        </p>
                        <h2 class="mt-4 text-[1.7rem] font-semibold leading-tight tracking-[-0.01em] sm:text-[2.1rem]">
                            {{ $totalModules }} modul, satu alur kerja
                        </h2>
                        <p class="mt-3 text-[14px] leading-relaxed text-ink/70">
                            Seluruh modul operasional tersedia di panel administrasi. Sebagian juga dibuka di
                            panel lapangan agar teknisi dan petugas bisa bekerja langsung dari lokasi.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-4 text-[12px] text-ink/70">
                        <span class="flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-ink" aria-hidden="true"></span> Panel admin</span>
                        <span class="flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-sky" aria-hidden="true"></span> Panel lapangan</span>
                        <span class="flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-brand" aria-hidden="true"></span> Keduanya</span>
                    </div>
                </div>

                <div class="reveal mt-8">
                    <div class="tab-strip -mx-1 flex gap-2 overflow-x-auto px-1 pb-1" role="tablist" aria-label="Grup modul">
                        @foreach ($moduleGroups as $key => $group)
                            <button
                                type="button"
                                class="tab"
                                role="tab"
                                id="tab-{{ $key }}"
                                aria-controls="panel-{{ $key }}"
                                aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                                tabindex="{{ $loop->first ? '0' : '-1' }}"
                                data-tab="{{ $key }}"
                            >
                                {{ $group['label'] }}
                                <span class="tab-count num">{{ count($group['items']) }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="mt-6">
                        @foreach ($moduleGroups as $key => $group)
                            <div
                                id="panel-{{ $key }}"
                                role="tabpanel"
                                aria-labelledby="tab-{{ $key }}"
                                data-panel="{{ $key }}"
                                @if (! $loop->first) hidden @endif
                            >
                                <p class="mb-4 max-w-2xl text-[13px] leading-relaxed text-ink/70">{{ $group['intro'] }}</p>

                                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($group['items'] as $item)
                                        @php
                                            $badge = match ($item['panel']) {
                                                'Admin' => 'border-ink/10 bg-ink/[0.06] text-ink/80',
                                                'Lapangan' => 'border-sky/25 bg-sky/10 text-sky',
                                                default => 'border-brand/20 bg-brand/10 text-brand-2',
                                            };
                                        @endphp
                                        <article class="flex flex-col rounded-xl border border-rule bg-white p-5 transition-colors hover:border-ink/25">
                                            <div class="flex items-start justify-between gap-3">
                                                <h3 class="text-[14px] font-semibold leading-snug">{{ $item['name'] }}</h3>
                                                <span class="shrink-0 rounded-md border px-2 py-0.5 text-[10px] font-semibold uppercase tracking-[0.08em] {{ $badge }}">
                                                    {{ $item['panel'] }}
                                                </span>
                                            </div>
                                            <p class="mt-2 text-[12.5px] leading-relaxed text-ink/70">{{ $item['desc'] }}</p>
                                        </article>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        <!-- Alur kerja -->
        <section id="alur" class="border-b border-rule bg-mist scroll-mt-20">
            <div class="mx-auto max-w-7xl px-5 py-14 sm:px-8 sm:py-16">
                <div class="reveal grid gap-8 lg:grid-cols-[0.9fr_1.1fr] lg:items-end lg:gap-14">
                    <div>
                        <p class="flex items-center gap-3 text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-2">
                            <span class="h-px w-6 bg-brand"></span>
                            02 - Alur kerja
                        </p>
                        <h2 class="mt-4 text-[1.7rem] font-semibold leading-tight tracking-[-0.01em] sm:text-[2.1rem]">
                            Empat tahap yang saling terhubung
                        </h2>
                    </div>
                    <p class="max-w-xl text-[14px] leading-relaxed text-ink/70">
                        Hasil setiap tahap menjadi masukan bagi tahap berikutnya, sehingga tidak ada pekerjaan
                        yang terputus tanpa catatan. Riwayatnya dapat ditelusuri kembali kapan saja.
                    </p>
                </div>

                <ol class="reveal mt-10 grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                    @foreach ($workflow as $step)
                        <li class="relative flex flex-col rounded-xl border border-rule bg-paper p-5">
                            <div class="flex items-center justify-between">
                                <span class="num text-[2rem] font-semibold leading-none tracking-[-0.03em] text-brand">{{ $step['step'] }}</span>
                                <span class="h-2 w-2 rounded-full bg-gold" aria-hidden="true"></span>
                            </div>
                            <h3 class="mt-4 text-[14px] font-semibold">{{ $step['title'] }}</h3>
                            <p class="mt-2 text-[12.5px] leading-relaxed text-ink/70">{{ $step['desc'] }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <!-- Unduh -->
        <section id="unduh" class="relative overflow-hidden border-b border-rule bg-ink text-white scroll-mt-20">
            <img
                src="{{ asset('img/ft.webp') }}"
                alt=""
                width="1672"
                height="941"
                loading="lazy"
                class="absolute inset-0 h-full w-full object-cover opacity-25"
                aria-hidden="true"
            >
            <div class="absolute inset-0 bg-gradient-to-r from-ink via-ink/90 to-ink/60" aria-hidden="true"></div>

            <div class="relative mx-auto max-w-7xl px-5 py-14 sm:px-8 sm:py-16">
                <div class="reveal flex flex-col gap-7 lg:flex-row lg:items-center lg:justify-between">
                    <div class="max-w-xl">
                        <p class="flex items-center gap-3 text-[11px] font-semibold uppercase tracking-[0.18em] text-gold">
                            <span class="h-px w-6 bg-gold"></span>
                            03 - Unduh
                        </p>
                        <h2 class="mt-4 text-[1.6rem] font-semibold leading-tight tracking-[-0.01em] sm:text-[1.9rem]">
                            Unduh aplikasi lapangan Rumat.
                        </h2>
                        <p class="mt-3 text-[14px] leading-relaxed text-white/65">
                            Pasang aplikasi di perangkat Android untuk mengisi checklist, mencatat temuan,
                            dan mengunggah foto langsung dari lokasi kerja.
                        </p>
                    </div>

                    <div class="flex flex-col gap-2.5 sm:flex-row">
                        <a
                            href="https://bit.ly/4zTQkuJ"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-white px-5 text-[13px] font-semibold text-ink transition-colors hover:bg-white/90"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v11m0 0 4-4m-4 4-4-4M5 19h14"/>
                            </svg>
                            Unduh aplikasi (APK)
                        </a>
                        <a href="/login" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-white/25 px-5 text-[13px] font-medium text-white transition-colors hover:border-white/50">
                            Masuk sebagai petugas
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- KPI -->
        <section id="kpi" class="border-b border-rule bg-paper scroll-mt-20">
            <div class="mx-auto max-w-7xl px-5 py-14 sm:px-8 sm:py-16">
                <div class="reveal grid gap-8 lg:grid-cols-[0.9fr_1.1fr] lg:items-end lg:gap-14">
                    <div>
                        <p class="flex items-center gap-3 text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-2">
                            <span class="h-px w-6 bg-brand"></span>
                            04 - Pengukuran
                        </p>
                        <h2 class="mt-4 text-[1.7rem] font-semibold leading-tight tracking-[-0.01em] sm:text-[2.1rem]">
                            Kinerja diukur dari data kerja
                        </h2>
                    </div>
                    <p class="max-w-xl text-[14px] leading-relaxed text-ink/70">
                        Metrik dihitung dari pekerjaan yang benar-benar tercatat, bukan dari input manual terpisah.
                        Target dan bobot tiap metrik dapat disesuaikan tanpa mengubah formula dasarnya.
                    </p>
                </div>

                <div class="reveal mt-10 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($kpiGroups as $group)
                        <article class="rounded-xl border border-rule bg-white p-5">
                            <div class="flex items-baseline justify-between gap-3 border-b border-rule pb-3">
                                <h3 class="text-[14px] font-semibold">{{ $group['label'] }}</h3>
                                <span class="text-[10.5px] font-medium uppercase tracking-[0.08em] text-ink/70">{{ $group['note'] }}</span>
                            </div>
                            <dl class="mt-3 grid gap-3">
                                @foreach ($group['metrics'] as [$metric, $desc])
                                    <div>
                                        <dt class="text-[12.5px] font-semibold text-ink/85">{{ $metric }}</dt>
                                        <dd class="mt-0.5 text-[11.5px] leading-relaxed text-ink/70">{{ $desc }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- Spesifikasi -->
        <section id="spesifikasi" class="border-b border-rule bg-mist scroll-mt-20">
            <div class="mx-auto max-w-7xl px-5 py-14 sm:px-8 sm:py-16">
                <div class="reveal grid gap-8 lg:grid-cols-[0.8fr_1.2fr] lg:gap-14">
                    <div>
                        <p class="flex items-center gap-3 text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-2">
                            <span class="h-px w-6 bg-brand"></span>
                            05 - Spesifikasi
                        </p>
                        <h2 class="mt-4 text-[1.7rem] font-semibold leading-tight tracking-[-0.01em] sm:text-[2.1rem]">
                            Ketentuan teknis
                        </h2>
                        <p class="mt-3 max-w-md text-[14px] leading-relaxed text-ink/70">
                            Konfigurasi yang mengikuti cara kerja tim, bukan sebaliknya. Data master dapat
                            diimpor bertahap dan modul lain diaktifkan sesuai kebutuhan.
                        </p>
                    </div>

                    <dl class="grid gap-x-8 gap-y-5 sm:grid-cols-2">
                        @foreach ($specs as $spec)
                            <div class="border-t border-rule pt-3">
                                <dt class="text-[11px] font-semibold uppercase tracking-[0.1em] text-ink/70">{{ $spec['label'] }}</dt>
                                <dd class="mt-1.5 text-[13px] leading-relaxed text-ink/75">{{ $spec['value'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </div>
        </section>
    </main>

    <footer class="bg-ink text-white">
        <div class="mx-auto max-w-7xl px-5 py-12 sm:px-8">
            <div class="grid gap-10 border-b border-white/10 pb-9 md:grid-cols-[1.4fr_1fr_1fr]">
                <div>
                    <img src="{{ asset('img/dk.png') }}" alt="Rumat" width="865" height="288" loading="lazy" class="h-9 w-auto object-contain">
                    <p class="mt-4 max-w-xs text-[12.5px] leading-relaxed text-white/65">
                        Seluruh data operasional tersimpan terpusat dan hanya dapat diakses pengguna dengan
                        peran sesuai kewenangannya.
                    </p>
                </div>

                <div>
                    <p class="text-[10.5px] font-semibold uppercase tracking-[0.14em] text-white/60">Modul</p>
                    <ul class="mt-3 space-y-2 text-[12.5px] text-white/65">
                        <li><a href="#modul" class="transition-colors hover:text-white">Maintenance</a></li>
                        <li><a href="#modul" class="transition-colors hover:text-white">Housekeeping</a></li>
                        <li><a href="#modul" class="transition-colors hover:text-white">HSSE</a></li>
                        <li><a href="#kpi" class="transition-colors hover:text-white">KPI &amp; evaluasi</a></li>
                        <li><a href="#spesifikasi" class="transition-colors hover:text-white">Spesifikasi</a></li>
                    </ul>
                </div>

                <div>
                    <p class="text-[10.5px] font-semibold uppercase tracking-[0.14em] text-white/60">Akses</p>
                    <ul class="mt-3 space-y-2 text-[12.5px] text-white/65">
                        <li><a href="/admin" class="transition-colors hover:text-white">Panel administrasi</a></li>
                        <li><a href="/app" class="transition-colors hover:text-white">Panel lapangan</a></li>
                        <li><a href="/login" class="transition-colors hover:text-white">Masuk petugas</a></li>
                        <li><a href="#alur" class="transition-colors hover:text-white">Alur kerja</a></li>
                        <li><a href="#unduh" class="transition-colors hover:text-white">Unduh aplikasi</a></li>
                    </ul>
                </div>
            </div>

            <div class="flex flex-col gap-3 pt-6 text-[11px] text-white/60 sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ date('Y') }} Rumat. Seluruh hak dilindungi.</p>
                <a href="/" class="transition-colors hover:text-white">Kembali ke atas</a>
            </div>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const menuToggle = document.getElementById('menu-toggle');
            const mobileMenu = document.getElementById('mobile-menu');

            const closeMenu = () => {
                if (!menuToggle || !mobileMenu) return;
                menuToggle.setAttribute('aria-expanded', 'false');
                menuToggle.setAttribute('aria-label', 'Buka menu navigasi');
                mobileMenu.hidden = true;
                mobileMenu.classList.add('hidden');
            };

            menuToggle?.addEventListener('click', () => {
                const open = menuToggle.getAttribute('aria-expanded') === 'true';
                menuToggle.setAttribute('aria-expanded', open ? 'false' : 'true');
                menuToggle.setAttribute('aria-label', open ? 'Buka menu navigasi' : 'Tutup menu navigasi');
                mobileMenu.hidden = open;
                mobileMenu.classList.toggle('hidden', open);
            });

            mobileMenu?.querySelectorAll('[data-menu-link], a').forEach((link) => {
                link.addEventListener('click', closeMenu);
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') closeMenu();
            });

            window.matchMedia('(min-width: 1024px)').addEventListener('change', (event) => {
                if (event.matches) closeMenu();
            });

            const tabs = Array.from(document.querySelectorAll('[data-tab]'));
            const panels = Array.from(document.querySelectorAll('[data-panel]'));

            const activateTab = (tab, focus = false) => {
                tabs.forEach((item) => {
                    const selected = item === tab;
                    item.setAttribute('aria-selected', selected ? 'true' : 'false');
                    item.tabIndex = selected ? 0 : -1;
                });

                panels.forEach((panel) => {
                    panel.hidden = panel.dataset.panel !== tab.dataset.tab;
                });

                if (focus) tab.focus();
            };

            tabs.forEach((tab, index) => {
                tab.addEventListener('click', () => activateTab(tab));
                tab.addEventListener('keydown', (event) => {
                    let next = null;
                    if (event.key === 'ArrowRight') next = tabs[(index + 1) % tabs.length];
                    if (event.key === 'ArrowLeft') next = tabs[(index - 1 + tabs.length) % tabs.length];
                    if (event.key === 'Home') next = tabs[0];
                    if (event.key === 'End') next = tabs[tabs.length - 1];
                    if (next) {
                        event.preventDefault();
                        activateTab(next, true);
                    }
                });
            });

            const slider = document.querySelector('[data-hero-slider]');

            if (slider) {
                const slides = Array.from(slider.querySelectorAll('[data-slide]'));
                const dots = Array.from(slider.querySelectorAll('[data-slide-to]'));
                const dotBars = Array.from(slider.querySelectorAll('[data-dot]'));
                const caption = slider.querySelector('[data-slide-caption]');
                const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                let current = 0;
                let timer = null;

                const render = (next) => {
                    current = (next + slides.length) % slides.length;

                    slides.forEach((slide, index) => {
                        slide.classList.toggle('opacity-100', index === current);
                        slide.classList.toggle('opacity-0', index !== current);
                    });

                    dots.forEach((dot, index) => dot.setAttribute('aria-current', index === current ? 'true' : 'false'));
                    dotBars.forEach((bar, index) => {
                        bar.classList.toggle('bg-white', index === current);
                        bar.classList.toggle('bg-white/30', index !== current);
                    });

                    if (caption) caption.textContent = slides[current].dataset.caption ?? '';
                };

                const stop = () => {
                    if (timer) {
                        clearInterval(timer);
                        timer = null;
                    }
                };

                const start = () => {
                    stop();
                    if (reduceMotion) return;
                    timer = setInterval(() => render(current + 1), 6000);
                };

                dots.forEach((dot, index) => dot.addEventListener('click', () => {
                    render(index);
                    start();
                }));

                slider.addEventListener('mouseenter', stop);
                slider.addEventListener('mouseleave', start);
                slider.addEventListener('focusin', stop);
                slider.addEventListener('focusout', (event) => {
                    if (!slider.contains(event.relatedTarget)) start();
                });
                document.addEventListener('visibilitychange', () => {
                    if (document.hidden) stop();
                    else start();
                });

                start();
            }

            const revealItems = document.querySelectorAll('.reveal');

            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                revealItems.forEach((el) => el.classList.add('is-visible'));
                return;
            }

            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

            revealItems.forEach((el) => observer.observe(el));
        });
    </script>
</body>
</html>
