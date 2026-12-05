@extends('layouts.app')

@section('title', 'Pengumuman')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="greeting">Pengumuman</h1>
            <p class="muted">Informasi terbaru untuk seluruh tim.</p>
        </div>
    </div>

    @forelse ($items as $a)
        <article class="panel">
            <h2 class="announce-title">{{ $a->title }}</h2>
            <div class="announce-meta">
                @if ($a->is_pinned)
                    <span class="badge badge-run">Disematkan</span>
                @endif
                <span class="badge">{{ $kategori[$a->category] ?? $a->category }}</span>
                <span>{{ \Carbon\Carbon::parse($a->published_at)->format('d/m/Y H:i') }}</span>
                <span>&middot; {{ $penulis[$a->created_by] ?? '-' }}</span>
            </div>
            <p class="announce-body">{!! nl2br(e($a->body)) !!}</p>
        </article>
    @empty
        <div class="card">
            <p class="empty">Belum ada pengumuman.</p>
        </div>
    @endforelse
@endsection