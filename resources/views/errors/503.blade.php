@extends('errors.layout')

@section('code', '503')
@section('title', __('Layanan Sedang dalam Pemeliharaan'))
@section('description', __('Website RS St. Elisabeth Semarang sedang menjalani pemeliharaan singkat untuk peningkatan layanan. Mohon muat ulang halaman dalam beberapa menit.'))

@section('primary_action')
    <button type="button" class="error-btn error-btn-primary" onclick="window.location.reload()">
        {{ __('Muat Ulang Halaman') }}
    </button>
@endsection

@section('secondary_action')
    <a href="{{ url('/') }}" class="error-btn error-btn-secondary">
        {{ __('Kembali ke Beranda') }}
    </a>
@endsection
