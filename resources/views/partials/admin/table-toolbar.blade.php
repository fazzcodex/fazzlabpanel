@php
    $pageKey = $page ?? (Route::currentRouteName() ?: request()->path());
    $pageKey = trim(preg_replace('/[^a-zA-Z0-9]+/', '-', (string) $pageKey), '-');
    $pageKey = $pageKey !== '' ? $pageKey : 'umum';

    $searchAction = $searchAction ?? null;
    $searchName = $searchName ?? 'q';
    $searchValue = $searchValue ?? request()->input($searchName, '');
    $searchPlaceholder = $searchPlaceholder ?? 'Cari...';
    $filters = $filters ?? [];
    $columns = $columns ?? [];
    $actions = $actions ?? [];
    $resetUrl = $resetUrl ?? null;
    $isLocalSearch = empty($searchAction);
@endphp
<style>
    .fazz-toolbar,
    .fazz-table,
    .fazz-page-heading {
        --fazz-bg: #202126;
        --fazz-bg-soft: #292a31;
        --fazz-bg-hover: #31323a;
        --fazz-border: #41424c;
        --fazz-text: #e5e7eb;
        --fazz-muted: #9ca3af;
        --fazz-accent: #ea580c;
        --fazz-accent-hover: #f97316;
        --fazz-accent-soft: #fb923c;
        --fazz-accent-pale: #fdba74;
    }

    .fazz-page-heading {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .fazz-page-heading h1 {
        float: none;
        margin: 0;
    }

    .fazz-page-heading .breadcrumb {
        float: none;
        margin: 0 0 0 auto;
        padding: 0;
        background: transparent;
    }

    .fazz-page-heading .breadcrumb > li + li:before {
        color: var(--fazz-accent);
    }

    .fazz-page-heading .fazz-header-actions {
        flex: 0 0 auto;
    }

    .fazz-primary {
        background: #ea580c;
        border-color: #ea580c;
        color: #fff;
    }

    .fazz-primary:hover,
    .fazz-primary:focus {
        background: #f97316;
        border-color: #f97316;
        color: #fff;
    }

    .fazz-secondary {
        background: #292a31;
        border-color: #41424c;
        color: #e5e7eb;
    }

    .fazz-secondary:hover,
    .fazz-secondary:focus {
        background: #31323a;
        border-color: #fb923c;
        color: #fdba74;
    }

    .fazz-toolbar {
        display: flex;
        align-items: flex-end;
        flex-wrap: wrap;
        gap: 8px;
        padding: 10px 12px;
        background: linear-gradient(180deg, #26272d 0%, #202126 100%);
        border-bottom: 1px solid var(--fazz-border);
        color: var(--fazz-text);
    }

    .fazz-toolbar-left,
    .fazz-toolbar-right {
        display: flex;
        align-items: flex-end;
        flex-wrap: wrap;
        gap: 8px;
    }

    .fazz-toolbar-right {
        margin-left: auto;
    }

    .fazz-field {
        display: flex;
        flex-direction: column;
        gap: 3px;
        min-width: 145px;
    }

    .fazz-field-search {
        flex: 1 1 240px;
        min-width: 200px;
        max-width: 360px;
    }

    .fazz-field-label {
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .02em;
        color: var(--fazz-muted);
        text-transform: uppercase;
    }

    .fazz-toolbar .form-control,
    .fazz-toolbar .input-group-addon {
        background: var(--fazz-bg-soft);
        border-color: var(--fazz-border);
        color: var(--fazz-text);
        box-shadow: none;
    }

    .fazz-toolbar .form-control:focus {
        border-color: var(--fazz-accent);
        box-shadow: 0 0 0 2px rgba(234, 88, 12, .2);
    }

    .fazz-toolbar .input-group-addon {
        color: var(--fazz-accent-soft);
    }

    .fazz-toolbar .btn {
        border-radius: 3px;
    }

    .fazz-columns {
        position: relative;
    }

    .fazz-columns > summary {
        list-style: none;
        cursor: pointer;
    }

    .fazz-columns > summary::-webkit-details-marker {
        display: none;
    }

    .fazz-column-menu {
        position: absolute;
        right: 0;
        top: calc(100% + 6px);
        z-index: 30;
        display: none;
        width: 210px;
        padding: 8px;
        background: var(--fazz-bg-soft);
        border: 1px solid var(--fazz-border);
        border-radius: 4px;
        box-shadow: 0 12px 28px rgba(0, 0, 0, .35);
    }

    .fazz-columns[open] .fazz-column-menu {
        display: block;
    }

    .fazz-column-menu-title {
        padding: 4px 6px 8px;
        color: var(--fazz-accent-pale);
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .fazz-column-option {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 4px 6px;
        color: var(--fazz-text);
        font-size: 12px;
        cursor: pointer;
    }

    .fazz-column-option input {
        accent-color: var(--fazz-accent);
    }

    .fazz-columns-reset {
        margin-top: 4px;
        color: var(--fazz-accent-soft) !important;
    }

    .fazz-table {
        width: 100%;
        margin: 0;
        background: var(--fazz-bg);
        color: var(--fazz-text);
        scroll-margin-top: 130px;
    }

    .fazz-table > thead > tr > th {
        position: sticky;
        top: 118px;
        z-index: 5;
        background: #2b2c33;
        border-bottom: 1px solid var(--fazz-border);
        color: var(--fazz-accent-pale);
        font-size: 12px;
        letter-spacing: .03em;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .fazz-table > tbody > tr > td {
        border-top: 1px solid var(--fazz-border);
        color: var(--fazz-text);
        vertical-align: middle;
    }

    .fazz-table > tbody > tr:hover > td {
        background: var(--fazz-bg-hover);
    }

    .fazz-table a {
        color: var(--fazz-accent-soft);
    }

    .fazz-table a:hover,
    .fazz-table a:focus {
        color: var(--fazz-accent-pale);
    }

    .fazz-table code {
        color: #67e8f9;
        background: rgba(6, 182, 212, .08);
    }

    .fazz-table .fazz-num {
        font-variant-numeric: tabular-nums;
    }

    .fazz-table th[data-col="actions"],
    .fazz-table td[data-col="actions"] {
        white-space: nowrap;
    }

    @media (max-width: 767px) {
        .fazz-toolbar-right {
            width: 100%;
            margin-left: 0;
        }

        .fazz-field-search {
            max-width: none;
        }
    }
</style>
<div class="fazz-toolbar flex flex-wrap items-end gap-2" data-fazz-columns="{{ $pageKey }}">
    @if($isLocalSearch)
        <div class="fazz-toolbar-left flex flex-wrap items-end gap-2" data-fazz-local-search>
    @else
        <form method="GET" action="{{ $searchAction }}" class="fazz-toolbar-left flex flex-wrap items-end gap-2">
    @endif
        <div class="fazz-field fazz-field-search">
            <label class="fazz-field-label" for="fazz-search-{{ $pageKey }}">Pencarian</label>
            <div class="input-group input-group-sm">
                <span class="input-group-addon"><i class="fa fa-search"></i></span>
                <input type="text" id="fazz-search-{{ $pageKey }}" name="{{ $searchName }}"
                       value="{{ $searchValue }}" placeholder="{{ $searchPlaceholder }}"
                       class="form-control input-sm fazz-control" autocomplete="off" aria-label="Pencarian">
            </div>
        </div>
        @foreach($filters as $filter)
            @php
                $filterName = $filter['name'] ?? '';
                $filterLabel = $filter['label'] ?? $filterName;
                $filterCurrent = $filter['current'] ?? '';
                $filterOptions = $filter['options'] ?? [];
                $filterType = $filter['type'] ?? (empty($filterOptions) ? 'text' : 'select');
                $filterPlaceholder = $filter['placeholder'] ?? 'Cari...';
                $filterId = 'fazz-filter-' . $pageKey . '-' . trim(preg_replace('/[^a-zA-Z0-9]+/', '-', (string) $filterName), '-');
            @endphp
            <div class="fazz-field">
                <label class="fazz-field-label" for="{{ $filterId }}">{{ $filterLabel }}</label>
                @if($filterType === 'select')
                    <select id="{{ $filterId }}" name="{{ $filterName }}" class="form-control input-sm fazz-control">
                        @foreach($filterOptions as $optionKey => $option)
                            @php
                                if (is_array($option)) {
                                    $optionValue = (string) ($option['value'] ?? $optionKey);
                                    $optionLabel = (string) ($option['label'] ?? $optionValue);
                                } else {
                                    $optionValue = (string) $optionKey;
                                    $optionLabel = (string) $option;
                                }
                            @endphp
                            <option value="{{ $optionValue }}" @if((string) $filterCurrent === $optionValue) selected @endif>{{ $optionLabel }}</option>
                        @endforeach
                    </select>
                @elseif($filterType === 'date')
                    <input type="date" id="{{ $filterId }}" name="{{ $filterName }}" value="{{ $filterCurrent }}"
                           class="form-control input-sm fazz-control">
                @else
                    <input type="text" id="{{ $filterId }}" name="{{ $filterName }}" value="{{ $filterCurrent }}"
                           placeholder="{{ $filterPlaceholder }}" class="form-control input-sm fazz-control" autocomplete="off">
                @endif
            </div>
        @endforeach
        @if(!$isLocalSearch)
            <button type="submit" class="btn btn-sm fazz-primary"><i class="fa fa-search"></i> Cari</button>
        @endif
        @if($resetUrl)
            <a href="{{ $resetUrl }}" class="btn btn-sm fazz-secondary">Atur ulang</a>
        @elseif($isLocalSearch)
            <button type="button" class="btn btn-sm fazz-secondary fazz-search-clear">Atur ulang</button>
        @endif
    @if($isLocalSearch)
        </div>
    @else
        </form>
    @endif
    <div class="fazz-toolbar-right flex items-center gap-2 ml-auto">
        @if(!empty($columns))
            <details class="fazz-columns">
                <summary class="btn btn-sm fazz-secondary"><i class="fa fa-columns"></i> Kolom <span class="caret"></span></summary>
                <div class="fazz-column-menu">
                    <div class="fazz-column-menu-title">Tampilkan kolom</div>
                    @foreach($columns as $column)
                        <label class="fazz-column-option">
                            <input type="checkbox" data-column-toggle="{{ $column['key'] }}" checked>
                            <span>{{ $column['label'] }}</span>
                        </label>
                    @endforeach
                    <button type="button" class="btn btn-link btn-xs fazz-columns-reset">Atur ulang kolom</button>
                </div>
            </details>
        @endif
        @if(is_array($actions))
            @foreach($actions as $action)
                <a href="{{ $action['url'] ?? '#' }}" class="btn btn-sm {{ $action['class'] ?? 'fazz-secondary' }}">
                    @if(!empty($action['icon']))<i class="fa {{ $action['icon'] }}"></i> @endif{{ $action['label'] ?? 'Aksi' }}
                </a>
            @endforeach
        @elseif(!empty($actions))
            {!! $actions !!}
        @endif
    </div>
</div>
<script>
    (function () {
        'use strict';

        function initToolbars() {
            var toolbars = document.querySelectorAll('.fazz-toolbar[data-fazz-columns]');

            Array.prototype.forEach.call(toolbars, function (toolbar) {
                var key = toolbar.getAttribute('data-fazz-columns');
                var storageKey = 'fazzlab-columns-' + key;
                var box = toolbar.closest('.box');
                var table = box ? box.querySelector('table.fazz-table') : null;
                var toggles = toolbar.querySelectorAll('[data-column-toggle]');
                var state = {};

                try {
                    var saved = JSON.parse(localStorage.getItem(storageKey) || 'null');
                    if (saved && typeof saved === 'object') {
                        state = saved;
                    }
                } catch (error) {
                    state = {};
                }

                Array.prototype.forEach.call(toggles, function (toggle) {
                    var column = toggle.getAttribute('data-column-toggle');
                    state[column] = state[column] !== false;
                    toggle.checked = state[column];
                });

                function saveAndApply() {
                    if (table) {
                        Array.prototype.forEach.call(table.querySelectorAll('[data-col]'), function (cell) {
                            var column = cell.getAttribute('data-col');
                            if (Object.prototype.hasOwnProperty.call(state, column)) {
                                cell.style.display = state[column] ? '' : 'none';
                            }
                        });
                    }

                    try {
                        localStorage.setItem(storageKey, JSON.stringify(state));
                    } catch (error) {
                        // Penyimpanan mungkin nonaktif; tampilan tetap berfungsi.
                    }
                }

                saveAndApply();

                Array.prototype.forEach.call(toggles, function (toggle) {
                    toggle.addEventListener('change', function () {
                        state[toggle.getAttribute('data-column-toggle')] = toggle.checked;
                        saveAndApply();
                    });
                });

                var resetColumns = toolbar.querySelector('.fazz-columns-reset');
                if (resetColumns) {
                    resetColumns.addEventListener('click', function () {
                        Array.prototype.forEach.call(toggles, function (toggle) {
                            state[toggle.getAttribute('data-column-toggle')] = true;
                            toggle.checked = true;
                        });
                        saveAndApply();
                    });
                }

                var localSearch = toolbar.querySelector('[data-fazz-local-search]');
                if (!localSearch || !table) {
                    return;
                }

                var input = localSearch.querySelector('input[type="text"]');
                var clear = toolbar.querySelector('.fazz-search-clear');
                var rows = table.querySelectorAll('tbody tr[data-fazz-row]');
                var emptyRow = table.querySelector('tr[data-fazz-empty]');

                function applyLocalSearch() {
                    var term = (input ? input.value : '').trim().toLowerCase();
                    var visible = 0;

                    Array.prototype.forEach.call(rows, function (row) {
                        var matches = term === '' || row.textContent.toLowerCase().indexOf(term) !== -1;
                        row.style.display = matches ? '' : 'none';
                        if (matches) {
                            visible++;
                        }
                    });

                    if (emptyRow) {
                        emptyRow.style.display = term !== '' && visible === 0 ? '' : 'none';
                    }
                }

                if (input) {
                    input.addEventListener('input', applyLocalSearch);
                }

                if (clear) {
                    clear.addEventListener('click', function () {
                        if (input) {
                            input.value = '';
                        }
                        applyLocalSearch();
                    });
                }
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initToolbars);
        } else {
            initToolbars();
        }
    })();
</script>
