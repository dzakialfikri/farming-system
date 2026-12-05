<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\BonusRule;
use App\Models\FarmingResult;
use App\Models\ScoringCriterion;
use App\Models\Task;
use App\Models\TaskAssignment;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use App\Models\Material;
use App\Models\User;

class ProductivityScore
{
    public const METRIK = [
        'pencapaian_target' => [
            'nama' => 'Pencapaian target',
            'deskripsi' => 'Rata-rata persentase target tugas yang tercapai dari hasil terverifikasi (maksimal 100% per tugas).',
        ],
        'ketepatan_waktu' => [
            'nama' => 'Ketepatan waktu',
            'deskripsi' => 'Persentase tugas ber-tenggat yang selesai sebelum tenggat. Tugas yang lewat tenggat dan belum selesai dihitung terlambat.',
        ],
        'konsistensi' => [
            'nama' => 'Konsistensi aktivitas',
            'deskripsi' => 'Persentase hari aktif (ada catatan aktivitas) dari jumlah hari dalam periode, sampai hari ini.',
        ],
    ];

    /**
     * Hitung skor tiap farmer untuk penugasan yang dibagikan pada periode $dari sampai $sampai.
     * Hanya hasil berstatus terverifikasi yang dihitung.
     */
    public static function hitung(Collection $farmers, Carbon $dari, Carbon $sampai): Collection
    {
        $awal = $dari->copy()->startOfDay();
        $akhir = $sampai->copy()->endOfDay();
        $sekarang = now();

        $bobot = ScoringCriterion::where('is_active', true)
            ->whereNotNull('metric')
            ->pluck('weight', 'metric');

        $semuaPenugasan = TaskAssignment::whereIn('farmer_id', $farmers->pluck('id'))->get();

        $penugasanPeriode = $semuaPenugasan->filter(function ($a) use ($awal, $akhir) {
            return Carbon::parse($a->created_at)->between($awal, $akhir);
        });

        $tasks = Task::whereIn('id', $penugasanPeriode->pluck('task_id'))->get()->keyBy('id');

        $hasil = FarmingResult::whereIn('task_assignment_id', $penugasanPeriode->pluck('id'))
            ->where('status', 'terverifikasi')
            ->get()
            ->groupBy('task_assignment_id');

        $pemilikPenugasan = $semuaPenugasan->pluck('farmer_id', 'id');

        $hariAktifPerFarmer = ActivityLog::whereIn('task_assignment_id', $semuaPenugasan->pluck('id'))
            ->whereBetween('started_at', [$awal, $akhir])
            ->get()
            ->groupBy(function ($log) use ($pemilikPenugasan) {
                return $pemilikPenugasan->get($log->task_assignment_id);
            })
            ->map(function ($kelompok) {
                return $kelompok->map(function ($log) {
                    return Carbon::parse($log->started_at)->toDateString();
                })->unique()->count();
            });

        $batasHitung = $akhir->lt($sekarang) ? $akhir : $sekarang;
        $hariPeriode = max(1, intdiv($batasHitung->copy()->startOfDay()->timestamp - $awal->timestamp, 86400) + 1);

        $baris = collect();

        foreach ($farmers as $farmer) {
            $milik = $penugasanPeriode->where('farmer_id', $farmer->id);

            // 1. Pencapaian target
            $persen = [];
            foreach ($milik as $a) {
                $task = $tasks->get($a->task_id);
                if (! $task || $task->target_amount < 1) {
                    continue;
                }
                $jumlah = $hasil->get($a->id, collect())->sum('amount');
                $persen[] = min(100, $jumlah / $task->target_amount * 100);
            }
            $pencapaian = count($persen) > 0 ? array_sum($persen) / count($persen) : null;

            // 2. Ketepatan waktu
            $dinilai = 0;
            $tepat = 0;
            foreach ($milik as $a) {
                $task = $tasks->get($a->task_id);
                if (! $task || ! $task->due_date) {
                    continue;
                }
                $batas = Carbon::parse($task->due_date)->endOfDay();

                if ($a->status === 'selesai' && $a->finished_at) {
                    $dinilai++;
                    if (Carbon::parse($a->finished_at)->lte($batas)) {
                        $tepat++;
                    }
                } elseif ($a->status !== 'selesai' && $sekarang->gt($batas)) {
                    $dinilai++;
                }
            }
            $ketepatan = $dinilai > 0 ? $tepat / $dinilai * 100 : null;

            // 3. Konsistensi
            $hariAktif = (int) $hariAktifPerFarmer->get($farmer->id, 0);
            $konsistensi = ($milik->isEmpty() && $hariAktif === 0)
                ? null
                : min(100, $hariAktif / $hariPeriode * 100);

            $metrik = [
                'pencapaian_target' => $pencapaian,
                'ketepatan_waktu' => $ketepatan,
                'konsistensi' => $konsistensi,
            ];

            // Skor akhir: rata-rata tertimbang dari metrik yang punya data
            $total = 0;
            $berat = 0;
            foreach ($metrik as $kunci => $nilai) {
                if ($nilai === null || ! $bobot->has($kunci)) {
                    continue;
                }
                $total += $nilai * $bobot->get($kunci);
                $berat += $bobot->get($kunci);
            }
            $skor = $berat > 0 ? round($total / $berat, 2) : null;

            $baris->push([
                'farmer' => $farmer,
                'jumlah_penugasan' => $milik->count(),
                'jumlah_hasil' => $milik->sum(fn ($a) => $hasil->get($a->id, collect())->count()),
                'metrik' => array_map(fn ($n) => $n === null ? null : round($n, 2), $metrik),
                'skor' => $skor,
            ]);
        }

        return $baris;
    }

