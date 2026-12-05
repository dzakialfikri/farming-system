@extends('layouts.app')

@section('title', 'Tambah Karyawan')

@section('content')
    <h1 class="greeting">Tambah Karyawan</h1>
    <p class="muted">Buat akun baru untuk Supervisor atau Farmer.</p>

    @include('employees._form', ['user' => null])
@endsection