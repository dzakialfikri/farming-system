@extends('layouts.app')

@section('title', 'Pengumuman')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="greeting">Pengumuman</h1>
            <p class="muted">Tulis dan atur pengumuman untuk tim. Farmer hanya melihat yang sudah terbit.</p>
        </div>
        <a href="{{ route('announcements.create') }}" class="btn-gold btn-inline">+ Tulis Pengumuman</a>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Kategori</th>
                    <th>Penulis</th>
                    <th>Status</th>
                    <th>Waktu terbit</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $a)
                    <tr>
                        <td>
                            {{ $a->title }}
                            @if ($a->is_pinned)
                                <span class="badge badge-run">Disematkan</span>
                            @endif
                        </td>
                        <td>{{ $kategori[$a->category] ?? $a->category }}</td>
                        <td>{{ $penulis[$a->created_by] ?? '-' }}</td>
                        <td>
                            @if ($a->published_at)
                                <span class="badge badge-on">Terbit</span>
                            @else
                                <span class="badge badge-wait">Draf</span>
                            @endif
                        </td>
                        <td>{{ $a->published_at ? \Carbon\Carbon::parse($a->published_at)->format('d/m/Y H:i') : '-' }}</td>
                        <td>
                            <div class="row-actions">
                                <a href="{{ route('announcements.edit', $a) }}" class="btn-outline btn-inline">Edit</a>

                                <form method="POST" action="{{ route('announcements.toggle', $a) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-outline btn-inline">
                                        {{ $a->published_at ? 'Sembunyikan' : 'Terbitkan' }}
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('announcements.destroy', $a) }}"
                                      onsubmit="return confirm('Hapus pengumuman ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-outline btn-inline danger">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada pengumuman.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection