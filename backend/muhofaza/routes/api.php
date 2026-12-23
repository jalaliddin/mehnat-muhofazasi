<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CertificateController;
use App\Http\Controllers\Api\CertificateSettingController;
use App\Http\Controllers\Api\CertificateTypeController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ClientOrganizationController;
use App\Http\Controllers\Api\DepartmentController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\ExamResultController;
use App\Http\Controllers\Api\ExamSessionController;
use App\Http\Controllers\Api\ExamTypeController;
use App\Http\Controllers\Api\ExamTypeQuestionBankController;
use App\Http\Controllers\Api\MonitoringController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\PeriodicExamController;
use App\Http\Controllers\Api\PositionController;
use App\Http\Controllers\Api\Public\CertificateController as PublicCertificateController;
use App\Http\Controllers\Api\Public\ExamAccessController;
use App\Http\Controllers\Api\Public\ExamSessionController as PublicExamSessionController;
use App\Http\Controllers\Api\Public\SmsCallbackController;
use App\Http\Controllers\Api\QuestionBankController;
use App\Http\Controllers\Api\QuestionController;
use App\Http\Controllers\Api\QuestionImportController;
use App\Http\Controllers\Api\RetakeController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\LeadController;
use App\Http\Controllers\Api\Public\ProctoringController;
use Illuminate\Support\Facades\Route;

// Public, token-based exam sessions (employees, no auth)
Route::prefix('public/exam-sessions')->group(function () {
    Route::get('/{token}', [PublicExamSessionController::class, 'show']);
    Route::post('/{token}/start', [PublicExamSessionController::class, 'start']);
    Route::post('/{token}/submit', [PublicExamSessionController::class, 'submit']);
    Route::put('/{token}/answer', [PublicExamSessionController::class, 'answer']);
    Route::get('/{token}/questions', [PublicExamSessionController::class, 'questions']);
    Route::post('/{token}/snapshots', [ProctoringController::class, 'snapshot'])->middleware('throttle:proctoring-snapshots');
    Route::post('/{token}/events', [ProctoringController::class, 'events'])->middleware('throttle:proctoring-events');
});

// Landing sahifadagi ariza shakli (ochiq; spamga qarshi cheklov)
Route::post('public/leads', [LeadController::class, 'store'])->middleware('throttle:10,1');

// O'quvchi ID bilan testga kiradi (cheklov kontrollerda: faqat noto'g'ri urinishlar sanaladi)
Route::post('public/exam-access', [ExamAccessController::class, 'store']);

// smsxabarnoma.uz holat webhook'i (auth yo'q, yo'lda maxfiy token)
Route::post('public/sms/callback/{token}', SmsCallbackController::class)->middleware('throttle:120,1');

// Public certificate verification (QR code), no auth
Route::prefix('public/certificates')->group(function () {
    Route::get('/{code}', [PublicCertificateController::class, 'show']);
    Route::get('/{code}/download', [PublicCertificateController::class, 'download']);
});

// Auth routes
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

// Monitoring (faqat o'qish): admin, operator va auditor.
Route::middleware(['auth:sanctum', 'deny.registrar'])->prefix('monitoring')->group(function () {
    Route::get('/active', [MonitoringController::class, 'active']);
    Route::get('/finished', [MonitoringController::class, 'finished']);
    Route::get('/exams', [MonitoringController::class, 'exams']);
    Route::get('/sessions/{id}', [MonitoringController::class, 'show']);
    Route::get('/sessions/{id}/snapshots/{snapshotId}', [MonitoringController::class, 'snapshot']);
    Route::get('/sessions/{id}/employee-photo', [MonitoringController::class, 'employeePhoto']);
});

// Ro'yxatdan o'tkazuvchiga ochiq yagona marshrutlar (auditor bu yerga kira olmaydi).
// Doira (tashkilot) controllerda OrgScope orqali tekshiriladi.
Route::middleware(['auth:sanctum', 'deny.auditor'])->group(function () {
    Route::get('/departments', [DepartmentController::class, 'index']);
    Route::get('/positions', [PositionController::class, 'index']);
    Route::post('/positions', [PositionController::class, 'store']);
    Route::get('/client-organizations', [ClientOrganizationController::class, 'index']);
    Route::post('/client-organizations', [ClientOrganizationController::class, 'store']);
    Route::get('/employees', [EmployeeController::class, 'index']);
    Route::post('/employees', [EmployeeController::class, 'store']);
    Route::match(['put', 'patch'], '/employees/{id}', [EmployeeController::class, 'update']);
    Route::get('/employees/{id}/photo', [EmployeeController::class, 'photo']);
    Route::post('/employees/{id}/photo', [EmployeeController::class, 'storePhoto']);
    Route::delete('/employees/{id}/photo', [EmployeeController::class, 'destroyPhoto']);
});

// Auditor bu guruhga kira olmaydi — u faqat monitoring/* ni ko'radi.
// Ro'yxatdan o'tkazuvchi ham — unga faqat yuqoridagi marshrutlar ochiq.
Route::middleware(['auth:sanctum', 'deny.auditor', 'deny.registrar'])->group(function () {
    // Dashboard
    Route::get('/dashboard/stats', [DashboardController::class, 'stats']);
    Route::get('/dashboard/upcoming-exams', [DashboardController::class, 'upcomingExams']);
    Route::get('/dashboard/overdue-exams', [DashboardController::class, 'overdueExams']);
    Route::get('/dashboard/upcoming-employees', [DashboardController::class, 'upcomingEmployees']);

    // Organizations (admin only for create/update/delete)
    Route::get('/organizations', [OrganizationController::class, 'index']);
    Route::get('/organizations/{id}', [OrganizationController::class, 'show']);
    Route::get('/organizations/{id}/employees', [OrganizationController::class, 'employees']);
    Route::get('/organizations/{id}/exams', [OrganizationController::class, 'exams']);
    Route::middleware('role:admin')->group(function () {
        Route::post('/organizations', [OrganizationController::class, 'store']);
        Route::put('/organizations/{id}', [OrganizationController::class, 'update']);
        Route::delete('/organizations/{id}', [OrganizationController::class, 'destroy']);
    });

    // Departments
    Route::apiResource('departments', DepartmentController::class)->except(['index']);
    Route::apiResource('client-organizations', ClientOrganizationController::class)->except(['index', 'store', 'show']);

    // Positions
    Route::apiResource('positions', PositionController::class)->except(['index', 'store']);

    // Employees
    Route::get('/employees/{id}/exam-history', [EmployeeController::class, 'examHistory']);
    Route::get('/employees/{id}/upcoming-exams', [EmployeeController::class, 'upcomingExams']);
    Route::apiResource('employees', EmployeeController::class)->except(['index', 'store', 'update']);

    // Exam Types
    Route::get('/exam-types/by-month', [ExamTypeController::class, 'byMonth']);
    Route::get('/exam-types/calendar', [ExamTypeController::class, 'calendar']);
    Route::get('/exam-types/{id}/question-banks', [ExamTypeQuestionBankController::class, 'show']);
    Route::put('/exam-types/{id}/question-banks', [ExamTypeQuestionBankController::class, 'update']);
    Route::apiResource('exam-types', ExamTypeController::class);

    // Question banks & questions (har tashkilot o'zinikini boshqaradi — doira controllerda tekshiriladi)
    Route::get('/question-banks', [QuestionBankController::class, 'index']);
    Route::get('/question-banks/{id}', [QuestionBankController::class, 'show']);
    Route::post('/question-banks', [QuestionBankController::class, 'store']);
    Route::put('/question-banks/{id}', [QuestionBankController::class, 'update']);
    Route::delete('/question-banks/{id}', [QuestionBankController::class, 'destroy']);
    Route::get('/questions', [QuestionController::class, 'index']);
    Route::get('/questions/template', [QuestionImportController::class, 'template']);
    Route::post('/questions/import', [QuestionImportController::class, 'import']);
    Route::post('/questions', [QuestionController::class, 'store']);
    Route::put('/questions/{id}', [QuestionController::class, 'update']);
    Route::delete('/questions/{id}', [QuestionController::class, 'destroy']);

    // Exam Sessions (online test links)
    Route::get('/exam-sessions', [ExamSessionController::class, 'index']);
    Route::post('/exam-sessions/generate', [ExamSessionController::class, 'generate']);
    Route::delete('/exam-sessions/{id}', [ExamSessionController::class, 'destroy']);
    Route::post('/exam-sessions/{id}/proctoring', [ExamSessionController::class, 'lowerProctoring']);

    // Certificates
    Route::get('/certificates', [CertificateController::class, 'index']);
    Route::post('/certificates/generate', [CertificateController::class, 'generate']);
    Route::get('/certificates/print', [CertificateController::class, 'print']);
    Route::put('/certificates/numbers', [CertificateController::class, 'updateNumbers']);
    Route::put('/certificates/{id}/number', [CertificateController::class, 'updateNumber']);
    Route::post('/certificates/{id}/regenerate', [CertificateController::class, 'regenerate']);
    Route::get('/certificates/{id}/download', [CertificateController::class, 'download']);
    Route::post('/certificates/{id}/signed', [CertificateController::class, 'uploadSigned']);
    Route::post('/certificates/{id}/sms', [CertificateController::class, 'sendSms']);
    Route::delete('/certificates/{id}', [CertificateController::class, 'destroy']);
    Route::get('/certificate-types', [CertificateTypeController::class, 'index']);
    Route::get('/certificate-settings', [CertificateSettingController::class, 'show']);
    Route::put('/certificate-settings', [CertificateSettingController::class, 'update']);
    Route::middleware('role:admin')->group(function () {
        Route::post('/certificate-types', [CertificateTypeController::class, 'store']);
        Route::put('/certificate-types/{id}', [CertificateTypeController::class, 'update']);
        Route::delete('/certificate-types/{id}', [CertificateTypeController::class, 'destroy']);
    });

    // Reports
    Route::prefix('reports')->group(function () {
        Route::get('employees', [ReportController::class, 'employees']);
        Route::get('exams', [ReportController::class, 'exams']);
        Route::get('organizations', [ReportController::class, 'organizations']);
        Route::get('annual-plan', [ReportController::class, 'annualPlan']);
        Route::get('export/pdf', [ReportController::class, 'exportPdf']);
    });

    // Orders
    Route::apiResource('orders', OrderController::class);

    // Periodic Exams
    Route::post('/periodic-exams/{id}/start', [PeriodicExamController::class, 'start']);
    Route::post('/periodic-exams/{id}/complete', [PeriodicExamController::class, 'complete']);
    Route::get('/periodic-exams/{id}/employees', [PeriodicExamController::class, 'examEmployees']);
    Route::apiResource('periodic-exams', PeriodicExamController::class);

    // Exam Results
    Route::get('/exam-results/unsatisfactory', [ExamResultController::class, 'unsatisfactory']);
    Route::post('/exam-results/bulk', [ExamResultController::class, 'bulk']);
    Route::apiResource('exam-results', ExamResultController::class);

    // Retakes
    Route::get('/retakes', [RetakeController::class, 'index']);
    Route::post('/retakes/{result_id}', [RetakeController::class, 'store']);
    Route::post('/retakes/{result_id}/session', [RetakeController::class, 'createSession']);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);

    // Users (admin — hamma; operator — faqat o'z tashkilotining ro'yxatdan o'tkazuvchilari)
    Route::middleware('role:admin,operator')->apiResource('users', UserController::class);
    Route::middleware('role:admin')->group(function () {
        Route::get('/leads', [LeadController::class, 'index']);
        Route::put('/leads/{id}', [LeadController::class, 'update']);
    });
});
