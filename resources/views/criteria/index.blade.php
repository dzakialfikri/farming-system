@extends('layouts.app')

@section('title', 'Kriteria Penilaian')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="greeting">Kriteria Penilaian</h1>
            <p class="muted">Atur bobot tiap metrik yang dipakai untuk menghitung skor produktivitas farmer.</p>
        </div>
        <a href="{{ route('criteria.create') }}" class="btn-gold btn-inline">+ Tambah Kriteria</a>
    </div>

    @if ($totalBobot === 100)
        <p class="ok-note" style="margin-top: 0;">Total bobot kriteria aktif: <strong>100%</strong>.</p>
    @else
        <p class="warn-note" style="margin-top: 0;">
            Total bobot kriteria aktif: <strong>{{ $totalBobot }}%</strong>. Disarankan 100%.
            Sistem tetap menghitung dengan benar karena bobot dinormalkan (dibagi total bobot).
        </p>
    @endif

    <div class="table-wrap" style="margin-top: 1rem;">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama kriteria</th>
                    <th>Metrik</th>
                    <th>Bobot</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kriteria as $k)
                    <tr>
                        <td>
                            {{ $k->name }}
                            @if ($k->description)
                                <br><span class="small">{{ $k->description }}</span>
                            @endif
                        </td>
                        <td>{{ $metrik[$k->metric]['nama'] ?? '-' }}</td>
                        <td><strong>{{ $k->weight }}%</strong></td>
                        <td>
                            @if ($k->is_active)
                                <span class="badge badge-on">Aktif</span>
                            @else
                                <span class="badge badge-off">Nonaktif</span>
                            @endif
                        </td>
                        <td>
                            <div class="row-actions">
                                <a href="{{ route('criteria.edit', $k) }}" class="btn-outline btn-inline">Edit</a>
                                <form method="POST" action="{{ route('criteria.toggle', $k) }}"
                                      onsubmit="return confirm('Ubah status kriteria {{ $k->name }}?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-outline btn-inline {{ $k->is_active ? 'danger' : '' }}">
                                        {{ $k->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Belum ada kriteria. Tambahkan minimal satu agar skor dapat dihitung.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection