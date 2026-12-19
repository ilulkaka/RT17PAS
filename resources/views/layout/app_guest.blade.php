@extends('adminlte::page')

@section('title')
    {{ config('adminlte.title') }}
    @hasSection('subtitle')
        | @yield('subtitle')
    @endif
@stop

@section('content_header')
    @hasSection('content_header_title')
        <div class="d-flex align-items-center justify-content-between flex-wrap">
            <h1>
                @yield('content_header_title')
                @hasSection('content_header_subtitle')
                    <small class="text-muted font-weight-normal ml-2" style="font-size: 0.9rem;">
                        @yield('content_header_subtitle')
                    </small>
                @endif
            </h1>
        </div>
    @endif
@stop

@section('content')
    @yield('content_body')

    <div id="spinner-overlay" class="spinner-overlay d-none">
        <div class="dots-loader">
            <span></span>
            <span></span>
            <span></span>
        </div>
        <div class="mt-3 text-light font-weight-bold" style="font-size: 0.9rem;">Memproses...</div>
    </div>
@stop

@section('footer')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <span><strong>&copy; 2025–{{ date('Y') }} <a href="{{ url('guest') }}">Perum Pasuruan Anggun Sejahtera RT 17</a>.</strong></span>
        <span class="text-muted">Portal Warga &bull; Version {{ config('app.version', '2.0.0') }}</span>
    </div>
    <meta name="csrf-token" content="{{ csrf_token() }}">
@stop

@section('css')
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('/assets/img/RT17_Logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
@stop

@section('js')
    <script src="{{ asset('js/app.js') }}"></script>
@stop
