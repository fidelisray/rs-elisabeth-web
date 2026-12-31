@extends('errors.layout')

@section('code', '503')
@if (isset($exception) && $exception->getPrevious() instanceof \App\Exceptions\CmsApiException)
    @section('title', __('Konten Belum Dapat Dimuat'))
    @section('description', __('Terjadi gangguan sementara saat memuat konten ini. Silakan muat ulang halaman beberapa saat lagi.'))
@else
    @section('title', __('Layanan Sedang dalam Pemeliharaan'))
    @section('description', __('Website RS St. Elisabeth Semarang sedang menjalani pemeliharaan singkat untuk peningkatan layanan. Mohon muat ulang halaman dalam beberapa menit.'))
@endif

@section('primary_action')
    <button type="button" class="error-btn error-btn-primary" data-reload-page>
        {{ __('Muat Ulang Halaman') }}
    </button>
@endsection

@section('secondary_action')
    <a href="{{ url('/') }}" class="error-btn error-btn-secondary">
        {{ __('Kembali ke Beranda') }}
    </a>
@endsection
