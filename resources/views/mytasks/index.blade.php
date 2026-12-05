@extends('layouts.app')

@section('title', 'Tugas Saya')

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
        $format = fn ($waktu) => $waktu ? \Carbon\Carbon::parse($waktu)->format('d/m/Y H:i') : null;
    @endphp

    <div class="page-head">
        <div>
            <h1 class="greeting">Tugas Saya</h1>
            <p class="muted">Tugas farming yang dibagikan kepada Anda.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('mytasks.index') }}" class="search-form">
        <select name="status">
            <option value="">Semua status</option>
            @foreach ($labelStatus as $nilai => $label)
                <option value="{{ $nilai }}" @selected(request('status') === $nilai)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-outline btn-inline">Saring</button>
    </form>

    @if ($assignments->isEmpty())
        <div class="card">
            <p class="empty">Belum ada tugas untuk Anda. Tugas akan muncul di sini setelah dibagikan oleh Supervisor.</p>
        </div>
    @else
        <div class="task-grid">
            @foreach ($assignments as $a)
                @php
                    $t = $tasks[$a->task_id] ?? null;
                    $m = $t ? ($materials[$t->material_id] ?? null) : null;
                @endphp
                <article class="task-card">
                    <div class="task-head">
                        <h3 class="task-title">{{ $t?->title ?? 'Tugas tidak ditemukan' }}</h3>
                        <span class="badge {{ $kelasStatus[$a->status] ?? '' }}">{{ $labelStatus[$a->status] ?? $a->status }}</span>
                    </div>

                    <ul class="task-meta">
                        <li>Game: <strong>{{ $t ? ($games[$t->game_id] ?? '-') : '-' }}</strong></li>
                        <li>Target: <strong>{{ $t ? number_format($t->target_amount, 0, ',', '.') : '-' }} {{ $m?->unit }}</strong>
                            @if ($m) ({{ $m->name }}) @endif
                        </li>
                        <li>Karakter: <strong>{{ $characters[$a->character_id] ?? '-' }}</strong></li>
                        @if ($t && $t->due_date)
                            <li>Tenggat: <strong>{{ \Carbon\Carbon::parse($t->due_date)->format('d/m/Y') }}</strong></li>
                        @endif
                        @if ($format($a->started_at))
                            <li>Mulai: <strong>{{ $format($a->started_at) }}</strong></li>
                        @endif
                        @if ($format($a->finished_at))
                            <li>Selesai: <strong>{{ $format($a->finished_at) }}</strong></li>
                        @endif
                    </ul>

                    @if ($t && $t->description)
                        <p class="task-desc">{{ $t->description }}</p>
                    @endif

                    <div class="task-actions">
                        @if ($a->status === 'belum_dikerjakan')
                            <form method="POST" action="{{ route('mytasks.status', $a) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="sedang_dikerjakan">
                                <button type="submit" class="btn-gold">Mulai Kerjakan</button>
                            </form>
                        @elseif ($a->status === 'sedang_dikerjakan')
                            <form method="POST" action="{{ route('mytasks.status', $a) }}"
                                  onsubmit="return confirm('Tandai tugas ini selesai?')">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="selesai">
                                <button type="submit" class="btn-gold">Tandai Selesai</button>
                            </form>
                        @else
                            <p class="small">Tugas ini sudah selesai.</p>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection