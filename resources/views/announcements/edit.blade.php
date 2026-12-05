@extends('layouts.app')

@section('title', 'Edit Pengumuman')

@section('content')
    <h1 class="greeting">Edit Pengumuman</h1>
    <p class="muted">Ubah isi atau status pengumuman.</p>

    @include('announcements._form')
@endsection