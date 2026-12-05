@extends('layouts.app')

@section('title', 'Catat Aktivitas')

@section('content')
    <h1 class="greeting">Catat Aktivitas</h1>
    <p class="muted">Catat waktu bermain dan aktivitas farming untuk tugas yang sedang Anda kerjakan.</p>

    @include('activities._form')
@endsection