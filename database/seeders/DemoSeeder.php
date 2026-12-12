<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\BonusRule;
use App\Models\Character;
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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DemoSeeder extends Seeder
{
    private int $maksHari;

    public function run(): void
    {
        if (Task::count() > 0) {
            $this->command->warn('Database ini sudah berisi tugas. DemoSeeder dibatalkan supaya data tidak ganda. Jalankan hanya di database demo yang baru.');
            return;
        }

        // Akun dasar (owner, supervisor, farmer1, farmer2)
        $this->call(UserSeeder::class);

        Model::unguard();

        // Jumlah hari sejak awal bulan: penugasan dibagikan di bulan berjalan agar masuk perhitungan skor.
        $this->maksHari = max(1, now()->day - 1);

        /* ----- Pengguna ----- */
        $owner = User::where('username', 'owner')->first();
        $sup1 = User::where('username', 'supervisor')->first();
        $sup1->update(['name' => 'Supervisor Utama']);

        $sup2 = User::updateOrCreate(['username' => 'supervisor2'], [
            'name' => 'Supervisor Dua',
            'email' => 'supervisor2@farming.test',
            'password' => Hash::make('password123'),
            'role' => 'supervisor',
            'is_active' => true,
        ]);

        $farmers = [];
        $daftarFarmer = [
            ['farmer1', 'Arif Pratama', $sup1],
            ['farmer2', 'Zaki Ramadhan', $sup1],
            ['farmer3', 'Bima Saputra', $sup1],
            ['farmer4', 'Rafi Alamsyah', $sup1],
            ['farmer5', 'Dimas Anggara', $sup2],
            ['farmer6', 'Fajar Nugraha', $sup2],
        ];
        foreach ($daftarFarmer as [$username, $nama, $atasan]) {
            $farmers[$username] = User::updateOrCreate(['username' => $username], [
                'name' => $nama,
                'email' => $username . '@farming.test',
                'password' => Hash::make('password123'),
                'role' => 'farmer',
                'supervisor_id' => $atasan->id,
                'is_active' => true,
            ]);
        }

        /* ----- Data master ----- */
        $game = Game::updateOrCreate(['name' => 'World of Warcraft: Midnight'], [
            'description' => 'Farming gold dan material',
            'is_active' => true,
        ]);

        $chars = [];
        foreach (['Voidwalker', 'Nightblade', 'Starweaver', 'Duskhunter', 'Emberlight', 'Frostbyte', 'Shadowmend', 'Stormcaller'] as $nama) {
            $chars[$nama] = Character::updateOrCreate(['game_id' => $game->id, 'name' => $nama], [
                'notes' => null,
                'is_active' => true,
            ]);
        }

        $gold = Material::updateOrCreate(['game_id' => $game->id, 'name' => 'Gold'], ['unit' => 'gold', 'is_active' => true]);
        $kristal = Material::updateOrCreate(['game_id' => $game->id, 'name' => 'Void Crystal'], ['unit' => 'buah', 'is_active' => true]);
        $herb = Material::updateOrCreate(['game_id' => $game->id, 'name' => 'Dusk Herb'], ['unit' => 'stack', 'is_active' => true]);

        /* ----- Rate, kriteria, bonus ----- */
        GoldRate::create([
            'game_id' => $game->id, 'created_by' => $owner->id, 'unit_gold' => 1000, 'price' => 45000,
            'effective_date' => now()->subDays(6)->toDateString(), 'note' => 'Rate awal',
        ]);
        GoldRate::create([
            'game_id' => $game->id, 'created_by' => $owner->id, 'unit_gold' => 1000, 'price' => 50000,
            'effective_date' => now()->subDays(2)->toDateString(), 'note' => 'Naik karena permintaan buyer',
        ]);

        ScoringCriterion::updateOrCreate(['metric' => 'pencapaian_target'], [
            'name' => 'Pencapaian Target', 'weight' => 60, 'description' => 'Seberapa besar target tugas tercapai', 'is_active' => true,
        ]);
        ScoringCriterion::updateOrCreate(['metric' => 'ketepatan_waktu'], [
            'name' => 'Ketepatan Waktu', 'weight' => 25, 'description' => 'Tugas selesai sebelum tenggat', 'is_active' => true,
        ]);
        ScoringCriterion::updateOrCreate(['metric' => 'konsistensi'], [
            'name' => 'Konsistensi', 'weight' => 15, 'description' => 'Rutin bermain dan mencatat aktivitas', 'is_active' => true,
        ]);

        BonusRule::create(['name' => 'Emas', 'min_score' => 80, 'bonus_amount' => 500000, 'description' => 'Performa terbaik', 'is_active' => true]);
        BonusRule::create(['name' => 'Perak', 'min_score' => 60, 'bonus_amount' => 250000, 'description' => 'Performa sangat baik', 'is_active' => true]);
        BonusRule::create(['name' => 'Perunggu', 'min_score' => 40, 'bonus_amount' => 100000, 'description' => 'Performa baik', 'is_active' => true]);

        /* ----- Tugas ----- */
        $t1 = Task::create([
            'game_id' => $game->id, 'material_id' => $gold->id, 'created_by' => $owner->id,
            'title' => 'Farming Gold Mingguan', 'description' => 'Target gold mingguan untuk seluruh tim.',
            'target_amount' => 500000, 'start_date' => now()->subDays(9)->toDateString(),
            'due_date' => now()->addDays(5)->toDateString(), 'is_active' => true,
        ]);
        $t2 = Task::create([
            'game_id' => $game->id, 'material_id' => $kristal->id, 'created_by' => $owner->id,
            'title' => 'Kumpulkan Void Crystal', 'description' => 'Kristal untuk kebutuhan craft.',
            'target_amount' => 800, 'start_date' => now()->subDays(8)->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(), 'is_active' => true,
        ]);
        $t3 = Task::create([
            'game_id' => $game->id, 'material_id' => $herb->id, 'created_by' => $owner->id,
            'title' => 'Panen Dusk Herb', 'description' => 'Herb untuk alchemy.',
            'target_amount' => 120, 'start_date' => now()->subDays(7)->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(), 'is_active' => true,
        ]);
        $t4 = Task::create([
            'game_id' => $game->id, 'material_id' => $gold->id, 'created_by' => $owner->id,
            'title' => 'Gold Event Akhir Pekan', 'description' => 'Tugas event singkat.',
            'target_amount' => 300000, 'start_date' => now()->subDays(8)->toDateString(),
            'due_date' => now()->subDay()->toDateString(), 'is_active' => true,
        ]);

        /* ----- Penugasan, aktivitas, dan laporan hasil ----- */
        // Argumen: tugas, farmer, karakter, atasan, status, dibuat (hari lalu), mulai (hari lalu), selesai (hari lalu),
        // daftar hasil [jumlah, menit, status, jam lalu, alasan], hari aktif
        $this->penugasan($t1, $farmers['farmer1'], $chars['Voidwalker'], $sup1, 'sedang_dikerjakan', 9, 9, null, [
            [180000, 300, 'terverifikasi', 8 * 24],
            [160000, 270, 'terverifikasi', 5 * 24],
            [120000, 240, 'menunggu', 30],
        ], [9, 8, 7, 5, 4, 3, 2, 1]);
        $this->penugasan($t2, $farmers['farmer1'], $chars['Voidwalker'], $sup1, 'selesai', 8, 8, 3, [
            [800, 360, 'terverifikasi', 3 * 24],
        ], [6, 3]);

        $this->penugasan($t1, $farmers['farmer2'], $chars['Nightblade'], $sup1, 'sedang_dikerjakan', 8, 8, null, [
            [150000, 330, 'terverifikasi', 6 * 24],
            [90000, 200, 'menunggu', 52],
        ], [8, 6, 5, 2, 1]);
        $this->penugasan($t3, $farmers['farmer2'], $chars['Nightblade'], $sup1, 'belum_dikerjakan', 1, null, null);

        $this->penugasan($t1, $farmers['farmer3'], $chars['Starweaver'], $sup1, 'sedang_dikerjakan', 7, 7, null, [
            [60000, 180, 'terverifikasi', 5 * 24],
            [90000, 240, 'ditolak', 2 * 24, 'Angka di screenshot tidak sesuai dengan laporan'],
        ], [7, 5, 4]);
        $this->penugasan($t4, $farmers['farmer3'], $chars['Starweaver'], $sup1, 'sedang_dikerjakan', 6, 6, null);

        $this->penugasan($t2, $farmers['farmer4'], $chars['Duskhunter'], $sup1, 'selesai', 6, 6, 2, [
            [640, 400, 'terverifikasi', 2 * 24],
        ], [5, 2]);
        $this->penugasan($t1, $farmers['farmer4'], $chars['Duskhunter'], $sup1, 'belum_dikerjakan', 2, null, null);

        $this->penugasan($t1, $farmers['farmer5'], $chars['Emberlight'], $sup2, 'sedang_dikerjakan', 7, 7, null, [
            [200000, 420, 'terverifikasi', 4 * 24],
        ], [7, 6, 4, 3, 2, 1]);

        $this->penugasan($t3, $farmers['farmer6'], $chars['Frostbyte'], $sup2, 'selesai', 7, 7, 1, [
            [100, 300, 'terverifikasi', 24],
        ], [4, 1]);
        $this->penugasan($t2, $farmers['farmer6'], $chars['Frostbyte'], $sup2, 'belum_dikerjakan', 1, null, null);

        /* ----- Setoran gold ----- */
        $setoran = [
            [$sup1, 'farmer1', 'Voidwalker', 150000, 4],
            [$sup1, 'farmer2', 'Nightblade', 120000, 2],
            [$sup1, 'farmer3', 'Starweaver', 130000, 1],
            [$sup2, 'farmer5', 'Emberlight', 200000, 3],
        ];
        foreach ($setoran as [$pencatat, $username, $karakter, $jumlah, $hari]) {
            $waktu = now()->subDays($hari);
            GoldDeposit::create([
                'game_id' => $game->id,
                'farmer_id' => $farmers[$username]->id,
                'character_id' => $chars[$karakter]->id,
                'recorded_by' => $pencatat->id,
                'gold_amount' => $jumlah,
                'deposit_date' => $waktu->toDateString(),
                'proof_path' => $this->bukti('deposits', 'demo-setoran-' . $username . '-' . $hari, [
                    'Money Log (contoh)',
                    $karakter . ' deposited ' . number_format($jumlah, 0, ',', '.') . ' Gold',
                    'Tanggal: ' . $waktu->format('d/m/Y'),
                ]),
                'notes' => 'Setoran harian',
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
        }

        /* ----- Penjualan gold ----- */
        $this->jual($game, $sup1, 'Buyer Alpha', 200000, 45000, 'lunas', 3);
        $this->jual($game, $sup1, 'Buyer Beta', 100000, 50000, 'belum_dibayar', 1);
        $this->jual($game, $sup2, 'Buyer Gamma', 80000, 50000, 'lunas', 1);

        /* ----- Pengumuman ----- */
        Announcement::create([
            'created_by' => $owner->id, 'title' => 'Selamat datang di Farming System',
            'body' => "Mulai sekarang laporan hasil, verifikasi, dan penilaian dilakukan lewat sistem ini.\nGunakan menu Lapor Hasil untuk mengirim laporan beserta screenshot bukti.",
            'category' => 'umum', 'is_pinned' => true, 'published_at' => now()->subDays(5),
        ]);
        Announcement::create([
            'created_by' => $owner->id, 'title' => 'Jadwal pemeliharaan server',
            'body' => 'Server game dijadwalkan pemeliharaan hari Rabu pukul 10.00 WIB. Rencanakan sesi farming di luar jam tersebut.',
            'category' => 'jadwal', 'is_pinned' => false, 'published_at' => now()->subDays(3),
        ]);
        Announcement::create([
            'created_by' => $sup1->id, 'title' => 'Update patch Midnight',
            'body' => "Ada perubahan drop rate material.\nTim akan mengevaluasi target tugas minggu depan.",
            'category' => 'update_game', 'is_pinned' => false, 'published_at' => now()->subDay(),
        ]);

        Model::reguard();

        $this->command->info('Data demo berhasil dibuat. Semua akun berpassword: password123');
        $this->command->info('Akun: owner, supervisor, supervisor2, farmer1 sampai farmer6');
    }

    private function penugasan(
        Task $task,
        User $farmer,
        Character $karakter,
        User $atasan,
        string $status,
        int $dibuatHari,
        ?int $mulaiHari,
        ?int $selesaiHari,
        array $hasil = [],
        array $hariAktif = []
    ): void {
        $umur = min($dibuatHari, $this->maksHari);
        $dibuat = now()->subDays($umur);

        $a = TaskAssignment::create([
            'task_id' => $task->id,
            'farmer_id' => $farmer->id,
            'character_id' => $karakter->id,
            'assigned_by' => $atasan->id,
            'status' => $status,
            'started_at' => $mulaiHari === null ? null : now()->subDays(min($mulaiHari, $this->maksHari)),
            'finished_at' => $selesaiHari === null ? null : now()->subDays(min($selesaiHari, $this->maksHari)),
            'created_at' => $dibuat,
            'updated_at' => $dibuat,
        ]);

        $satuan = Material::find($task->material_id)?->unit;

        foreach ($hasil as $i => $h) {
            [$jumlah, $menit, $statusHasil, $jamLalu] = $h;
            $alasan = $h[4] ?? null;

            $jam = max(1, min($jamLalu, $umur * 24 - 2));
            $dikirim = now()->subHours($jam);

            $diputuskan = $statusHasil === 'menunggu' ? null : $dikirim->copy()->addHours(3);
            if ($diputuskan && $diputuskan->gt(now())) {
                $diputuskan = now();
            }

            FarmingResult::create([
                'task_assignment_id' => $a->id,
                'material_id' => $task->material_id,
                'amount' => $jumlah,
                'duration_minutes' => $menit,
                'proof_path' => $this->bukti('proofs', 'demo-hasil-' . $a->id . '-' . $i, [
                    'Screenshot hasil farming (contoh)',
                    'Farmer: ' . $farmer->name,
                    'Tugas: ' . $task->title,
                    'Hasil: ' . number_format($jumlah, 0, ',', '.') . ' ' . $satuan,
                    'Durasi: ' . intdiv($menit, 60) . ' jam ' . ($menit % 60) . ' menit',
                ]),
                'notes' => null,
                'status' => $statusHasil,
                'verified_by' => $diputuskan ? $atasan->id : null,
                'verified_at' => $diputuskan,
                'reject_reason' => $statusHasil === 'ditolak' ? $alasan : null,
                'created_at' => $dikirim,
                'updated_at' => $dikirim,
            ]);
        }

        foreach ($hariAktif as $hari) {
            if ($hari > $umur || $hari < 1) {
                continue;
            }

            $mulai = now()->subDays($hari)->setTime(19, 30);

            ActivityLog::create([
                'task_assignment_id' => $a->id,
                'started_at' => $mulai,
                'ended_at' => $mulai->copy()->addMinutes(240 + ($hari * 17) % 80),
                'location' => 'Zona farming utara',
                'notes' => null,
            ]);
        }
    }

    private function jual(Game $game, User $penjual, string $pembeli, int $gold, int $harga, string $statusBayar, int $hari): void
    {
        $waktu = now()->subDays($hari);

        GoldSale::create([
            'game_id' => $game->id,
            'sold_by' => $penjual->id,
            'buyer_name' => $pembeli,
            'gold_amount' => $gold,
            'unit_gold' => 1000,
            'price' => $harga,
            'total_price' => intdiv(($gold * $harga) + 500, 1000),
            'sold_at' => $waktu,
            'payment_status' => $statusBayar,
            'proof_path' => null,
            'notes' => 'Data contoh',
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);
    }

    /** Membuat gambar bukti contoh sederhana. Mengembalikan null kalau ekstensi GD tidak tersedia. */
    private function bukti(string $folder, string $nama, array $baris): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }

        Storage::disk('local')->makeDirectory($folder);

        $gambar = imagecreatetruecolor(720, 400);
        $latar = imagecolorallocate($gambar, 11, 13, 37);
        $ungu = imagecolorallocate($gambar, 139, 92, 246);
        $cyan = imagecolorallocate($gambar, 34, 211, 238);
        $putih = imagecolorallocate($gambar, 236, 238, 255);

        imagefill($gambar, 0, 0, $latar);
        imagerectangle($gambar, 8, 8, 711, 391, $ungu);
        imagerectangle($gambar, 10, 10, 709, 389, $ungu);

        $y = 32;
        foreach ($baris as $urutan => $teks) {
            imagestring($gambar, 5, 30, $y, $teks, $urutan === 0 ? $cyan : $putih);
            $y += $urutan === 0 ? 50 : 34;
        }
        imagestring($gambar, 3, 30, 365, 'DATA DEMO - bukan screenshot asli', $ungu);

        $path = $folder . '/' . $nama . '.png';
        imagepng($gambar, Storage::disk('local')->path($path));

        return $path;
    }
}