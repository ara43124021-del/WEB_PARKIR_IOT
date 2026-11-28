@extends('layouts.public')
@section('title', 'Terjadi kesalahan')
@section('content')
    <div class="empty-state">
        <span class="empty-icon">!</span>
        <h2>Terjadi kesalahan pada server</h2>
        <p>Silakan periksa koneksi database dan konfigurasi .env, lalu coba lagi.</p>
        <a href="/" class="btn btn-primary">Kembali ke Beranda</a>
    </div>
@endsection
