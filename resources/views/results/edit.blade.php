@extends('layouts.app')

@section('title', 'Edit Hasil')

@section('content')
    <h1 class="greeting">{{ $result->status === 'ditolak' ? 'Kirim Ulang Hasil' : 'Edit Hasil' }}</h1>
    <p class="muted">Perbaiki data, lalu simpan. Hasil akan kembali menunggu verifikasi Supervisor.</p>

    @if ($result->status === 'ditolak' && $result->reject_reason)
        <div class="alert alert-danger">Alasan penolakan: {{ $result->reject_reason }}</div>
    @endif

    @include('results._form')
@endsection