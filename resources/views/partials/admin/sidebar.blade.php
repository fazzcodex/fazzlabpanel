@php
    $currentRoute = (string) Route::currentRouteName();
    $isActive = static fn (string $prefix): bool => str_starts_with($currentRoute, $prefix);
    $sections = [
        'manajemen' => [
            'label' => 'Manajemen',
            'icon' => 'fa fa-cubes',
            'links' => [
                ['route' => 'admin.servers', 'match' => 'admin.servers', 'label' => 'Server', 'icon' => 'fa fa-server'],
                ['route' => 'admin.nodes', 'match' => 'admin.nodes', 'label' => 'Node', 'icon' => 'fa fa-sitemap'],
                ['route' => 'admin.databases', 'match' => 'admin.databases', 'label' => 'Database', 'icon' => 'fa fa-database'],
                ['route' => 'admin.locations', 'match' => 'admin.locations', 'label' => 'Lokasi', 'icon' => 'fa fa-globe'],
                ['route' => 'admin.users', 'match' => 'admin.users', 'label' => 'Pengguna', 'icon' => 'fa fa-users'],
            ],
        ],
        'operasional' => [
            'label' => 'Operasional',
            'icon' => 'fa fa-tasks',
            'links' => [
                ['route' => 'admin.requests', 'match' => 'admin.requests', 'label' => 'Permintaan Server', 'icon' => 'fa fa-inbox'],
                ['route' => 'admin.maintenance', 'match' => 'admin.maintenance', 'label' => 'Pemeliharaan', 'icon' => 'fa fa-wrench'],
                ['route' => 'admin.updates', 'match' => 'admin.updates', 'label' => 'Pusat Pembaruan', 'icon' => 'fa fa-refresh'],
                ['route' => 'admin.activity', 'match' => 'admin.activity', 'label' => 'Log Aktivitas', 'icon' => 'fa fa-history'],
            ],
        ],
        'dukungan' => [
            'label' => 'Dukungan',
            'icon' => 'fa fa-life-ring',
            'links' => [
                ['route' => 'admin.tickets', 'match' => 'admin.tickets', 'label' => 'Tiket Dukungan', 'icon' => 'fa fa-ticket'],
                ['route' => 'admin.announcements', 'match' => 'admin.announcements', 'label' => 'Pengumuman', 'icon' => 'fa fa-bullhorn'],
            ],
        ],
        'toko' => [
            'label' => 'Toko', 'icon' => 'fa fa-shopping-cart',
            'links' => [
                ['route'=>'admin.store','match'=>'admin.store','label'=>'Ringkasan Toko','icon'=>'fa fa-dashboard'],
                ['route'=>'admin.store.plans','match'=>'admin.store.plans','label'=>'Paket & Harga','icon'=>'fa fa-tags'],
                ['route'=>'admin.store.orders','match'=>'admin.store.orders','label'=>'Pesanan','icon'=>'fa fa-shopping-cart'],
                ['route'=>'admin.store.giveaways','match'=>'admin.store.giveaways','label'=>'Giveaway','icon'=>'fa fa-trophy'],
                ['route'=>'admin.store.coupons','match'=>'admin.store.coupons','label'=>'Kupon','icon'=>'fa fa-gift'],
                ['route'=>'admin.store.reports','match'=>'admin.store.reports','label'=>'Laporan Pendapatan','icon'=>'fa fa-bar-chart'],
                ['route'=>'admin.store.knowledge','match'=>'admin.store.knowledge','label'=>'Pusat Bantuan','icon'=>'fa fa-question-circle'],
                ['route'=>'admin.store.settings','match'=>'admin.store.settings','label'=>'Pengaturan Toko','icon'=>'fa fa-sliders'],
                ['route'=>'admin.fazz.status','match'=>'admin.fazz.status','label'=>'Status Page','icon'=>'fa fa-heartbeat'],
                ['route'=>'admin.fazz.autoheal-rules','match'=>'admin.fazz.autoheal-rules','label'=>'Autoheal per Egg','icon'=>'fa fa-heart'],
                ['route'=>'admin.fazz.blueprints','match'=>'admin.fazz.blueprints','label'=>'Blueprint Resmi','icon'=>'fa fa-clone'],
                ['route'=>'admin.fazz.activity','match'=>'admin.fazz.activity','label'=>'Timeline Pengguna','icon'=>'fa fa-history'],
                ['route'=>'admin.fazz.pools','match'=>'admin.fazz.pools','label'=>'Kuota Kelas/Tim','icon'=>'fa fa-users'],
                ['route'=>'admin.fazz.panel-backup','match'=>'admin.fazz.panel-backup','label'=>'Backup Panel','icon'=>'fa fa-database'],
            ],
        ],
        'sistem' => [
            'label' => 'Sistem',
            'icon' => 'fa fa-cog',
            'links' => [
                ['route' => 'admin.index', 'match' => 'admin.index', 'label' => 'Ringkasan', 'icon' => 'fa fa-home'],
                ['route' => 'admin.mounts', 'match' => 'admin.mounts', 'label' => 'Mount', 'icon' => 'fa fa-magic'],
                ['route' => 'admin.nests', 'match' => 'admin.nests', 'label' => 'Nest', 'icon' => 'fa fa-th-large'],
                ['route' => 'admin.api.index', 'match' => 'admin.api', 'label' => 'API Aplikasi', 'icon' => 'fa fa-gamepad'],
                ['route' => 'admin.settings', 'match' => 'admin.settings', 'label' => 'Pengaturan', 'icon' => 'fa fa-wrench'],
            ],
        ],
    ];