    /** Urutkan dari skor tertinggi dan beri peringkat (skor sama = peringkat sama). */
    public static function urutkan(Collection $baris): Collection
    {
        $urut = $baris->sortByDesc(fn ($b) => $b['skor'] ?? -1)->values();

        $posisi = 0;
        $peringkat = 0;
        $skorSebelumnya = null;

        return $urut->map(function ($b) use (&$posisi, &$peringkat, &$skorSebelumnya) {
            if ($b['skor'] === null) {
                $b['peringkat'] = null;
                return $b;
            }

            $posisi++;
            if ($b['skor'] !== $skorSebelumnya) {
                $peringkat = $posisi;
                $skorSebelumnya = $b['skor'];
            }
            $b['peringkat'] = $peringkat;

            return $b;
        });
    }

    /** Tingkat bonus tertinggi yang terpenuhi. $aturan harus terurut dari min_score terbesar. */
    public static function bonusUntuk(?float $skor, Collection $aturan): ?BonusRule
    {
        if ($skor === null) {
            return null;
        }

        return $aturan->first(fn ($r) => $skor >= (float) $r->min_score);
    }

    /** Rincian per penugasan untuk satu farmer (dipakai halaman rincian dan Riwayat Saya). */
    public static function rincian(User $farmer, Carbon $dari, Carbon $sampai): array
    {
        $awal = $dari->copy()->startOfDay();
        $akhir = $sampai->copy()->endOfDay();
        $sekarang = now();

        $semuaPenugasan = TaskAssignment::where('farmer_id', $farmer->id)->get();

        $penugasan = $semuaPenugasan
            ->filter(fn ($a) => Carbon::parse($a->created_at)->between($awal, $akhir))
            ->values();

        $tasks = Task::whereIn('id', $penugasan->pluck('task_id'))->get()->keyBy('id');
        $materials = Material::whereIn('id', $tasks->pluck('material_id'))->get()->keyBy('id');
        $hasil = FarmingResult::whereIn('task_assignment_id', $penugasan->pluck('id'))
            ->get()
            ->groupBy('task_assignment_id');

        $baris = $penugasan->map(function ($a) use ($tasks, $materials, $hasil, $sekarang) {
            $task = $tasks->get($a->task_id);
            $daftar = $hasil->get($a->id, collect());
            $terverifikasi = (int) $daftar->where('status', 'terverifikasi')->sum('amount');

            $persen = ($task && $task->target_amount > 0)
                ? min(100, $terverifikasi / $task->target_amount * 100)
                : null;

            $ketepatan = 'tanpa_tenggat';
            if ($task && $task->due_date) {
                $batas = Carbon::parse($task->due_date)->endOfDay();

                if ($a->status === 'selesai' && $a->finished_at) {
                    $ketepatan = Carbon::parse($a->finished_at)->lte($batas) ? 'tepat' : 'terlambat';
                } elseif ($a->status !== 'selesai') {
                    $ketepatan = $sekarang->gt($batas) ? 'terlambat' : 'berjalan';
                } else {
                    $ketepatan = 'berjalan';
                }
            }

            return [
                'assignment' => $a,
                'task' => $task,
                'satuan' => $task ? ($materials->get($task->material_id)?->unit) : null,
                'terverifikasi' => $terverifikasi,
                'menunggu' => $daftar->where('status', 'menunggu')->count(),
                'ditolak' => $daftar->where('status', 'ditolak')->count(),
                'persen' => $persen,
                'ketepatan' => $ketepatan,
            ];
        });

        $log = ActivityLog::whereIn('task_assignment_id', $semuaPenugasan->pluck('id'))
            ->whereBetween('started_at', [$awal, $akhir])
            ->get();

        $hariAktif = $log->map(fn ($l) => Carbon::parse($l->started_at)->toDateString())->unique()->count();

        $menitMain = $log->sum(function ($l) {
            if (! $l->ended_at) {
                return 0;
            }

            return max(0, intdiv(
                Carbon::parse($l->ended_at)->timestamp - Carbon::parse($l->started_at)->timestamp,
                60
            ));
        });

        $batasHitung = $akhir->lt($sekarang) ? $akhir : $sekarang;
        $hariPeriode = max(1, intdiv($batasHitung->copy()->startOfDay()->timestamp - $awal->timestamp, 86400) + 1);

        return [
            'baris' => $baris,
            'hari_aktif' => $hariAktif,
            'hari_periode' => $hariPeriode,
            'menit_main' => (int) $menitMain,
        ];
    }

    /** Semua data yang dibutuhkan halaman rincian satu farmer. */
    public static function dataHalaman(User $farmer, Carbon $dari, Carbon $sampai): array
    {
        return [
            'farmer' => $farmer,
            'skor' => self::hitung(collect([$farmer]), $dari, $sampai)->first(),
            'rincian' => self::rincian($farmer, $dari, $sampai),
            'kriteria' => ScoringCriterion::where('is_active', true)
                ->whereNotNull('metric')
                ->orderByDesc('weight')
                ->get(),
            'metrik' => self::METRIK,
            'dari' => $dari->toDateString(),
            'sampai' => $sampai->toDateString(),
        ];
    }
}