<div class="quick-grid">
    @foreach ($aksi as $a)
        <a href="{{ $a['url'] }}" class="quick-tile">
            <span class="quick-icon"><x-icon :name="$a['ikon']" :size="22" /></span>
            <span class="quick-label">{{ $a['label'] }}</span>
            @if (! empty($a['badge']))
                <span class="quick-badge">{{ $a['badge'] }}</span>
            @endif
        </a>
    @endforeach
</div>