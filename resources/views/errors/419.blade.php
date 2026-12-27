@extends('errors.layout')

@section('code', '419')
@section('title', __('Sesi Halaman Kedaluwarsa'))
@section('description', __('Demi keamanan data Anda, sesi formulir telah kedaluwarsa karena terlalu lama tidak aktif. Silakan buka kembali halamannya lalu isi dan kirim ulang.'))

@php
    // Memuat ulang halaman ini hanya mengirim ulang formulir dengan token lama, jadi pengunjung
    // diarahkan membuka kembali halaman formulirnya.
    $previousUrl = url()->previous();
    $formUrl = parse_url($previousUrl, PHP_URL_HOST) === request()->getHost() ? $previousUrl : url('/');
@endphp

@section('primary_action')
    <a href="{{ $formUrl }}" class="error-btn error-btn-primary">
        {{ __('Buka Kembali Halaman') }}
    </a>
@endsection

@section('secondary_action')
    <a href="{{ url('/') }}" class="error-btn error-btn-secondary">
        {{ __('Kembali ke Beranda') }}
    </a>
@endsection
