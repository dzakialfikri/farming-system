<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\ActivityMonitorController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CharacterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\FarmingResultController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\GoldDepositController;
use App\Http\Controllers\GoldRateController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\MyTaskController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GoldSaleController;
use App\Http\Controllers\GoldSaleReportController;
use App\Http\Controllers\BonusRuleController;
use App\Http\Controllers\ProductivityController;
use App\Http\Controllers\ScoringCriterionController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\SupervisorPerformanceController;
use App\Http\Controllers\TeamProductivityController;
use App\Http\Controllers\ProductivityReportController;
use App\Http\Controllers\Auth\PasswordResetController;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');

    Route::get('/lupa-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/lupa-password', [PasswordResetController::class, 'sendLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Bukti (izin diperiksa di dalam controller)
    Route::get('/lapor-hasil/{result}/bukti', [FarmingResultController::class, 'proof'])
        ->name('results.proof');
    Route::get('/setoran-gold/{deposit}/bukti', [GoldDepositController::class, 'proof'])
        ->name('deposits.proof');
    Route::get('/penjualan-gold/{sale}/bukti', [GoldSaleController::class, 'proof'])
        ->name('sales.proof');

    // Khusus Owner
    Route::middleware('role:owner')->group(function () {
        Route::resource('employees', EmployeeController::class)
            ->except(['show', 'destroy'])
            ->parameters(['employees' => 'user']);
        Route::patch('employees/{user}/toggle', [EmployeeController::class, 'toggle'])
            ->name('employees.toggle');

        Route::resource('games', GameController::class)
            ->except(['show', 'destroy']);
        Route::patch('games/{game}/toggle', [GameController::class, 'toggle'])
            ->name('games.toggle');

        Route::resource('characters', CharacterController::class)
            ->except(['show', 'destroy']);
        Route::patch('characters/{character}/toggle', [CharacterController::class, 'toggle'])
            ->name('characters.toggle');

        Route::resource('materials', MaterialController::class)
            ->except(['show', 'destroy']);
        Route::patch('materials/{material}/toggle', [MaterialController::class, 'toggle'])
            ->name('materials.toggle');

        Route::resource('tasks', TaskController::class)
            ->except(['show', 'destroy']);
        Route::patch('tasks/{task}/toggle', [TaskController::class, 'toggle'])
            ->name('tasks.toggle');

        Route::prefix('kriteria-penilaian')->name('criteria.')->group(function () {
            Route::get('/', [ScoringCriterionController::class, 'index'])->name('index');
            Route::get('/tambah', [ScoringCriterionController::class, 'create'])->name('create');
            Route::post('/', [ScoringCriterionController::class, 'store'])->name('store');
            Route::get('/{criterion}/edit', [ScoringCriterionController::class, 'edit'])->name('edit');
            Route::put('/{criterion}', [ScoringCriterionController::class, 'update'])->name('update');
            Route::patch('/{criterion}/aktif', [ScoringCriterionController::class, 'toggle'])->name('toggle');
        });

        Route::prefix('aturan-bonus')->name('bonusrules.')->group(function () {
            Route::get('/', [BonusRuleController::class, 'index'])->name('index');
            Route::get('/tambah', [BonusRuleController::class, 'create'])->name('create');
            Route::post('/', [BonusRuleController::class, 'store'])->name('store');
            Route::get('/{rule}/edit', [BonusRuleController::class, 'edit'])->name('edit');
            Route::put('/{rule}', [BonusRuleController::class, 'update'])->name('update');
            Route::patch('/{rule}/aktif', [BonusRuleController::class, 'toggle'])->name('toggle');
        });

        Route::get('peringkat', [ProductivityController::class, 'ranking'])->name('ranking.index');
        Route::get('rekomendasi-bonus', [ProductivityController::class, 'recommendations'])->name('recommendations.index');

        Route::get('peringkat/{farmer}', [ProductivityController::class, 'detail'])->name('ranking.show');
        Route::get('performa-supervisor', [SupervisorPerformanceController::class, 'index'])->name('performance.index');
        
        Route::get('laporan-produktivitas', [ProductivityReportController::class, 'index'])->name('productivityreport.index');
        Route::get('laporan-produktivitas/ekspor', [ProductivityReportController::class, 'export'])->name('productivityreport.export');
    });

    // Khusus Supervisor
    Route::middleware('role:supervisor')->group(function () {
        Route::resource('assignments', AssignmentController::class)
            ->only(['index', 'create', 'store', 'destroy']);

        Route::prefix('verifikasi')->name('verifications.')->group(function () {
            Route::get('/', [VerificationController::class, 'index'])->name('index');
            Route::get('/{result}', [VerificationController::class, 'show'])->name('show');
            Route::post('/{result}/setujui', [VerificationController::class, 'approve'])->name('approve');
            Route::post('/{result}/tolak', [VerificationController::class, 'reject'])->name('reject');
        });

        Route::get('pantau-aktivitas', [ActivityMonitorController::class, 'index'])
            ->name('monitor.activities');

        Route::prefix('tim-farmer')->name('team.')->group(function () {
            Route::get('/', [TeamController::class, 'index'])->name('index');
            Route::post('/{farmer}/tambah', [TeamController::class, 'add'])->name('add');
            Route::post('/{farmer}/keluarkan', [TeamController::class, 'remove'])->name('remove');
        });

        Route::prefix('setoran-gold')->name('deposits.')->group(function () {
            Route::get('/', [GoldDepositController::class, 'index'])->name('index');
            Route::get('/tambah', [GoldDepositController::class, 'create'])->name('create');
            Route::post('/', [GoldDepositController::class, 'store'])->name('store');
            Route::get('/{deposit}/edit', [GoldDepositController::class, 'edit'])->name('edit');
            Route::put('/{deposit}', [GoldDepositController::class, 'update'])->name('update');
        });
        
        Route::prefix('penjualan-gold')->name('sales.')->group(function () {
            Route::get('/', [GoldSaleController::class, 'index'])->name('index');
            Route::get('/tambah', [GoldSaleController::class, 'create'])->name('create');
            Route::post('/', [GoldSaleController::class, 'store'])->name('store');
            Route::get('/{sale}/edit', [GoldSaleController::class, 'edit'])->name('edit');
            Route::put('/{sale}', [GoldSaleController::class, 'update'])->name('update');
            Route::patch('/{sale}/lunas', [GoldSaleController::class, 'markPaid'])->name('paid');
        });
        
        Route::get('produktivitas-tim', [TeamProductivityController::class, 'index'])->name('teamscore.index');
        Route::get('produktivitas-tim/{farmer}', [TeamProductivityController::class, 'show'])->name('teamscore.show');
    });

    // Fitur Farmer (Supervisor mewarisi fitur ini)
    Route::middleware('role:farmer,supervisor')->group(function () {
        Route::prefix('tugas-saya')->name('mytasks.')->group(function () {
            Route::get('/', [MyTaskController::class, 'index'])->name('index');
            Route::patch('/{assignment}/status', [MyTaskController::class, 'updateStatus'])->name('status');
        });

        Route::prefix('catat-aktivitas')->name('activities.')->group(function () {
            Route::get('/', [ActivityLogController::class, 'index'])->name('index');
            Route::get('/tambah', [ActivityLogController::class, 'create'])->name('create');
            Route::post('/', [ActivityLogController::class, 'store'])->name('store');
            Route::get('/{activity}/edit', [ActivityLogController::class, 'edit'])->name('edit');
            Route::put('/{activity}', [ActivityLogController::class, 'update'])->name('update');
        });

        Route::prefix('lapor-hasil')->name('results.')->group(function () {
            Route::get('/', [FarmingResultController::class, 'index'])->name('index');
            Route::get('/tambah', [FarmingResultController::class, 'create'])->name('create');
            Route::post('/', [FarmingResultController::class, 'store'])->name('store');
            Route::get('/{result}/edit', [FarmingResultController::class, 'edit'])->name('edit');
            Route::put('/{result}', [FarmingResultController::class, 'update'])->name('update');
        });

        Route::get('pengumuman', [AnnouncementController::class, 'index'])->name('announcements.index');
        
        Route::get('riwayat-saya', [HistoryController::class, 'index'])->name('history.index');
    });

    // Owner dan Supervisor: kelola pengumuman dan rate gold
    Route::middleware('role:owner,supervisor')->group(function () {
        Route::prefix('kelola-pengumuman')->name('announcements.')->group(function () {
            Route::get('/', [AnnouncementController::class, 'manage'])->name('manage');
            Route::get('/tambah', [AnnouncementController::class, 'create'])->name('create');
            Route::post('/', [AnnouncementController::class, 'store'])->name('store');
            Route::get('/{announcement}/edit', [AnnouncementController::class, 'edit'])->name('edit');
            Route::put('/{announcement}', [AnnouncementController::class, 'update'])->name('update');
            Route::patch('/{announcement}/terbit', [AnnouncementController::class, 'toggle'])->name('toggle');
            Route::delete('/{announcement}', [AnnouncementController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('rate-gold')->name('rates.')->group(function () {
            Route::get('/', [GoldRateController::class, 'index'])->name('index');
            Route::get('/tambah', [GoldRateController::class, 'create'])->name('create');
            Route::post('/', [GoldRateController::class, 'store'])->name('store');
        });
        
        Route::get('laporan-penjualan', [GoldSaleReportController::class, 'index'])
            ->name('reports.sales');
    });
});