@php
    $column = ltrim($column, '-');
    $currentSort = (string) request()->input('sort', '-root_admin');
    $nextSort = $currentSort === $column ? '-' . $column : $column;
    $icon = $currentSort === $column
        ? 'fa-sort-up'
        : ($currentSort === '-' . $column ? 'fa-sort-down' : 'fa-sort');
@endphp
<a href="{{ route('admin.users', array_merge(request()->except(['sort', 'page']), ['sort' => $nextSort])) }}"
   class="text-decoration-none"
   style="color: {{ $currentSort === $column || $currentSort === '-' . $column ? '#06b6d4' : 'inherit' }};">
    {{ $label }} <i class="fa {{ $icon }}" style="font-size: 11px;"></i>
</a>
