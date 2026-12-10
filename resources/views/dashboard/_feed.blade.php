@if (empty($feed))
    <p class="empty">Belum ada aktivitas.</p>
@else
    <ul class="feed">
        @foreach ($feed as $e)
            <li>
                <span class="feed-icon"><x-icon :name="$e['ikon']" :size="16" /></span>
                <div>
                    <p>{{ $e['teks'] }}</p>
                    <span class="small">{{ $e['waktu'] }}</span>
                </div>
            </li>
        @endforeach
    </ul>
@endif