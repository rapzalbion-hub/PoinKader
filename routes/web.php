<?php

use App\Http\Controllers\Admin\ActivityCategoryController as AdminActivityCategoryController;
use App\Http\Controllers\Admin\ActivityController as AdminActivityController;
use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\AuditLogController as AdminAuditLogController;
use App\Http\Controllers\Admin\BadgeController as AdminBadgeController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\MemberController as AdminMemberController;
use App\Http\Controllers\Admin\PengurusController as AdminPengurusController;
use App\Http\Controllers\Admin\PeriodController as AdminPeriodController;
use App\Http\Controllers\Admin\PointRuleController as AdminPointRuleController;
use App\Http\Controllers\Admin\PointTransactionController as AdminPointTransactionController;
use App\Http\Controllers\Admin\QrSessionController as AdminQrSessionController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Anggota\ActivityController as AnggotaActivityController;
use App\Http\Controllers\Anggota\AttendanceController as AnggotaAttendanceController;
use App\Http\Controllers\Anggota\BadgeController as AnggotaBadgeController;
use App\Http\Controllers\Anggota\DashboardController as AnggotaDashboardController;
use App\Http\Controllers\Anggota\NotificationController as AnggotaNotificationController;
use App\Http\Controllers\Anggota\PointController as AnggotaPointController;
use App\Http\Controllers\Anggota\ScanQrController as AnggotaScanQrController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\Pengurus\ActivityController as PengurusActivityController;
use App\Http\Controllers\Pengurus\AttendanceController as PengurusAttendanceController;
use App\Http\Controllers\Pengurus\DashboardController as PengurusDashboardController;
use App\Http\Controllers\Pengurus\MemberController as PengurusMemberController;
use App\Http\Controllers\Pengurus\PointTransactionController as PengurusPointTransactionController;
use App\Http\Controllers\Pengurus\QrSessionController as PengurusQrSessionController;
use App\Http\Controllers\Pengurus\ReportController as PengurusReportController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Halaman Publik
Route::get('/', [LandingController::class, 'index'])->name('landing');

