@extends('errors.layout')

@section('title', 'Layanan Sedang Pemeliharaan')
@section('code', '503')
@section('heading', 'Sistem Sedang Dalam Pemeliharaan')
@section('message', 'Layanan sedang tidak tersedia untuk sementara waktu karena pemeliharaan sistem. Silakan coba kembali beberapa saat lagi.')

@section('actions')
    <button type="button" class="btn btn-primary" onclick="window.location.reload()">Muat Ulang</button>
@endsection
