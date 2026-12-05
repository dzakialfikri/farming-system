@extends('layouts.app')

@section('title', 'Catat Penjualan')

@section('content')
    <h1 class="greeting">Catat Penjualan Gold</h1>
    <p class="muted">Jual gold dari saldo ke buyer. Nilai rupiah dihitung otomatis dari rate.</p>

    @include('sales._form')
@endsection