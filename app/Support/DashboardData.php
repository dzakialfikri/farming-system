<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\FarmingResult;
use App\Models\Game;
use App\Models\GoldDeposit;
use App\Models\GoldRate;
use App\Models\GoldSale;
use App\Models\Material;
use App\Models\ScoringCriterion;
use App\Models\Task;
use App\Models\TaskAssignment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DashboardData
{
    /* ============================== OWNER ============================== */

    public static function owner(): array
    {
        $hari = self::hari(14);
        $awal14 = now()->subDays(13)->startOfDay();
        $awalBulan = now()->startOfMonth();

        $farmers = User::where('role', 'farmer')->where('is_active', true)->get();
        $baris = ProductivityScore::urutkan(ProductivityScore::hitung($farmers, $awalBulan, now()));
        $berskor = $baris->filter(fn ($b) => $b['skor'] !== null)->values();

        $dikirim = FarmingResult::where('created_at', '>=', $awal14)->get();
        $diverifikasi = FarmingResult::where('status', 'terverifikasi')->where('verified_at', '>=', $awal14)->get();
        $setoran = GoldDeposit::where('deposit_date', '>=', $awal14->toDateString())->get();
        $terjual = GoldSale::where('sold_at', '>=', $awal14)->get();

        $piutang = (int) GoldSale::where('payment_status', 'belum_dibayar')->sum('total_price');
        $piutangJumlah = GoldSale::where('payment_status', 'belum_dibayar')->count();

        $perhatian = [];

        $menungguLama = FarmingResult::where('status', 'menunggu')->where('created_at', '<', now()->subDay())->count();
        if ($menungguLama > 0) {
            $perhatian[] = self::catatan('warn', $menungguLama . ' laporan hasil menunggu verifikasi lebih dari 24 jam', route('performance.index'), 'clock');
        }

        $lewat = self::lewatTenggat();
        if ($lewat > 0) {
            $perhatian[] = self::catatan('danger', $lewat . ' penugasan lewat tenggat dan belum selesai', route('tasks.index'), 'target');
        }

        $diam = self::tanpaAktivitas($farmers);
        if ($diam->isNotEmpty()) {
            $perhatian[] = self::catatan('warn', $diam->count() . ' farmer mengerjakan tugas tanpa catatan aktivitas 3 hari terakhir (' . $diam->take(3)->pluck('name')->implode(', ') . ')', route('ranking.index'), 'activity');
        }

        if ($piutang > 0) {
            $perhatian[] = self::catatan('info', 'Penjualan belum dibayar Rp ' . number_format($piutang, 0, ',', '.') . ' (' . $piutangJumlah . ' transaksi)', route('reports.sales', ['status' => 'belum_dibayar']), 'dollar-sign');
        }

        $kriteria = ScoringCriterion::where('is_active', true)->whereNotNull('metric')->get();
        if ($kriteria->isEmpty()) {
            $perhatian[] = self::catatan('danger', 'Belum ada kriteria penilaian aktif, skor belum bisa dihitung', route('criteria.index'), 'sliders');
        } elseif ((int) $kriteria->sum('weight') !== 100) {
            $perhatian[] = self::catatan('warn', 'Total bobot kriteria aktif ' . (int) $kriteria->sum('weight') . '% (disarankan 100%)', route('criteria.index'), 'sliders');
        }

        $tanpaRate = self::gameTanpaRate();
        if ($tanpaRate->isNotEmpty()) {
            $perhatian[] = self::catatan('warn', 'Belum ada rate gold yang berlaku untuk: ' . $tanpaRate->implode(', '), route('rates.create'), 'tag');
        }

        return [
            'kpi' => [
                'farmer_aktif' => $farmers->count(),
                'tugas_aktif' => Task::where('is_active', true)->count(),
                'hasil_bulan' => FarmingResult::where('status', 'terverifikasi')->where('verified_at', '>=', $awalBulan)->count(),
                'rata_skor' => $berskor->count() > 0 ? round($berskor->avg('skor'), 1) : null,
                'piutang' => $piutang,
                'piutang_jumlah' => $piutangJumlah,
            ],
            'aksi' => [
                self::aksi('Tambah Tugas', route('tasks.create'), 'plus'),
                self::aksi('Karyawan', route('employees.index'), 'users'),
                self::aksi('Peringkat', route('ranking.index'), 'award'),
                self::aksi('Laporan Produktivitas', route('productivityreport.index'), 'bar-chart-2'),
                self::aksi('Penjualan Gold', route('reports.sales'), 'dollar-sign'),
                self::aksi('Tulis Pengumuman', route('announcements.create'), 'message-square'),
                self::aksi('Rate Gold Baru', route('rates.create'), 'tag'),
                self::aksi('Kriteria Penilaian', route('criteria.index'), 'sliders'),
            ],
            'perhatian' => $perhatian,
            'peringkat' => $berskor->take(5),
            'saldo' => self::saldo(null),
            'feed' => self::feed(null),
            'pengumuman' => self::pengumuman(),
            'grafik' => [
                'tren' => self::grafik('line', self::label($hari), [
                    ['label' => 'Dikirim', 'data' => self::perHari($dikirim, 'created_at', $hari), 'color' => 'cyan'],
                    ['label' => 'Terverifikasi', 'data' => self::perHari($diverifikasi, 'verified_at', $hari), 'color' => 'violet'],
                ]),
                'gold' => self::grafik('bar', self::label($hari), [
                    ['label' => 'Setoran', 'data' => self::perHari($setoran, 'deposit_date', $hari, fn ($x) => $x->gold_amount), 'color' => 'cyan'],
                    ['label' => 'Terjual', 'data' => self::perHari($terjual, 'sold_at', $hari, fn ($x) => $x->gold_amount), 'color' => 'magenta'],
                ]),
            ],
        ];
    }

    /* ============================ SUPERVISOR =========================== */

    public static function supervisor(User $s): array
    {
        $hari7 = self::hari(7);
        $awalBulan = now()->startOfMonth();

        $tim = User::where('role', 'farmer')->where('supervisor_id', $s->id)->orderBy('name')->get();
        $timAktif = $tim->where('is_active', true)->values();

        $penugasan = TaskAssignment::whereIn('farmer_id', $tim->pluck('id'))->get();
        $petaPenugasan = $penugasan->keyBy('id');
        $idPenugasan = $penugasan->pluck('id');

        $baris = ProductivityScore::urutkan(ProductivityScore::hitung($timAktif, $awalBulan, now()));
        $berskor = $baris->filter(fn ($b) => $b['skor'] !== null)->values();

        $menunggu = FarmingResult::whereIn('task_assignment_id', $idPenugasan)
            ->where('status', 'menunggu')
            ->orderBy('id')
            ->get();

        $users = User::pluck('name', 'id');
        $tasks = Task::all()->keyBy('id');
        $materials = Material::all()->keyBy('id');

        $antrean = $menunggu->take(5)->values()->map(function ($r) use ($petaPenugasan, $users, $tasks, $materials) {
            $a = $petaPenugasan->get($r->task_assignment_id);
            $t = $a ? $tasks->get($a->task_id) : null;
            $jam = (int) floor((now()->timestamp - Carbon::parse($r->created_at)->timestamp) / 3600);

            return [
                'url' => route('verifications.show', $r),
                'bukti' => $r->proof_path ? route('results.proof', $r) : null,
                'farmer' => $a ? $users->get($a->farmer_id, '-') : '-',
                'tugas' => $t?->title ?? '-',
                'jumlah' => number_format($r->amount, 0, ',', '.'),
                'unit' => $materials->get($r->material_id)?->unit,
                'menunggu' => self::lama($jam),
                'lama' => $jam >= 24,
            ];
        })->all();

        $piutang = (int) GoldSale::where('sold_by', $s->id)->where('payment_status', 'belum_dibayar')->sum('total_price');
        $piutangJumlah = GoldSale::where('sold_by', $s->id)->where('payment_status', 'belum_dibayar')->count();

        $perhatian = [];

        $menungguLama = $menunggu->filter(fn ($r) => Carbon::parse($r->created_at)->lt(now()->subDay()))->count();
        if ($menungguLama > 0) {
            $perhatian[] = self::catatan('warn', $menungguLama . ' laporan menunggu verifikasi lebih dari 24 jam', route('verifications.index'), 'clock');
        }

        $lewat = self::lewatTenggat($tim->pluck('id'));
        if ($lewat > 0) {
            $perhatian[] = self::catatan('danger', $lewat . ' penugasan tim lewat tenggat dan belum selesai', route('assignments.index'), 'target');
        }

        $diam = self::tanpaAktivitas($timAktif);
        if ($diam->isNotEmpty()) {
            $perhatian[] = self::catatan('warn', $diam->count() . ' farmer tanpa catatan aktivitas 3 hari terakhir (' . $diam->take(3)->pluck('name')->implode(', ') . ')', route('monitor.activities'), 'activity');
        }

        if ($piutang > 0) {
            $perhatian[] = self::catatan('info', 'Penjualan belum dibayar Rp ' . number_format($piutang, 0, ',', '.') . ' (' . $piutangJumlah . ' transaksi)', route('sales.index', ['status' => 'belum_dibayar']), 'dollar-sign');
        }

        $tanpaRate = self::gameTanpaRate();
        if ($tanpaRate->isNotEmpty()) {
            $perhatian[] = self::catatan('warn', 'Belum ada rate gold yang berlaku untuk: ' . $tanpaRate->implode(', '), route('rates.create'), 'tag');
        }

        if ($timAktif->isEmpty()) {
            $perhatian[] = self::catatan('info', 'Belum ada farmer aktif di tim Anda', route('team.index'), 'users');
        }

        $logs = ActivityLog::whereIn('task_assignment_id', $idPenugasan)
            ->where('started_at', '>=', now()->subDays(6)->startOfDay())
            ->get();

        return [
            'kpi' => [
                'farmer_tim' => $timAktif->count(),
                'berjalan' => $penugasan->where('status', '!=', 'selesai')->count(),
                'menunggu' => $menunggu->count(),
                'rata_skor' => $berskor->count() > 0 ? round($berskor->avg('skor'), 1) : null,
                'piutang' => $piutang,
                'piutang_jumlah' => $piutangJumlah,
            ],
            'aksi' => [
                self::aksi('Verifikasi Hasil', route('verifications.index'), 'check-circle', $menunggu->count() > 0 ? $menunggu->count() . ' menunggu' : null),
                self::aksi('Bagi Tugas', route('assignments.create'), 'plus'),
                self::aksi('Catat Setoran', route('deposits.create'), 'layers'),
                self::aksi('Catat Penjualan', route('sales.create'), 'dollar-sign'),
                self::aksi('Aktivitas Farmer', route('monitor.activities'), 'activity'),
                self::aksi('Tim Farmer', route('team.index'), 'users'),
                self::aksi('Produktivitas Tim', route('teamscore.index'), 'trending-up'),
                self::aksi('Tulis Pengumuman', route('announcements.create'), 'message-square'),
            ],
            'antrean' => $antrean,
            'perhatian' => $perhatian,
            'peringkat' => $berskor->take(5),
            'saldo' => self::saldo($s->id),
            'feed' => self::feed($s->id),
            'pengumuman' => self::pengumuman(),
            'grafik' => [
                'status' => self::grafik('doughnut', ['Belum dikerjakan', 'Sedang dikerjakan', 'Selesai'], [[
                    'label' => 'Penugasan',
                    'data' => [
                        $penugasan->where('status', 'belum_dikerjakan')->count(),
                        $penugasan->where('status', 'sedang_dikerjakan')->count(),
                        $penugasan->where('status', 'selesai')->count(),
                    ],
                ]], ['colors' => ['gold', 'violet', 'green']]),
                'jam' => self::grafik('bar', self::label($hari7), [
                    ['label' => 'Jam main tim', 'data' => self::perHari($logs, 'started_at', $hari7, fn ($l) => self::menit($l) / 60), 'color' => 'cyan'],
                ], ['desimal' => 1]),
            ],
        ];
    }

    /* ============================== FARMER ============================= */

    public static function farmer(User $f): array
    {
        $hari14 = self::hari(14);
        $awalBulan = now()->startOfMonth();

        $penugasan = TaskAssignment::where('farmer_id', $f->id)->get();
        $idPenugasan = $penugasan->pluck('id');
        $tasks = Task::whereIn('id', $penugasan->pluck('task_id'))->get()->keyBy('id');
        $materials = Material::all()->keyBy('id');
        $hasil = FarmingResult::whereIn('task_assignment_id', $idPenugasan)->get();

        $terverifikasi = $hasil->where('status', 'terverifikasi')->groupBy('task_assignment_id')->map->sum('amount');
        $menungguPer = $hasil->where('status', 'menunggu')->groupBy('task_assignment_id')->map->count();

        $skor = ProductivityScore::hitung(collect([$f]), $awalBulan, now())->first();
        $rincian = ProductivityScore::rincian($f, $awalBulan, now());

        $tugas = $penugasan->where('status', '!=', 'selesai')
            ->sortBy(fn ($a) => $a->status === 'sedang_dikerjakan' ? 0 : 1)
            ->take(6)
            ->values()
            ->map(function ($a) use ($tasks, $materials, $terverifikasi, $menungguPer) {
                $t = $tasks->get($a->task_id);
                $m = $t ? $materials->get($t->material_id) : null;
                $target = (int) ($t?->target_amount ?? 0);
                $ver = (int) $terverifikasi->get($a->id, 0);
                $tenggat = ($t && $t->due_date) ? Carbon::parse($t->due_date) : null;

                return [
                    'status' => $a->status,
                    'judul' => $t?->title ?? 'Tugas',
                    'unit' => $m?->unit,
                    'target' => $target,
                    'terverifikasi' => $ver,
                    'persen' => $target > 0 ? (int) min(100, round($ver / $target * 100)) : 0,
                    'menunggu' => (int) $menungguPer->get($a->id, 0),
                    'tenggat' => $tenggat?->format('d/m/Y'),
                    'terlambat' => $tenggat ? $tenggat->copy()->endOfDay()->lt(now()) : false,
                    'url_status' => route('mytasks.status', $a),
                    'url_aktivitas' => route('activities.create'),
                    'url_lapor' => route('results.create', ['task_assignment_id' => $a->id]),
                ];
            })->all();

        $ditolak = $hasil->where('status', 'ditolak')->count();
        $belumMulai = $penugasan->where('status', 'belum_dikerjakan')->count();
        $lewat = self::lewatTenggat(collect([$f->id]));

        $perhatian = [];
        if ($ditolak > 0) {
            $perhatian[] = self::catatan('danger', $ditolak . ' laporan ditolak Supervisor. Perbaiki lalu kirim ulang', route('results.index', ['status' => 'ditolak']), 'upload');
        }
        if ($lewat > 0) {
            $perhatian[] = self::catatan('danger', $lewat . ' tugas Anda sudah lewat tenggat', route('mytasks.index'), 'target');
        }
        if ($belumMulai > 0) {
            $perhatian[] = self::catatan('info', $belumMulai . ' tugas belum Anda mulai', route('mytasks.index', ['status' => 'belum_dikerjakan']), 'clock');
        }

        $logs = ActivityLog::whereIn('task_assignment_id', $idPenugasan)
            ->where('started_at', '>=', now()->subDays(13)->startOfDay())
            ->get();

        $hasilTerbaru = $hasil->sortByDesc('id')->take(5)->values()->map(function ($r) use ($penugasan, $tasks, $materials) {
            $a = $penugasan->firstWhere('id', $r->task_assignment_id);
            $t = $a ? $tasks->get($a->task_id) : null;

            return [
                'tugas' => $t?->title ?? '-',
                'jumlah' => number_format($r->amount, 0, ',', '.'),
                'unit' => $materials->get($r->material_id)?->unit,
                'status' => $r->status,
                'alasan' => $r->reject_reason,
                'waktu' => Carbon::parse($r->created_at)->locale('id')->diffForHumans(),
            ];
        })->all();

        return [
            'skor' => $skor,
            'kpi' => [
                'tugas' => $penugasan->count(),
                'sedang' => $penugasan->where('status', 'sedang_dikerjakan')->count(),
                'menunggu' => $hasil->where('status', 'menunggu')->count(),
                'jam_main' => round($rincian['menit_main'] / 60, 1),
                'hari_aktif' => $rincian['hari_aktif'],
                'hari_periode' => $rincian['hari_periode'],
            ],
            'aksi' => [
                self::aksi('Tugas Saya', route('mytasks.index'), 'target'),
                self::aksi('Catat Aktivitas', route('activities.create'), 'clock'),
                self::aksi('Lapor Hasil', route('results.create'), 'upload'),
                self::aksi('Riwayat Saya', route('history.index'), 'list'),
                self::aksi('Pengumuman', route('announcements.index'), 'message-square'),
            ],
            'tugas' => $tugas,
            'perhatian' => $perhatian,
            'hasil_terbaru' => $hasilTerbaru,
            'pengumuman' => self::pengumuman(),
            'grafik' => [
                'jam' => self::grafik('bar', self::label($hari14), [
                    ['label' => 'Jam main', 'data' => self::perHari($logs, 'started_at', $hari14, fn ($l) => self::menit($l) / 60), 'color' => 'cyan'],
                ], ['desimal' => 1]),
            ],
        ];
    }

    /* ============================== BANTUAN ============================ */

    private static function aksi(string $label, string $url, string $ikon, ?string $badge = null): array
    {
        return ['label' => $label, 'url' => $url, 'ikon' => $ikon, 'badge' => $badge];
    }

    private static function catatan(string $tingkat, string $teks, ?string $url, string $ikon): array
    {
        return ['tingkat' => $tingkat, 'teks' => $teks, 'url' => $url, 'ikon' => $ikon];
    }

    private static function grafik(string $tipe, array $label, array $seri, array $tambahan = []): array
    {
        return ['type' => $tipe, 'labels' => $label, 'series' => $seri] + $tambahan;
    }

    private static function hari(int $jumlah): array
    {
        $hasil = [];
        for ($i = $jumlah - 1; $i >= 0; $i--) {
            $hasil[] = now()->subDays($i)->toDateString();
        }

        return $hasil;
    }

    private static function label(array $hari): array
    {
        return array_map(fn ($h) => Carbon::parse($h)->format('d/m'), $hari);
    }

    private static function perHari(Collection $baris, string $kolom, array $hari, ?callable $nilai = null): array
    {
        $kelompok = $baris->groupBy(fn ($x) => Carbon::parse($x->{$kolom})->toDateString());

        return array_map(function ($h) use ($kelompok, $nilai) {
            $isi = $kelompok->get($h, collect());

            return $nilai ? round($isi->sum($nilai), 1) : $isi->count();
        }, $hari);
    }

    private static function menit($log): int
    {
        if (! $log->ended_at) {
            return 0;
        }

        return max(0, intdiv(
            Carbon::parse($log->ended_at)->timestamp - Carbon::parse($log->started_at)->timestamp,
            60
        ));
    }

    private static function lama(int $jam): string
    {
        if ($jam < 1) {
            return 'kurang dari 1 jam';
        }

        return $jam < 48 ? $jam . ' jam' : intdiv($jam, 24) . ' hari';
    }

    private static function lewatTenggat(?Collection $idFarmer = null): int
    {
        $idTugas = Task::whereNotNull('due_date')->where('due_date', '<', now()->toDateString())->pluck('id');

        return TaskAssignment::where('status', '!=', 'selesai')
            ->whereIn('task_id', $idTugas)
            ->when($idFarmer, fn ($q) => $q->whereIn('farmer_id', $idFarmer))
            ->count();
    }

    private static function tanpaAktivitas(Collection $farmers, int $hari = 3): Collection
    {
        $penugasan = TaskAssignment::whereIn('farmer_id', $farmers->pluck('id'))->get()->groupBy('farmer_id');
        $logBaru = ActivityLog::where('started_at', '>=', now()->subDays($hari))->pluck('task_assignment_id')->unique();

        return $farmers->filter(function ($f) use ($penugasan, $logBaru) {
            $milik = $penugasan->get($f->id, collect());

            if ($milik->where('status', 'sedang_dikerjakan')->isEmpty()) {
                return false;
            }

            return $milik->pluck('id')->intersect($logBaru)->isEmpty();
        })->values();
    }

    private static function gameTanpaRate(): Collection
    {
        return Game::where('is_active', true)->get()
            ->filter(function ($g) {
                return ! GoldRate::where('game_id', $g->id)
                    ->where('effective_date', '<=', now()->toDateString())
                    ->exists();
            })
            ->pluck('name')
            ->values();
    }

    private static function saldo(?int $supervisorId): array
    {
        $nama = Game::pluck('name', 'id');
        $hasil = [];

        foreach (GoldBalance::saldoPerGame($supervisorId) as $gameId => $s) {
            $hasil[] = [
                'game' => $nama->get($gameId, 'Game'),
                'setoran' => $s['setoran'],
                'terjual' => $s['terjual'],
                'saldo' => $s['saldo'],
                'persen' => $s['setoran'] > 0 ? (int) min(100, round($s['terjual'] / $s['setoran'] * 100)) : 0,
            ];
        }

        return $hasil;
    }

    private static function pengumuman(): Collection
    {
        return Announcement::whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();
    }

    private static function feed(?int $supervisorId): array
    {
        $users = User::pluck('name', 'id');
        $tasks = Task::pluck('title', 'id');
        $materials = Material::all()->keyBy('id');
        $idTim = $supervisorId ? User::where('supervisor_id', $supervisorId)->pluck('id') : null;

        $penugasan = TaskAssignment::when($idTim, fn ($q) => $q->whereIn('farmer_id', $idTim))->get()->keyBy('id');
        $idPenugasan = $penugasan->keys();

        $namaFarmer = function ($idPenugasanItem) use ($penugasan, $users) {
            $a = $penugasan->get($idPenugasanItem);

            return $a ? $users->get($a->farmer_id, 'Farmer') : 'Farmer';
        };

        $acara = collect();

        FarmingResult::whereIn('task_assignment_id', $idPenugasan)->orderByDesc('id')->limit(6)->get()
            ->each(function ($r) use ($acara, $namaFarmer, $materials) {
                $acara->push([
                    'waktu' => Carbon::parse($r->created_at),
                    'ikon' => 'upload',
                    'teks' => $namaFarmer($r->task_assignment_id) . ' melaporkan ' . number_format($r->amount, 0, ',', '.') . ' ' . $materials->get($r->material_id)?->unit,
                ]);
            });

        FarmingResult::whereIn('task_assignment_id', $idPenugasan)->whereNotNull('verified_at')->orderByDesc('verified_at')->limit(6)->get()
            ->each(function ($r) use ($acara, $namaFarmer, $users) {
                $acara->push([
                    'waktu' => Carbon::parse($r->verified_at),
                    'ikon' => 'check-circle',
                    'teks' => $users->get($r->verified_by, 'Supervisor') . ($r->status === 'terverifikasi' ? ' menyetujui' : ' menolak') . ' hasil ' . $namaFarmer($r->task_assignment_id),
                ]);
            });

        TaskAssignment::when($idTim, fn ($q) => $q->whereIn('farmer_id', $idTim))->orderByDesc('id')->limit(5)->get()
            ->each(function ($a) use ($acara, $users, $tasks) {
                $acara->push([
                    'waktu' => Carbon::parse($a->created_at),
                    'ikon' => 'clipboard',
                    'teks' => $users->get($a->assigned_by, 'Supervisor') . ' membagi tugas "' . $tasks->get($a->task_id, 'Tugas') . '" ke ' . $users->get($a->farmer_id, 'Farmer'),
                ]);
            });

        GoldDeposit::when($supervisorId, fn ($q) => $q->where('recorded_by', $supervisorId))->orderByDesc('id')->limit(5)->get()
            ->each(function ($d) use ($acara, $users) {
                $acara->push([
                    'waktu' => Carbon::parse($d->created_at),
                    'ikon' => 'layers',
                    'teks' => $users->get($d->recorded_by, 'Supervisor') . ' mencatat setoran ' . number_format($d->gold_amount, 0, ',', '.') . ' gold',
                ]);
            });

        GoldSale::when($supervisorId, fn ($q) => $q->where('sold_by', $supervisorId))->orderByDesc('id')->limit(5)->get()
            ->each(function ($j) use ($acara, $users) {
                $acara->push([
                    'waktu' => Carbon::parse($j->created_at),
                    'ikon' => 'dollar-sign',
                    'teks' => $users->get($j->sold_by, 'Supervisor') . ' menjual ' . number_format($j->gold_amount, 0, ',', '.') . ' gold ke ' . $j->buyer_name,
                ]);
            });

        return $acara
            ->sortByDesc(fn ($e) => $e['waktu']->timestamp)
            ->take(8)
            ->map(fn ($e) => [
                'ikon' => $e['ikon'],
                'teks' => $e['teks'],
                'waktu' => $e['waktu']->locale('id')->diffForHumans(),
            ])
            ->values()
            ->all();
    }
}