@extends('layouts.app')

@section('title', 'Catat Setoran')

@section('content')
    <h1 class="greeting">Catat Setoran Gold</h1>
    <p class="muted">Catat gold yang disetor farmer ke guild bank, lengkap dengan bukti Money Log.</p>

    @include('deposits._form')
@endsection