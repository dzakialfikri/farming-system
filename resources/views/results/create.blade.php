@extends('layouts.app')

@section('title', 'Lapor Hasil')

@section('content')
    <h1 class="greeting">Lapor Hasil</h1>
    <p class="muted">Laporkan hasil farming dan lampirkan screenshot sebagai bukti.</p>

    @include('results._form')
@endsection
