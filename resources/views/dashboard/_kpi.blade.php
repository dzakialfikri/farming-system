@php
    $desimal = $desimal ?? 0;
    $awalan = $awalan ?? '';
    $ket = $ket ?? null;
@endphp

<div class="card kpi">
    <div class="card-top">
        <p class="card-label">{{ $label }}</p>
        <span class="kpi-icon"><x-icon :name="$ikon" :size="18" /></span>
    </div>

    @if ($nilai === null)
        <p class="card-value">-</p>
    @else
        <p class="card-value" data-count="{{ $nilai }}" data-decimals="{{ $desimal }}" data-prefix="{{ $awalan }}">{{ $awalan }}{{ number_format($nilai, $desimal, ',', '.') }}</p>
    @endif

    @if ($ket)
        <p class="small">{{ $ket }}</p>
    @endif
</div>