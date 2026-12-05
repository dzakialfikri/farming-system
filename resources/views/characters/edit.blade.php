@extends('layouts.app')

@section('title', 'Edit Karakter')

@section('content')
    <h1 class="greeting">Edit Karakter</h1>
    <p class="muted">Ubah data karakter {{ $character->name }}.</p>

    @include('characters._form', ['character' => $character])
@endsection