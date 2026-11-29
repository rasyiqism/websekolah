<?php

use App\Http\Controllers\Admin\AcademicMasterController;
use App\Http\Controllers\Admin\AgendaController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DisciplineController;
use App\Http\Controllers\Admin\DownloadController;
use App\Http\Controllers\Admin\FeedbackController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\IntegrationController;
use App\Http\Controllers\Admin\LeaveRequestController;
use App\Http\Controllers\Admin\LibraryController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\PpdbAdminController;
use App\Http\Controllers\Admin\SchoolProfileController;
use App\Http\Controllers\Admin\SchoolSettingController;
use App\Http\Controllers\Admin\StudentManagementController;
use App\Http\Controllers\Admin\TeacherAttendanceController;
use App\Http\Controllers\Admin\TeacherManagementController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::prefix('admin')->name('admin.')->group(function () {
        // CMS & Web Profil (Super Admin & Operator Humas)
        Route::middleware('role:super-admin|operator')->group(function () {
            Route::resource('posts', PostController::class)->except(['show']);
            Route::post('categories', [PostController::class, 'storeCategory'])->name('categories.store');

            Route::get('banners', [BannerController::class, 'index'])->name('banners.index');
            Route::post('banners', [BannerController::class, 'store'])->name('banners.store');
            Route::patch('banners/{banner}/toggle', [BannerController::class, 'toggle'])->name('banners.toggle');
            Route::delete('banners/{banner}', [BannerController::class, 'destroy'])->name('banners.destroy');

            Route::get('galleries', [GalleryController::class, 'index'])->name('galleries.index');
            Route::post('galleries', [GalleryController::class, 'store'])->name('galleries.store');
            Route::post('galleries/{gallery}/items', [GalleryController::class, 'storeItem'])->name('galleries.items.store');
            Route::delete('galleries/items/{item}', [GalleryController::class, 'destroyItem'])->name('galleries.items.destroy');
            Route::delete('galleries/{gallery}', [GalleryController::class, 'destroy'])->name('galleries.destroy');

            Route::get('downloads', [DownloadController::class, 'index'])->name('downloads.index');
            Route::post('downloads', [DownloadController::class, 'store'])->name('downloads.store');
            Route::delete('downloads/{download}', [DownloadController::class, 'destroy'])->name('downloads.destroy');

            Route::get('feedback', [FeedbackController::class, 'index'])->name('feedback.index');
            Route::patch('feedback/{feedback}', [FeedbackController::class, 'update'])->name('feedback.update');
            Route::delete('feedback/{feedback}', [FeedbackController::class, 'destroy'])->name('feedback.destroy');

            Route::get('agendas', [AgendaController::class, 'index'])->name('agendas.index');
            Route::post('agendas', [AgendaController::class, 'storeAgenda'])->name('agendas.store');
            Route::delete('agendas/{agenda}', [AgendaController::class, 'destroyAgenda'])->name('agendas.destroy');
            Route::post('testimonials', [AgendaController::class, 'storeTestimonial'])->name('testimonials.store');
            Route::delete('testimonials/{testimonial}', [AgendaController::class, 'destroyTestimonial'])->name('testimonials.destroy');

            Route::get('profile', [SchoolProfileController::class, 'index'])->name('profile.index');
            Route::post('profile', [SchoolProfileController::class, 'update'])->name('profile.update');
        });

        // Pengaturan Identitas Sekolah, Maintenance & Manajemen User (Khusus Super Admin)
        Route::middleware('role:super-admin')->group(function () {
            Route::get('settings', [SchoolSettingController::class, 'index'])->name('settings.index');
            Route::post('settings', [SchoolSettingController::class, 'update'])->name('settings.update');
            Route::post('settings/clear-cache', [SchoolSettingController::class, 'clearCache'])->name('settings.clear-cache');
            Route::get('settings/backup', [SchoolSettingController::class, 'backupDatabase'])->name('settings.backup');

            Route::get('users', [UserController::class, 'index'])->name('users.index');
            Route::post('users', [UserController::class, 'store'])->name('users.store');
            Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
            Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        });

        // App Launcher & Integrasi Ekosistem Pemerintah
        Route::middleware('role:super-admin|operator|guru|wali-kelas')->group(function () {
            Route::get('integrations', [IntegrationController::class, 'index'])->name('integrations.index');
        });

        // Modul Akademik & SIAKAD
        Route::middleware('role:super-admin|operator')->prefix('academic')->name('academic.')->group(function () {
            Route::get('master', [AcademicMasterController::class, 'index'])->name('master');
            Route::post('years', [AcademicMasterController::class, 'storeAcademicYear'])->name('years.store');
            Route::patch('years/{academicYear}/activate', [AcademicMasterController::class, 'activateAcademicYear'])->name('years.activate');
            Route::delete('years/{academicYear}', [AcademicMasterController::class, 'destroyAcademicYear'])->name('years.destroy');

            Route::post('classes', [AcademicMasterController::class, 'storeClass'])->name('classes.store');
            Route::put('classes/{schoolClass}', [AcademicMasterController::class, 'updateClass'])->name('classes.update');
            Route::delete('classes/{schoolClass}', [AcademicMasterController::class, 'destroyClass'])->name('classes.destroy');

            Route::post('subjects', [AcademicMasterController::class, 'storeSubject'])->name('subjects.store');
            Route::put('subjects/{subject}', [AcademicMasterController::class, 'updateSubject'])->name('subjects.update');
            Route::delete('subjects/{subject}', [AcademicMasterController::class, 'destroySubject'])->name('subjects.destroy');

            Route::post('schedules', [AcademicMasterController::class, 'storeSchedule'])->name('schedules.store');
            Route::delete('schedules/{schedule}', [AcademicMasterController::class, 'destroySchedule'])->name('schedules.destroy');

            Route::post('lesson-periods', [AcademicMasterController::class, 'storeLessonPeriod'])->name('lesson-periods.store');
            Route::delete('lesson-periods/{lessonPeriod}', [AcademicMasterController::class, 'destroyLessonPeriod'])->name('lesson-periods.destroy');
            Route::post('holidays', [AcademicMasterController::class, 'storeHoliday'])->name('holidays.store');
            Route::delete('holidays/{holiday}', [AcademicMasterController::class, 'destroyHoliday'])->name('holidays.destroy');
            Route::post('weekly-holidays', [AcademicMasterController::class, 'updateWeeklyHolidays'])->name('weekly-holidays.update');

            Route::get('students', [StudentManagementController::class, 'students'])->name('students');
            Route::post('students', [StudentManagementController::class, 'storeStudent'])->name('students.store');
            Route::put('students/{student}', [StudentManagementController::class, 'updateStudent'])->name('students.update');
            Route::delete('students/{student}', [StudentManagementController::class, 'destroyStudent'])->name('students.destroy');
            Route::get('students/export', [StudentManagementController::class, 'exportStudentsCsv'])->name('students.export');
            Route::get('students/template', [StudentManagementController::class, 'downloadStudentCsvTemplate'])->name('students.template');
            Route::post('students/import', [StudentManagementController::class, 'importStudentsCsv'])->name('students.import');
            Route::post('students/bulk-assign-class', [StudentManagementController::class, 'bulkAssignClass'])->name('students.bulk-assign-class');

            Route::get('teachers', [TeacherManagementController::class, 'teachers'])->name('teachers');
            Route::post('teachers', [TeacherManagementController::class, 'storeTeacher'])->name('teachers.store');
            Route::put('teachers/{teacher}', [TeacherManagementController::class, 'updateTeacher'])->name('teachers.update');
            Route::delete('teachers/{teacher}', [TeacherManagementController::class, 'destroyTeacher'])->name('teachers.destroy');
            Route::get('teachers/template', [TeacherManagementController::class, 'downloadTeacherCsvTemplate'])->name('teachers.template');
            Route::post('teachers/import', [TeacherManagementController::class, 'importTeachersCsv'])->name('teachers.import');
        });

        // Presensi, Surat Izin & BK (Guru, Wali Kelas, Operator, Super Admin)
        Route::middleware('role:super-admin|guru|wali-kelas|operator')->prefix('academic')->name('academic.')->group(function () {
            Route::get('my-schedule', [TeacherAttendanceController::class, 'mySchedule'])->name('my-schedule');
            Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance');
            Route::post('attendance', [AttendanceController::class, 'store'])->name('attendance.store');
            Route::get('leaves', [LeaveRequestController::class, 'index'])->name('leaves');
            Route::post('teacher-leave-requests', [LeaveRequestController::class, 'storeTeacher'])->name('teacher-leave-requests.store');
            Route::patch('teacher-leave-requests/{teacherLeaveRequest}', [LeaveRequestController::class, 'reviewTeacher'])->name('teacher-leave-requests.review');
            Route::patch('leave-requests/{leaveRequest}', [LeaveRequestController::class, 'review'])->name('leave-requests.review');

            Route::get('teacher-attendance', [TeacherAttendanceController::class, 'index'])->name('teacher-attendance');
            Route::post('teacher-attendance', [TeacherAttendanceController::class, 'store'])->name('teacher-attendance.store');

            Route::get('discipline', [DisciplineController::class, 'index'])->name('discipline');
            Route::post('discipline/rules', [DisciplineController::class, 'storeRule'])->name('discipline.rules.store');
            Route::delete('discipline/rules/{rule}', [DisciplineController::class, 'destroyRule'])->name('discipline.rules.destroy');
            Route::post('discipline/records', [DisciplineController::class, 'storeRecord'])->name('discipline.records.store');
            Route::delete('discipline/records/{record}', [DisciplineController::class, 'destroyRecord'])->name('discipline.records.destroy');
        });

        // Keuangan, RAB & Laporan (Super Admin, Bendahara, Operator)
        Route::middleware('role:super-admin|bendahara|operator')->prefix('finance')->name('finance.')->group(function () {
            Route::get('/', [FinanceController::class, 'index'])->name('index');
            Route::get('export', [FinanceController::class, 'exportCsv'])->name('export');
            Route::get('report/export', [FinanceController::class, 'exportReportCsv'])->name('report.export');
            Route::post('invoices/generate', [FinanceController::class, 'generateInvoices'])->name('invoices.generate');
            Route::post('invoices/{invoice}/confirm', [FinanceController::class, 'confirmPayment'])->name('invoices.confirm');
            Route::delete('invoices/{invoice}', [FinanceController::class, 'destroyInvoice'])->name('invoices.destroy');

            Route::post('budgets', [FinanceController::class, 'storeBudgetPlan'])->name('budgets.store');
            Route::patch('budgets/{budgetPlan}/approve', [FinanceController::class, 'approveBudgetPlan'])->name('budgets.approve');
            Route::delete('budgets/{budgetPlan}', [FinanceController::class, 'destroyBudgetPlan'])->name('budgets.destroy');

            Route::post('transactions', [FinanceController::class, 'storeTransaction'])->name('transactions.store');
            Route::delete('transactions/{transaction}', [FinanceController::class, 'destroyTransaction'])->name('transactions.destroy');
        });

        // Perpustakaan Internal (Super Admin & Pustakawan)
        Route::middleware('role:super-admin|pustakawan')->prefix('library')->name('library.')->group(function () {
            Route::get('/', [LibraryController::class, 'index'])->name('index');
            Route::post('books', [LibraryController::class, 'storeBook'])->name('books.store');
            Route::put('books/{book}', [LibraryController::class, 'updateBook'])->name('books.update');
            Route::delete('books/{book}', [LibraryController::class, 'destroyBook'])->name('books.destroy');
            Route::post('loans', [LibraryController::class, 'storeLoan'])->name('loans.store');
            Route::patch('loans/{loan}/return', [LibraryController::class, 'returnLoan'])->name('loans.return');
        });

        // Panitia PPDB (Super Admin & Panitia PPDB)
        Route::middleware('role:super-admin|panitia-ppdb')->prefix('ppdb')->name('ppdb.')->group(function () {
            Route::get('waves', [PpdbAdminController::class, 'waves'])->name('waves');
            Route::post('waves', [PpdbAdminController::class, 'storeWave'])->name('waves.store');
            Route::put('waves/{wave}', [PpdbAdminController::class, 'updateWave'])->name('waves.update');
            Route::patch('waves/{wave}/toggle', [PpdbAdminController::class, 'toggleWave'])->name('waves.toggle');
            Route::delete('waves/{wave}', [PpdbAdminController::class, 'destroyWave'])->name('waves.destroy');

            Route::get('registrations', [PpdbAdminController::class, 'registrations'])->name('registrations');
            Route::get('registrations/export', [PpdbAdminController::class, 'exportCsv'])->name('registrations.export');
            Route::get('registrations/{registration}', [PpdbAdminController::class, 'show'])->name('registrations.show');
            Route::patch('registrations/{registration}/verify', [PpdbAdminController::class, 'verify'])->name('registrations.verify');
            Route::post('registrations/{registration}/enroll', [PpdbAdminController::class, 'enrollStudent'])->name('registrations.enroll');
            Route::patch('documents/{document}/verify', [PpdbAdminController::class, 'verifyDocument'])->name('documents.verify');
        });
    });
});
