@extends('errors.layout')

@section('title', 'Sesi Halaman Berakhir')
@section('code', '419')
@section('heading', 'Sesi Halaman Sudah Berakhir')
@section('message', 'Halaman ini terlalu lama tidak digunakan sehingga sesi keamanannya berakhir. Silakan muat ulang halaman lalu coba kirim lagi.')

@section('actions')
    <button type="button" class="btn btn-primary" onclick="window.location.reload()">Muat Ulang Halaman</button>
    <a href="{{ url('/') }}" class="btn btn-secondary">Ke Beranda</a>
@endsection
