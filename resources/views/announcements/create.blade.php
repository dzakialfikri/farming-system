@extends('layouts.app')

@section('title', 'Tulis Pengumuman')

@section('content')
    <h1 class="greeting">Tulis Pengumuman</h1>
    <p class="muted">Pengumuman yang diterbitkan langsung terlihat oleh Farmer.</p>

    @include('announcements._form')
@endsection