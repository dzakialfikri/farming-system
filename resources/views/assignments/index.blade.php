@extends('layouts.app')

@section('title', 'Bagi Tugas')

@section('content')
    @php
        $labelStatus = [
            'belum_dikerjakan' => 'Belum dikerjakan',
            'sedang_dikerjakan' => 'Sedang dikerjakan',
            'selesai' => 'Selesai',
        ];
        $kelasStatus = [
            'belum_dikerjakan' => 'badge-wait',
            'sedang_dikerjakan' => 'badge-run',
            'selesai' => 'badge-on',
        ];
    @endphp

    <div class="page-head">
        <div>
            <h1 class="greeting">Bagi Tugas</h1>
            <p class="muted">Penugasan untuk farmer di tim Anda.</p>
        </div>
        <a href="{{ route('assignments.create') }}" class="btn-gold btn-inline">+ Bagi Tugas</a>
    </div>

    @if ($errors->has('batal'))
        <div class="alert alert-danger">{{ $errors->first('batal') }}</div>
    @endif

    <form method="GET" action="{{ route('assignments.index') }}" class="search-form wide">
        <select name="farmer_id">
            <option value="">Semua farmer</option>
            @foreach ($farmers as $id => $nama)
                <option value="{{ $id }}" @selected((string) request('farmer_id') === (string) $id)>{{ $nama }}</option>
            @endforeach
        </select>
        <select name="status">
            <option value="">Semua status</option>
            @foreach ($labelStatus as $nilai => $label)
                <option value="{{ $nilai }}" @selected(request('status') === $nilai)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-outline btn-inline">Saring</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Tugas</th>
                    <th>Farmer</th>
                    <th>Karakter</th>
                    <th>Target</th>
                    <th>Status</th>
                    <th>Dibagikan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($assignments as $a)
                    @php
                        $t = $tasks[$a->task_id] ?? null;
                        $m = $t ? ($materials[$t->material_id] ?? null) : null;
                    @endphp
                    <tr>
                        <td>{{ $t?->title ?? '-' }}</td>
                        <td>{{ $farmers[$a->farmer_id] ?? '-' }}</td>
                        <td>{{ $characters[$a->character_id] ?? '-' }}</td>
                        <td>{{ $t ? number_format($t->target_amount, 0, ',', '.') : '-' }} {{ $m?->unit }}</td>
                        <td><span class="badge {{ $kelasStatus[$a->status] ?? '' }}">{{ $labelStatus[$a->status] ?? $a->status }}</span></td>
                        <td>{{ $a->created_at->format('d/m/Y H:i') }}</td>
                        <td>
                            @if ($a->status === 'belum_dikerjakan')
                                <form method="POST" action="{{ route('assignments.destroy', $a) }}"
                                      onsubmit="return confirm('Batalkan penugasan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-outline btn-inline danger">Batalkan</button>
                                </form>
                            @else
                                <span class="small">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">Belum ada penugasan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection