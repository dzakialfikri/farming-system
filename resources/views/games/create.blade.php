@extends('layouts.app')

@section('title', 'Tambah Game')

@section('content')
    <h1 class="greeting">Tambah Game</h1>
    <p class="muted">Daftarkan game baru yang akan digarap.</p>

    @include('games._form', ['game' => null])
@endsection