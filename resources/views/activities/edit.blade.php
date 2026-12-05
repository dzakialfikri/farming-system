@extends('layouts.app')

@section('title', 'Edit Aktivitas')

@section('content')
    <h1 class="greeting">Edit Aktivitas</h1>
    <p class="muted">Lengkapi waktu selesai atau perbaiki catatan aktivitas.</p>

    @include('activities._form')
@endsection