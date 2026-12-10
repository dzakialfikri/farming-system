@forelse ($pengumuman as $a)
    <article class="ann">
        <div class="announce-meta">
            @if ($a->is_pinned)
                <span class="badge badge-run">Disematkan</span>
            @endif
            <span>{{ \Carbon\Carbon::parse($a->published_at)->locale('id')->diffForHumans() }}</span>
        </div>
        <h4 class="ann-title">{{ $a->title }}</h4>
        <p class="small">{{ \Illuminate\Support\Str::limit($a->body, 120) }}</p>
    </article>
@empty
    <p class="empty">Belum ada pengumuman.</p>
@endforelse

<a href="{{ $linkSemua }}" class="btn-outline btn-inline" style="margin-top: 0.9rem;">Lihat semua</a>