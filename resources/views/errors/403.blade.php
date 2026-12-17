@extends('errors.layout')

@php
    $rawMessage = isset($exception) ? trim((string) $exception->getMessage()) : '';
    $translated = $rawMessage !== '' ? __($rawMessage) : '';
    $defaultMessage = 'Maaf, Anda tidak memiliki izin untuk membuka halaman atau data ini.';
    $displayMessage = ($translated !== '' && $translated !== 'Forbidden' && $translated !== 'Akses Ditolak')
        ? $translated
        : $defaultMessage;
@endphp

@section('title', 'Akses Ditolak')
@section('code', '403')
@section('heading', 'Akses Tidak Diizinkan')
@section('message', $displayMessage)