@endphp
<aside class="main-sidebar fazzlab-sidebar">
    <section class="sidebar">
        <div class="fazzlab-sidebar-search">
            <i class="fa fa-search"></i>
            <input id="fazzlab-admin-search" type="search" placeholder="Cari menu..." aria-label="Cari menu" autocomplete="off">
        </div>
        <ul class="sidebar-menu fazzlab-sidebar-menu" id="fazzlab-admin-menu">
            @foreach ($sections as $key => $section)
                @php
                    $hasActiveLink = false;
                    foreach ($section['links'] as $link) {
                        if ($isActive($link['match'])) {
                            $hasActiveLink = true;
                            break;
                        }
                    }
                @endphp
                <li class="fazzlab-nav-group{{ $hasActiveLink ? ' expanded' : '' }}" data-group="{{ $key }}" data-active="{{ $hasActiveLink ? '1' : '0' }}">
                    <button type="button" class="fazzlab-nav-toggle" aria-expanded="{{ $hasActiveLink ? 'true' : 'false' }}" aria-controls="fazzlab-nav-{{ $key }}">
                        <i class="{{ $section['icon'] }}"></i>
                        <span>{{ $section['label'] }}</span>
                        <i class="fa fa-angle-left pull-right fazzlab-nav-chevron"></i>
                    </button>
                    <ul class="sidebar-menu fazzlab-nav-links" id="fazzlab-nav-{{ $key }}">
                        @foreach ($section['links'] as $link)
                            @if (Route::has($link['route']))
                                <li class="fazzlab-nav-item{{ $isActive($link['match']) ? ' active' : '' }}" data-label="{{ strtolower($link['label']) }}">
                                    <a href="{{ route($link['route']) }}">
                                        <i class="{{ $link['icon'] }}"></i> <span>{{ $link['label'] }}</span>
                                    </a>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </li>
            @endforeach
            <li class="fazzlab-nav-empty" hidden>Tidak ada menu</li>
        </ul>
    </section>
