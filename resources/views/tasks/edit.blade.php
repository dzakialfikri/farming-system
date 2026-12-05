@extends('layouts.app')

@section('title', 'Edit Tugas')

@section('content')
    <h1 class="greeting">Edit Tugas</h1>
    <p class="muted">Ubah tugas {{ $task->title }}.</p>

    @include('tasks._form', ['task' => $task])
@endsection