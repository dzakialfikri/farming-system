@extends('layouts.app')

@section('title', 'Edit Game')

@section('content')
    <h1 class="greeting">Edit Game</h1>
    <p class="muted">Ubah data {{ $game->name }}.</p>

    @include('games._form', ['game' => $game])
@endsection