</aside>
<style>
    .fazzlab-sidebar.main-sidebar {
        top: 0;
        bottom: 0;
        height: 100vh;
        box-sizing: border-box;
        overflow-x: hidden;
        overflow-y: auto;
        background: #1c1917;
        border-right: 1px solid #302419;
        scrollbar-width: thin;
        scrollbar-color: #513a29 #1c1917;
    }
    .fazzlab-sidebar.main-sidebar::-webkit-scrollbar { width: 6px; height: 6px; }
    .fazzlab-sidebar.main-sidebar::-webkit-scrollbar-track { background: #1c1917; }
    .fazzlab-sidebar.main-sidebar::-webkit-scrollbar-thumb { background: #513a29; border-radius: 3px; }
    .fazzlab-sidebar.main-sidebar::-webkit-scrollbar-thumb:hover { background: #ea580c; }
    .fazzlab-sidebar .fazzlab-sidebar-search {
        position: relative;
        padding: 12px 14px;
        border-bottom: 1px solid #302419;
    }
    .fazzlab-sidebar .fazzlab-sidebar-search > .fa-search {
        position: absolute;
        top: 20px;
        left: 26px;
        color: #a98d77;
        font-size: 13px;
    }
    .fazzlab-sidebar .fazzlab-sidebar-search input {
        width: 100%;
        padding: 8px 10px 8px 32px;
        border: 1px solid #3a2b20;
        border-radius: 3px;
        background: #241c17;
        color: #f5eee7;
        font-size: 13px;
        outline: none;
    }
    .fazzlab-sidebar .fazzlab-sidebar-search input::placeholder { color: #9a8b7e; }
    .fazzlab-sidebar .fazzlab-sidebar-search input:focus {
        border-color: #ea580c;
        box-shadow: 0 0 0 2px rgba(234, 88, 12, .15);
    }
    .fazzlab-sidebar .fazzlab-sidebar-menu,
    .fazzlab-sidebar .fazzlab-nav-links { list-style: none; margin: 0; padding: 0; }
    .fazzlab-sidebar .fazzlab-nav-toggle {
        display: flex;
        align-items: center;
        width: 100%;
        padding: 11px 18px;
        border: 0;
        border-bottom: 1px solid #2a2019;
        background: #211a15;
        color: #d6c3b3;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: .4px;
        text-align: left;
        text-transform: uppercase;
        cursor: pointer;
    }
    .fazzlab-sidebar .fazzlab-nav-toggle:hover,
    .fazzlab-sidebar .fazzlab-nav-toggle:focus { background: #2b2019; color: #fff; outline: none; }
    .fazzlab-sidebar .fazzlab-nav-toggle > .fa:first-child { width: 20px; color: #fb923c; }
    .fazzlab-sidebar .fazzlab-nav-toggle > .fazzlab-nav-chevron {
        float: none;
        width: auto;
        margin: 0;
        color: #a98d77;
        transition: transform .15s ease;
    }
    .fazzlab-sidebar .fazzlab-nav-group.expanded > .fazzlab-nav-toggle { color: #fff; }
    .fazzlab-sidebar .fazzlab-nav-group.expanded > .fazzlab-nav-toggle > .fazzlab-nav-chevron { transform: rotate(-90deg); }
    .fazzlab-sidebar .fazzlab-nav-links { display: none; padding: 4px 0; background: #171310; }
    .fazzlab-sidebar .fazzlab-nav-group.expanded > .fazzlab-nav-links { display: block; }
    .fazzlab-sidebar .fazzlab-nav-links > li > a {
        display: block;
        padding: 8px 16px 8px 26px;
        border-left: 3px solid transparent;
        color: #c9bcb0;
        font-size: 13px;
    }
    .fazzlab-sidebar .fazzlab-nav-links > li > a > .fa { width: 20px; color: #a98d77; }
    .fazzlab-sidebar .fazzlab-nav-links > li > a:hover { background: rgba(234, 88, 12, .10); color: #fff; text-decoration: none; }
    .fazzlab-sidebar .fazzlab-nav-links > li.active > a {
        border-left-color: #ea580c;
        background: rgba(234, 88, 12, .16);
        color: #fff;
        font-weight: 600;
    }
    .fazzlab-sidebar .fazzlab-nav-links > li.active > a > .fa { color: #fb923c; }
    .fazzlab-sidebar .fazzlab-nav-empty { padding: 12px 20px; color: #9a8b7e; font-size: 13px; font-style: italic; }
    .fazzlab-sidebar [hidden] { display: none !important; }
</style>
<script>
    (function () {
        var KEY = 'fazzlab-admin-nav';
        var menu = document.getElementById('fazzlab-admin-menu');
        var search = document.getElementById('fazzlab-admin-search');
        if (!menu || !search) {
            return;
        }

        var groups = Array.prototype.slice.call(menu.querySelectorAll('.fazzlab-nav-group'));
        var empty = menu.querySelector('.fazzlab-nav-empty');
        var state = {};

        try {
            state = JSON.parse(localStorage.getItem(KEY) || '{}') || {};
        } catch (error) {
            state = {};
        }
        if (typeof state !== 'object' || state === null || Array.isArray(state)) {
            state = {};
        }

        function persist() {
            try {
                localStorage.setItem(KEY, JSON.stringify(state));
            } catch (error) {
                // Penyimpanan tidak tersedia; navigasi tetap berfungsi.
            }
        }

        function setExpanded(group, expanded, save) {
            var key = group.getAttribute('data-group');
            var toggle = group.querySelector('.fazzlab-nav-toggle');
            group.classList.toggle('expanded', expanded);
            if (toggle) {
                toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            }
            if (save) {
                if (expanded) {
                    delete state[key];
                } else {
                    state[key] = true;
                }
                persist();
            }
        }

        groups.forEach(function (group) {
            var key = group.getAttribute('data-group');
            var active = group.getAttribute('data-active') === '1';
            setExpanded(group, active || state[key] !== true, false);
            if (active && state[key]) {
                delete state[key];
                persist();
            }

            var toggle = group.querySelector('.fazzlab-nav-toggle');
            if (toggle) {
                toggle.addEventListener('click', function () {
                    setExpanded(group, !group.classList.contains('expanded'), true);
                });
            }
        });

        function filter() {
            var term = search.value.trim().toLowerCase();
            var total = 0;

            groups.forEach(function (group) {
                var matches = 0;
                var items = Array.prototype.slice.call(group.querySelectorAll('.fazzlab-nav-item'));
                items.forEach(function (item) {
                    var visible = term === '' || (item.getAttribute('data-label') || '').indexOf(term) !== -1;
                    item.hidden = !visible;
                    if (visible) {
                        matches++;
                    }
                });

                group.hidden = term !== '' && matches === 0;
                total += matches;

                if (term !== '') {
                    if (matches > 0) {
                        setExpanded(group, true, false);
                    }
                } else {
                    setExpanded(group, group.getAttribute('data-active') === '1' || state[group.getAttribute('data-group')] !== true, false);
                }
            });

            if (empty) {
                empty.hidden = total !== 0;
            }
        }

        search.addEventListener('input', filter);
        search.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && search.value !== '') {
                search.value = '';
                filter();
            }
        });
    })();
</script>
