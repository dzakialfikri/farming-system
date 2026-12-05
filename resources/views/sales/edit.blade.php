@extends('layouts.app')

@section('title', 'Edit Penjualan')

@section('content')
    <h1 class="greeting">Edit Penjualan Gold</h1>
    <p class="muted">Koreksi data penjualan. Catatan penjualan tidak dapat dihapus.</p>

    @include('sales._form')
@endsection