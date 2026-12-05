@extends('layouts.app')

@section('title', 'Tambah Tugas')

@section('content')
    <h1 class="greeting">Tambah Tugas</h1>
    <p class="muted">Buat tugas farming beserta target jumlahnya.</p>

    @include('tasks._form', ['task' => null])
@endsection