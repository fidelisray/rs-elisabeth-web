@extends('errors.layout')

@section('code', '429')
@section('title', __('Terlalu Banyak Permintaan'))
@section('description', __('Sistem menerima terlalu banyak permintaan dalam waktu singkat. Mohon tunggu sekitar satu menit sebelum mencoba kembali.'))

@section('primary_action')
    <a href="{{ url('/') }}" class="error-btn error-btn-primary">
        {{ __('Kembali ke Beranda') }}
    </a>
@endsection
