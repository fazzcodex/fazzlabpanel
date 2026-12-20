<!DOCTYPE html>
<html>
    <head>
        <title>{{ config('app.name', 'FazzLab') }}</title>

        @section('meta')
            <meta charset="utf-8">
            <meta http-equiv="X-UA-Compatible" content="IE=edge">
            <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
            <meta name="csrf-token" content="{{ csrf_token() }}">
            <meta name="robots" content="noindex">
            <meta name="description" content="FazzLab — platform hosting modern untuk website dan server kamu.">
            <link rel="preconnect" href="https://fonts.googleapis.com">
            <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
            <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
            <link rel="icon" type="image/svg+xml" href="/favicons/favicon.svg">
            <link rel="apple-touch-icon" sizes="180x180" href="/favicons/apple-touch-icon.png">
            <link rel="icon" type="image/png" href="/favicons/favicon-32x32.png" sizes="32x32">
            <link rel="icon" type="image/png" href="/favicons/favicon-16x16.png" sizes="16x16">
            <link rel="manifest" href="/favicons/manifest.json">
            <link rel="mask-icon" href="/favicons/safari-pinned-tab.svg" color="#ea580c">
            <link rel="shortcut icon" href="/favicons/favicon.ico">
            <meta name="msapplication-config" content="/favicons/browserconfig.xml">
            <meta name="theme-color" content="#ea580c">
        @show

        @section('user-data')
            @if(!is_null(Auth::user()))
                <script>
                    window.PterodactylUser = {!! json_encode(Auth::user()->toVueObject()) !!};
                </script>
            @endif
            @if(!empty($siteConfiguration))
                <script>
                    window.SiteConfiguration = {!! json_encode($siteConfiguration) !!};
                </script>
            @endif
        @show

        @yield('assets')

        @include('layouts.scripts')
    </head>
    <body class="{{ $css['body'] ?? 'bg-neutral-50' }}">
        @php
            $maintenance = \Pterodactyl\Http\Controllers\Admin\MaintenanceController::isActive()
                ? \Pterodactyl\Http\Controllers\Admin\MaintenanceController::read()
                : null;
        @endphp
        @if($maintenance)
            <div style="position:relative;z-index:9998;padding:8px 16px;text-align:center;background-color:#ea580c;color:#fff;font-weight:600;box-shadow:0 2px 8px rgba(0,0,0,.25);">
                <i class="fa fa-wrench"></i> Maintenance terjadwal sedang aktif
                @if(!empty($maintenance['reason'])) — {{ $maintenance['reason'] }}@endif
            </div>
        @endif
        @if(session('impersonated_by'))
            <div class="fixed inset-x-0 top-0 z-50 flex items-center justify-center gap-3"
                 style="position:fixed;top:0;left:0;right:0;z-index:9999;display:flex;align-items:center;justify-content:center;gap:12px;padding:8px 16px;background-color:#ea580c;color:#fff;font-weight:600;box-shadow:0 2px 8px rgba(0,0,0,.25);">
                <span><i class="fa fa-user-secret"></i> Mode perwakilan aktif</span>
                <form method="POST" action="{{ route('admin.users.impersonate.stop') }}" style="margin:0;">
                    @csrf
                    <button type="submit" style="padding:4px 12px;border:0;border-radius:3px;background-color:#ea580c;color:#fff;font-weight:600;cursor:pointer;">
                        Kembali ke Admin
                    </button>
                </form>
            </div>
        @endif
        @section('content')
            @yield('above-container')
            @yield('container')
            @yield('below-container')
        @show
        @section('scripts')
            {!! $asset->js('main.js') !!}
        @show
    </body>
</html>
