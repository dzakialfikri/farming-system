@extends('layouts.app')

@section('title', 'Edit Setoran')

@section('content')
    <h1 class="greeting">Edit Setoran Gold</h1>
    <p class="muted">Koreksi data setoran. Catatan setoran tidak dapat dihapus.</p>

    @include('deposits._form')
@endsection