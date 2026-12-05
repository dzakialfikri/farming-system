@extends('layouts.app')

@section('title', 'Tim Farmer')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="greeting">Tim Farmer</h1>
            <p class="muted">Atur anggota tim yang Anda awasi.</p>
        </div>
    </div>

    <h2 class="section-title" style="margin-top: 0;">Anggota tim ({{ $anggota->count() }})</h2>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Status akun</th>
                    <th>Tugas belum selesai</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($anggota as $a)
                    <tr>
                        <td>{{ $a->name }}<br><span class="small">{{ $a->email }}</span></td>
                        <td>{{ $a->username }}</td>
                        <td>
                            @if ($a->is_active)
                                <span class="badge badge-on">Aktif</span>
                            @else
                                <span class="badge badge-off">Nonaktif</span>
                            @endif
                        </td>
                        <td>{{ $beban[$a->id] ?? 0 }}</td>
                        <td>
                            <form method="POST" action="{{ route('team.remove', $a) }}"
                                  onsubmit="return confirm('Keluarkan {{ $a->name }} dari tim?')">
                                @csrf
                                <button type="submit" class="btn-outline btn-inline danger">Keluarkan</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Belum ada anggota tim.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2 class="section-title">Farmer yang tersedia ({{ $tersedia->count() }})</h2>
    <p class="muted" style="margin-bottom: 0.75rem;">Farmer aktif yang belum memiliki supervisor.</p>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tersedia as $t)
                    <tr>
                        <td>{{ $t->name }}<br><span class="small">{{ $t->email }}</span></td>
                        <td>{{ $t->username }}</td>
                        <td>
                            <form method="POST" action="{{ route('team.add', $t) }}">
                                @csrf
                                <button type="submit" class="btn-gold btn-inline">Tambahkan ke tim</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty">Tidak ada farmer yang tersedia.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection