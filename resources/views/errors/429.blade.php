@extends('errors.layout')

@section('title', 'Terlalu Banyak Permintaan')
@section('code', '429')
@section('heading', 'Terlalu Banyak Permintaan')
@section('message', 'Anda melakukan terlalu banyak permintaan dalam waktu singkat. Mohon tunggu sebentar lalu coba lagi.')

@section('actions')
    <button type="button" class="btn btn-primary" onclick="window.location.reload()">Coba Lagi</button>
    <a href="{{ url('/') }}" class="btn btn-secondary">Ke Beranda</a>
@endsection
