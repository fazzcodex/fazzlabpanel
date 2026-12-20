@extends('layouts.admin')

@section('title')
    Administration
@endsection

@section('content-header')
    <h1>Administrative Overview<small>A quick glance at your system.</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li class="active">Index</li>
    </ol>
@endsection

@section('content')
<div class="row">
    <div class="col-xs-12">
        <div class="box
            @if($version->isLatestPanel())
                box-success
            @else
                box-danger
            @endif
        ">
            <div class="box-header with-border">
                <h3 class="box-title">System Information</h3>
            </div>
            <div class="box-body">
                @if ($version->isLatestPanel())
                    Anda menjalankan FazzLab Panel versi <code>{{ config('app.version') }}</code>. Panel sudah versi terbaru.
                @else
                    Panel <strong>belum versi terbaru.</strong> Versi terbaru adalah <a href="https://github.com/Pterodactyl/Panel/releases/v{{ $version->getPanel() }}" target="_blank"><code>{{ $version->getPanel() }}</code></a> dan Anda menjalankan versi <code>{{ config('app.version') }}</code>. Ikuti panduan pembaruan panel sebelum melakukan upgrade.
                @endif
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-xs-6 col-sm-4 text-center">
        <a href="{{ url('/status') }}"><button class="btn btn-success" style="width:100%;"><i class="fa fa-fw fa-heartbeat"></i> Status Layanan</button></a>
    </div>
    <div class="col-xs-6 col-sm-4 text-center">
        <a href="{{ route('admin.store.plans') }}"><button class="btn btn-primary" style="width:100%;"><i class="fa fa-fw fa-shopping-cart"></i> Kelola Toko</button></a>
    </div>
    <div class="clearfix visible-xs-block">&nbsp;</div>
    <div class="col-xs-6 col-sm-4 text-center">
        <a href="https://fazzlab.cloud"><button class="btn btn-primary" style="width:100%;"><i class="fa fa-fw fa-link"></i> Situs FazzLab</button></a>
    </div>
</div>
@endsection
