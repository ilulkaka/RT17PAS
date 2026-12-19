@extends('layout.app')

@section('content_header_title', 'Under Maintenance')

@section('content_body')
    <div class="row justify-content-center py-4">
        <div class="col-lg-7 col-md-9">
            <div class="card text-center py-5 px-4">
                <div class="mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center"
                        style="width: 96px; height: 96px; border-radius: 50%; background: #f0fdfa; color: #0f766e; font-size: 2.5rem; box-shadow: 0 8px 24px rgba(15, 118, 110, 0.14);">
                        <i class="fas fa-tools"></i>
                    </div>
                </div>
                <span class="rt-badge rt-badge-warning mx-auto mb-3">
                    <i class="fas fa-clock"></i> Sedang Dikembangkan
                </span>
                <h2 class="font-weight-bold mb-2" style="color: #0f172a; letter-spacing: -0.02em;">
                    Halaman Dalam Perawatan
                </h2>
                <p class="text-muted mx-auto mb-4" style="max-width: 440px; line-height: 1.6;">
                    Mohon maaf atas ketidaknyamanannya. Fitur ini sedang disiapkan atau diperbarui oleh pengurus RT 17 PAS dan akan segera tersedia.
                </p>
                <div>
                    <a href="{{ url('/') }}" class="btn btn-update px-4">
                        <i class="fas fa-arrow-left mr-1"></i> Kembali ke Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>
@stop
