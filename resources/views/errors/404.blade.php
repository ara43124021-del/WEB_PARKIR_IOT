@extends('layouts.public')
@section('title', 'Halaman tidak ditemukan')
@section('content')
    <div class="empty-state">
        <span class="empty-icon">404</span>
        <h2>Halaman tidak ditemukan</h2>
        <p>Alamat yang Anda buka tidak tersedia di SmartPark.</p>
        <a href="/" class="btn btn-primary">Kembali ke Beranda</a>
    </div>
@endsection
