@extends('errors.layout')

@php
    $rawMessage = isset($exception) ? trim((string) $exception->getMessage()) : '';
    $isTechnical = $rawMessage === ''
        || $rawMessage === 'Not Found'
        || str_contains($rawMessage, 'No query results')
        || str_contains($rawMessage, 'could not be found');
    $displayMessage = $isTechnical
        ? 'Halaman atau data yang Anda cari tidak ditemukan. Periksa kembali alamat tautan atau pastikan data belum dihapus.'
        : $rawMessage;
@endphp

@section('title', 'Halaman Tidak Ditemukan')
@section('code', '404')
@section('heading', 'Halaman Tidak Ditemukan')
@section('message', $displayMessage)
