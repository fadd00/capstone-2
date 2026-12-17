@extends('errors.layout')

@section('title', 'Belum Masuk')
@section('code', '401')
@section('heading', 'Anda Belum Masuk')
@section('message', 'Sesi Anda telah berakhir atau Anda belum masuk ke akun. Silakan masuk terlebih dahulu untuk melanjutkan.')

@section('actions')
    <a href="{{ url('/login') }}" class="btn btn-primary">Masuk ke Akun</a>
    <a href="{{ url('/') }}" class="btn btn-secondary">Ke Beranda</a>
@endsection
