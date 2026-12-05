@extends('layouts.app')

@section('title', 'Tambah Karakter')

@section('content')
    <h1 class="greeting">Tambah Karakter</h1>
    <p class="muted">Daftarkan karakter baru untuk sebuah game.</p>

    @include('characters._form', ['character' => null])
@endsection