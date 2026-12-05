@extends('layouts.app')

@section('title', 'Aturan Bonus')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="greeting">Aturan Bonus</h1>
            <p class="muted">Tentukan tingkat bonus berdasarkan skor minimal. Farmer mendapat tingkat tertinggi yang skornya terpenuhi.</p>
        </div>
        <a href="{{ route('bonusrules.create') }}" class="btn-gold btn-inline">+ Tambah Tingkat</a>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Tingkat</th>
                    <th>Skor minimal</th>
                    <th>Nominal bonus</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($aturan as $a)
                    <tr>
                        <td>
                            {{ $a->name }}
                            @if ($a->description)
                                <br><span class="small">{{ $a->description }}</span>
                            @endif
                        </td>
                        <td><strong>{{ number_format($a->min_score, 2, ',', '.') }}</strong></td>
                        <td>{{ $a->bonus_amount !== null ? 'Rp ' . number_format($a->bonus_amount, 0, ',', '.') : '-' }}</td>
                        <td>
                            @if ($a->is_active)
                                <span class="badge badge-on">Aktif</span>
                            @else
                                <span class="badge badge-off">Nonaktif</span>
                            @endif
                        </td>
                        <td>
                            <div class="row-actions">
                                <a href="{{ route('bonusrules.edit', $a) }}" class="btn-outline btn-inline">Edit</a>
                                <form method="POST" action="{{ route('bonusrules.toggle', $a) }}"
                                      onsubmit="return confirm('Ubah status aturan {{ $a->name }}?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-outline btn-inline {{ $a->is_active ? 'danger' : '' }}">
                                        {{ $a->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Belum ada aturan bonus.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection