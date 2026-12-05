@extends('layouts.app')

@section('title', 'Rincian Skor')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="greeting">{{ $judul }}: {{ $farmer->name }}</h1>
            <p class="muted">Supervisor: {{ $supervisorNama ?? '-' }}</p>
        </div>
        <a href="{{ $kembali }}" class="btn-outline btn-inline">&larr; Kembali</a>
    </div>

    <form method="GET" action="{{ $aksi }}" class="search-form xwide">
        <input type="date" name="dari" value="{{ $dari }}">
        <input type="date" name="sampai" value="{{ $sampai }}">
        <button type="submit" class="btn-outline btn-inline">Saring</button>
    </form>

    @include('productivity._rincian')
@endsection