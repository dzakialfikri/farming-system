@if (empty($perhatian))
    <p class="ok-note" style="margin-top: 0;">Semua beres. Tidak ada yang perlu perhatian saat ini.</p>
@else
    <ul class="att-list">
        @foreach ($perhatian as $p)
            <li class="att att-{{ $p['tingkat'] }}">
                <span class="att-icon"><x-icon :name="$p['ikon']" :size="18" /></span>
                <span class="att-text">{{ $p['teks'] }}</span>
                @if (! empty($p['url']))
                    <a href="{{ $p['url'] }}" class="att-go">Buka</a>
                @endif
            </li>
        @endforeach
    </ul>
@endif