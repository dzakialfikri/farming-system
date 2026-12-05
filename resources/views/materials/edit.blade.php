@extends('layouts.app')

@section('title', 'Edit Material')

@section('content')
    <h1 class="greeting">Edit Material</h1>
    <p class="muted">Ubah data material {{ $material->name }}.</p>

    @include('materials._form', ['material' => $material])
@endsection