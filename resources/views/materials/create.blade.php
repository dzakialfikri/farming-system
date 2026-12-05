@extends('layouts.app')

@section('title', 'Tambah Material')

@section('content')
    <h1 class="greeting">Tambah Material</h1>
    <p class="muted">Daftarkan jenis hasil farming untuk sebuah game.</p>

    @include('materials._form', ['material' => null])
@endsection