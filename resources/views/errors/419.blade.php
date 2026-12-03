@extends('errors.layout')

@section('code', '419')
@section('title', __('Sesi Halaman Kedaluwarsa'))
@section('description', __('Demi keamanan data Anda, sesi formulir telah kedaluwarsa karena terlalu lama tidak aktif. Silakan muat ulang halaman lalu kirim kembali.'))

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
