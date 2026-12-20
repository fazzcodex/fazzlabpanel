@extends('layouts.admin')
@include('partials/admin.settings.nav', ['activeTab' => 'templates'])

@section('title')
    Template Email
@endsection

@section('scripts')
    @parent
    <style>
        .email-card {
            background: #1c1d21;
            border: 1px solid #33343b;
            border-top: 3px solid #ea580c;
            color: #e5e7eb;
        }

        .email-card .box-header {
            color: #e5e7eb;
            border-bottom: 1px solid #33343b;
        }

        .email-card .box-title {
            color: #fb923c;
        }

        .email-card .form-control {
            background: #2a2b31;
            border-color: #4b5563;
            color: #e5e7eb;
        }

        .email-card code {
            background: #2a2b31;
            color: #67e8f9;
        }

        .email-card .btn-primary {
            background: #ea580c;
            border-color: #ea580c;
            color: #ffffff;
        }

        .email-nav-link {
            background: #2a2b31;
            border-color: #41434c;
            color: #e5e7eb;
            margin-bottom: 6px;
            text-align: left;
            white-space: normal;
        }

        .email-nav-link small {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .email-nav-link.active {
            background: rgba(234, 88, 12, 0.18);
            border-color: #ea580c;
            color: #fb923c;
        }

        .email-muted {
            color: #9ca3af !important;
        }

        .email-preview {
            background: #202126;
        }

        .email-preview-subject {
            border-left: 3px solid #ea580c;
            color: #fb923c;
            font-weight: bold;
            margin-bottom: 12px;
            padding-left: 10px;
        }

        .email-preview-body {
            border: 1px solid #33343b;
            border-top: 3px solid #22d3ee;
            color: #e5e7eb;
            line-height: 1.6;
            min-height: 180px;
            padding: 12px;
            white-space: pre-wrap;
        }
    </style>
@endsection

@section('content-header')
    <h1>Template Email<small>Edit dan lihat pratinjau template email bawaan.</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.settings') }}">Settings</a></li>
        <li class="active">Template Email</li>
    </ol>
@endsection

@section('content')
    @yield('settings::nav')
    @php
        $previewSubject = $selected ? strtr($selected->subject, $placeholders) : '';
        $previewBody = $selected ? strtr($selected->body, $placeholders) : '';
    @endphp
    <div class="row">
        <div class="col-xs-12">
            <div class="alert alert-info">
                Template pada halaman ini hanya disimpan dan dapat dilihat pratinjauanya. Pengiriman email masih
                menggunakan view email bawaan yang sudah ada, sehingga perubahan di sini belum memengaruhi email yang dikirim.
            </div>
        </div>
    </div>
    @if ($selected)
        <div class="row">
            <div class="col-md-3">
                <div class="box email-card">
                    <div class="box-header with-border">
                        <h3 class="box-title">Daftar Template</h3>
                    </div>
                    <div class="box-body">
                        @foreach($templates as $template)
                            <a href="{{ route('admin.settings.templates', ['key' => $template->key]) }}"
                               class="btn btn-default btn-block email-nav-link @if($template->key === $selected->key) active @endif">
                                <strong>{{ $template->key }}</strong>
                                <small class="email-muted">{{ $template->subject }}</small>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-md-5">
                <div class="box email-card">
                    <div class="box-header with-border">
                        <h3 class="box-title">Editor: {{ $selected->key }}</h3>
                    </div>
                    <form action="{{ route('admin.settings.templates.update', ['key' => $selected->key]) }}" method="POST">
                        {{ csrf_field() }}
                        @method('PUT')
                        <div class="box-body">
                            <div class="form-group">
                                <label for="templateSubject">Subjek</label>
                                <textarea class="form-control" id="templateSubject" name="subject" rows="2"
                                          maxlength="191" required>{{ old('subject', $selected->subject) }}</textarea>
                                <p class="email-muted small">
                                    Placeholder yang tersedia: <code>@{{ user }}</code>, <code>@{{ server }}</code>, <code>@{{ app }}</code>.
                                </p>
                            </div>
                            <div class="form-group">
                                <label for="templateBody">Isi Email</label>
                                <textarea class="form-control" id="templateBody" name="body" rows="12" required>{{ old('body', $selected->body) }}</textarea>
                                <p class="email-muted small">Gunakan placeholder di atas untuk menyisipkan data saat pratinjau.</p>
                            </div>
                        </div>
                        <div class="box-footer">
                            <button type="submit" class="btn btn-sm btn-primary pull-right">Simpan Template</button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="col-md-4">
                <div class="box email-card">
                    <div class="box-header with-border">
                        <h3 class="box-title">Pratinjau</h3>
                    </div>
                    <div class="box-body email-preview">
                        <p class="email-muted small">Placeholder diganti dengan contoh nilai.</p>
                        <div class="email-preview-subject" id="previewSubject">{{ $previewSubject }}</div>
                        <div class="email-preview-body" id="previewBody">{{ $previewBody }}</div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="row">
            <div class="col-xs-12">
                <div class="alert alert-warning">Belum ada template email yang tersedia.</div>
            </div>
        </div>
    @endif
@endsection

@section('footer-scripts')
    @parent
    <div id="template-preview-examples" data-examples="{{ json_encode($placeholders) }}" hidden></div>
    @verbatim
        <script>
            $(function () {
                var examples = $('#template-preview-examples').data('examples');

                function render(value) {
                    return String(value)
                        .replace(/\{\{\s*user\s*\}\}/g, examples['{{ user }}'])
                        .replace(/\{\{\s*server\s*\}\}/g, examples['{{ server }}'])
                        .replace(/\{\{\s*app\s*\}\}/g, examples['{{ app }}']);
                }

                $('#templateSubject').on('input', function () {
                    $('#previewSubject').text(render($(this).val()));
                });

                $('#templateBody').on('input', function () {
                    $('#previewBody').text(render($(this).val()));
                });
            });
        </script>
    @endverbatim
@endsection
