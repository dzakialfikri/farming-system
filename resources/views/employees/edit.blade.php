@extends('layouts.app')

@section('title', 'Edit Karyawan')

@section('content')
    <h1 class="greeting">Edit Karyawan</h1>
    <p class="muted">Ubah data akun {{ $user->name }}.</p>

    @include('employees._form', ['user' => $user])
@endsection