// Autentikasi (Tidak ada registrasi publik)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

    Route::get('/dashboard', function () {
        return redirect()->route(auth()->user()->dashboardRouteName());
    })->name('dashboard');

    // Area Admin Utama
    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:admin_utama')
        ->group(function () {
            Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

            // Manajemen Pengurus (Khusus Admin Utama)
            Route::get('/pengurus', [AdminPengurusController::class, 'index'])->name('pengurus.index');
            Route::get('/pengurus/create', [AdminPengurusController::class, 'create'])->name('pengurus.create');
            Route::post('/pengurus', [AdminPengurusController::class, 'store'])->name('pengurus.store');
            Route::get('/pengurus/{pengurus}/edit', [AdminPengurusController::class, 'edit'])->name('pengurus.edit');
            Route::put('/pengurus/{pengurus}', [AdminPengurusController::class, 'update'])->name('pengurus.update');
            Route::patch('/pengurus/{pengurus}/toggle-status', [AdminPengurusController::class, 'toggleStatus'])->name('pengurus.toggle-status');

            // Manajemen Anggota
            Route::get('/members', [AdminMemberController::class, 'index'])->name('members.index');
            Route::get('/members/create', [AdminMemberController::class, 'create'])->name('members.create');
            Route::post('/members', [AdminMemberController::class, 'store'])->name('members.store');
            Route::get('/members/{member}', [AdminMemberController::class, 'show'])->name('members.show');
            Route::get('/members/{member}/edit', [AdminMemberController::class, 'edit'])->name('members.edit');
            Route::put('/members/{member}', [AdminMemberController::class, 'update'])->name('members.update');
            Route::patch('/members/{member}/toggle-status', [AdminMemberController::class, 'toggleStatus'])->name('members.toggle-status');

            // Manajemen Kategori Kegiatan (Khusus Admin Utama)
            Route::get('/categories', [AdminActivityCategoryController::class, 'index'])->name('categories.index');
            Route::post('/categories', [AdminActivityCategoryController::class, 'store'])->name('categories.store');
            Route::put('/categories/{category}', [AdminActivityCategoryController::class, 'update'])->name('categories.update');

            // Manajemen Kegiatan
            Route::resource('activities', AdminActivityController::class);

            // Sesi Presensi QR & Verifikasi Presensi
            Route::post('/activities/{activity}/qr-sessions', [AdminQrSessionController::class, 'store'])->name('qr-sessions.store');
            Route::get('/qr-sessions/{qrSession}', [AdminQrSessionController::class, 'show'])->name('qr-sessions.show');
            Route::patch('/qr-sessions/{qrSession}/close', [AdminQrSessionController::class, 'close'])->name('qr-sessions.close');
            Route::get('/attendances', [AdminAttendanceController::class, 'index'])->name('attendances.index');
            Route::patch('/attendances/{attendance}/approve', [AdminAttendanceController::class, 'approve'])->name('attendances.approve');
            Route::patch('/attendances/{attendance}/reject', [AdminAttendanceController::class, 'reject'])->name('attendances.reject');

            // Aturan Poin, Transaksi Poin, Periode Kepengurusan & Leaderboard (Admin)
            Route::get('/point-rules', [AdminPointRuleController::class, 'index'])->name('point-rules.index');
            Route::post('/point-rules', [AdminPointRuleController::class, 'store'])->name('point-rules.store');
            Route::put('/point-rules/{pointRule}', [AdminPointRuleController::class, 'update'])->name('point-rules.update');

            Route::get('/points', [AdminPointTransactionController::class, 'index'])->name('points.index');
            Route::post('/points/adjust', [AdminPointTransactionController::class, 'adjust'])->name('points.adjust');
            Route::post('/points/{pointTransaction}/reverse', [AdminPointTransactionController::class, 'reverse'])->name('points.reverse');

            Route::get('/periods', [AdminPeriodController::class, 'index'])->name('periods.index');
            Route::post('/periods', [AdminPeriodController::class, 'store'])->name('periods.store');
            Route::patch('/periods/{period}/activate', [AdminPeriodController::class, 'activate'])->name('periods.activate');

            Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard.index');

            // Manajemen Badge & Penghargaan (Khusus Admin Utama)
            Route::get('/badges', [AdminBadgeController::class, 'index'])->name('badges.index');
            Route::post('/badges', [AdminBadgeController::class, 'store'])->name('badges.store');
            Route::put('/badges/{badge}', [AdminBadgeController::class, 'update'])->name('badges.update');
            Route::post('/badges/award', [AdminBadgeController::class, 'award'])->name('badges.award');
            Route::post('/badges/evaluate-all', [AdminBadgeController::class, 'evaluateAll'])->name('badges.evaluate-all');

            // Laporan & Ekspor PDF/Excel, Audit Log, Pengaturan Aplikasi (Khusus Admin Utama)
            Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/export/pdf', [AdminReportController::class, 'exportPdf'])->name('reports.export-pdf');
            Route::get('/reports/export/excel', [AdminReportController::class, 'exportExcel'])->name('reports.export-excel');
            Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])->name('audit-logs.index');
            Route::get('/settings', [AdminSettingController::class, 'index'])->name('settings.index');
            Route::put('/settings', [AdminSettingController::class, 'update'])->name('settings.update');

            // Profil Admin
            Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
            Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        });

    // Area Pengurus
    Route::prefix('pengurus')
        ->name('pengurus.')
        ->middleware('role:pengurus')
        ->group(function () {
            Route::get('/dashboard', [PengurusDashboardController::class, 'index'])->name('dashboard');

            // Manajemen Anggota (Pengurus boleh CRUD anggota, tidak boleh membuat Pengurus/Admin)
            Route::get('/members', [PengurusMemberController::class, 'index'])->name('members.index');
            Route::get('/members/create', [PengurusMemberController::class, 'create'])->name('members.create');
            Route::post('/members', [PengurusMemberController::class, 'store'])->name('members.store');
            Route::get('/members/{member}', [PengurusMemberController::class, 'show'])->name('members.show');
            Route::get('/members/{member}/edit', [PengurusMemberController::class, 'edit'])->name('members.edit');
            Route::put('/members/{member}', [PengurusMemberController::class, 'update'])->name('members.update');
            Route::patch('/members/{member}/toggle-status', [PengurusMemberController::class, 'toggleStatus'])->name('members.toggle-status');

            // Manajemen Kegiatan
            Route::resource('activities', PengurusActivityController::class);

            // Sesi Presensi QR & Verifikasi Presensi
            Route::post('/activities/{activity}/qr-sessions', [PengurusQrSessionController::class, 'store'])->name('qr-sessions.store');
            Route::get('/qr-sessions/{qrSession}', [PengurusQrSessionController::class, 'show'])->name('qr-sessions.show');
            Route::patch('/qr-sessions/{qrSession}/close', [PengurusQrSessionController::class, 'close'])->name('qr-sessions.close');
            Route::get('/attendances', [PengurusAttendanceController::class, 'index'])->name('attendances.index');
            Route::patch('/attendances/{attendance}/approve', [PengurusAttendanceController::class, 'approve'])->name('attendances.approve');
            Route::patch('/attendances/{attendance}/reject', [PengurusAttendanceController::class, 'reject'])->name('attendances.reject');

            // Riwayat Poin (Read-Only) & Leaderboard (Pengurus)
            Route::get('/points', [PengurusPointTransactionController::class, 'index'])->name('points.index');
            Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard.index');
            Route::get('/reports', [PengurusReportController::class, 'index'])->name('reports.index');

            // Profil Pengurus
            Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
            Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        });

    // Area Anggota
    Route::prefix('anggota')
        ->name('anggota.')
        ->middleware('role:anggota')
        ->group(function () {
            Route::get('/dashboard', [AnggotaDashboardController::class, 'index'])->name('dashboard');

            // Daftar & Detail Kegiatan Anggota
            Route::get('/activities', [AnggotaActivityController::class, 'index'])->name('activities.index');
            Route::get('/activities/{activity}', [AnggotaActivityController::class, 'show'])->name('activities.show');

            // Scan QR & Riwayat Presensi Anggota
            Route::get('/scan-qr', [AnggotaScanQrController::class, 'index'])->name('scan.index');
            Route::post('/scan-qr/token', [AnggotaScanQrController::class, 'submitQr'])->name('scan.qr');
            Route::post('/scan-qr/manual', [AnggotaScanQrController::class, 'submitManual'])->name('scan.manual');
            Route::get('/attendances', [AnggotaAttendanceController::class, 'index'])->name('attendances.index');

            // Riwayat Poin & Leaderboard (Anggota)
            Route::get('/points', [AnggotaPointController::class, 'index'])->name('points.index');
            Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard.index');

            // Badge & Notifikasi Pribadi Anggota
            Route::get('/badges', [AnggotaBadgeController::class, 'index'])->name('badges.index');
            Route::get('/notifications', [AnggotaNotificationController::class, 'index'])->name('notifications.index');
            Route::patch('/notifications/{notification}/read', [AnggotaNotificationController::class, 'markAsRead'])->name('notifications.read');
            Route::patch('/notifications/read-all', [AnggotaNotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

            // Profil Anggota
            Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
            Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        });
});
