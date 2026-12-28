<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Admin\BundleController as AdminBundleController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CertificateTemplateController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CourseCommerceController;
use App\Http\Controllers\Admin\LearningPathController as AdminLearningPathController;
use App\Http\Controllers\Admin\PaymentVerificationController;
use App\Http\Controllers\Admin\RefundController as AdminRefundController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\TagController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserImportController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\BundleController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\CourseClassController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CoursePreviewController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnrollmentCodeController;
use App\Http\Controllers\EssayQuestionController;
use App\Http\Controllers\EssaySubmissionController;
use App\Http\Controllers\EventOrganizerController;
use App\Http\Controllers\FileControlController;
use App\Http\Controllers\GradebookController;
use App\Http\Controllers\GuideVideoController;
use App\Http\Controllers\ImageUploadController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\LearningPathController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PrivacyPolicyController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\TokenEnrollmentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', LandingPageController::class)->name('welcome');
Route::prefix('video-panduan')->name('guide-videos.')->group(function () {
    Route::get('/peserta', GuideVideoController::class)->defaults('audience', 'peserta')->name('participant');
    Route::get('/peserta/subtitle-id.vtt', [GuideVideoController::class, 'subtitles'])
        ->defaults('audience', 'peserta')->name('participant-subtitles');
    Route::middleware(['auth', 'verified', 'can:manage own courses'])->group(function () {
        Route::get('/instruktur', GuideVideoController::class)->defaults('audience', 'instruktur')->name('instructor');
        Route::get('/instruktur/subtitle-id.vtt', [GuideVideoController::class, 'subtitles'])
            ->defaults('audience', 'instruktur')->name('instructor-subtitles');
    });
    Route::middleware(['auth', 'verified', 'can:admin-only'])->group(function () {
        Route::get('/admin', GuideVideoController::class)->defaults('audience', 'admin')->name('admin');
        Route::get('/admin/subtitle-id.vtt', [GuideVideoController::class, 'subtitles'])
            ->defaults('audience', 'admin')->name('admin-subtitles');
    });
});
Route::get('/kebijakan-privasi', PrivacyPolicyController::class)->name('privacy-policy');
Route::view('/customer-service', 'support.customer-service')->name('customer-service');

Route::get('/certificates/verify/{code}', [CertificateController::class, 'verify'])->name('certificates.verify');

// Ini adalah route untuk download dari halaman verifikasi
Route::get('/certificates/download/{code}', [CertificateController::class, 'publicDownload'])->name('certificates.public-download');

/*
| Etalase kursus (katalog) — sengaja PUBLIK supaya link-nya bisa dibagikan
| dan terindeks mesin pencari. Hanya course published+catalog yang tampil,
| Outline hanya membuka judul; isi hanya tersedia untuk materi preview pilihan.
*/
Route::get('/katalog', [ShopController::class, 'index'])->name('shop.index');
Route::get('/kebijakan-refund', [ShopController::class, 'refundPolicy'])->name('shop.refund-policy');
Route::middleware('feature:bundles')->group(function () {
    Route::get('/bundles', [BundleController::class, 'index'])->name('bundles.index');
    Route::get('/bundles/{bundle}', [BundleController::class, 'show'])->name('bundles.show');
});
Route::middleware('feature:learning-paths')->group(function () {
    Route::get('/learning-paths', [LearningPathController::class, 'index'])->name('learning-paths.index');
    Route::get('/learning-paths/{learningPath}', [LearningPathController::class, 'show'])->name('learning-paths.show');
});
Route::get('/katalog/{course}', [ShopController::class, 'show'])->name('shop.show');
Route::get('/katalog/{course}/preview/{content}', [CoursePreviewController::class, 'show'])->name('shop.preview');
Route::post('/katalog/{course}/daftar-gratis', [ShopController::class, 'enrollFree'])->name('shop.enroll-free');

/*
| Pembelian kursus.
|
| Webhook Midtrans sengaja PUBLIK & tanpa CSRF (dipanggil server Midtrans,
| bukan browser). Keasliannya diverifikasi lewat signature_key — lihat
| CheckoutController::notification(). Ini satu-satunya jalur yang memberi
| akses kursus; halaman "selesai" hanya menampilkan status.
*/
Route::post('/webhooks/midtrans', [CheckoutController::class, 'notification'])->name('checkout.notification');

Route::middleware('feature:bundles')->group(function () {
    Route::get('/bundles/{bundle}/beli', [CheckoutController::class, 'chooseBundle'])->name('checkout.bundle.choose');
    Route::post('/bundles/{bundle}/beli', [CheckoutController::class, 'storeBundle'])->name('checkout.bundle.store');
    Route::post('/bundles/{bundle}/beli/kupon', [CheckoutController::class, 'applyBundleCoupon'])->name('checkout.bundle.coupon.apply');
    Route::delete('/bundles/{bundle}/beli/kupon', [CheckoutController::class, 'removeBundleCoupon'])->name('checkout.bundle.coupon.remove');
});

Route::get('/katalog/{course}/beli', [CheckoutController::class, 'choose'])->name('checkout.choose');
Route::post('/katalog/{course}/beli', [CheckoutController::class, 'store'])->name('checkout.store');
Route::post('/katalog/{course}/beli/kupon', [CheckoutController::class, 'applyCoupon'])->name('checkout.coupon.apply');
Route::delete('/katalog/{course}/beli/kupon', [CheckoutController::class, 'removeCoupon'])->name('checkout.coupon.remove');
Route::get('/pesanan', [CheckoutController::class, 'index'])->name('checkout.index');
Route::get('/pesanan/{order}', [CheckoutController::class, 'finish'])->name('checkout.finish');
Route::get('/pesanan/{order}/snap-status', [CheckoutController::class, 'snapStatus'])->name('checkout.snap-status');
Route::get('/pesanan/{order}/invoice', [CheckoutController::class, 'invoice'])->name('checkout.invoice');
Route::post('/pesanan/{order}/ganti-metode', [CheckoutController::class, 'changeMethod'])->name('checkout.change-method');
Route::post('/pesanan/{order}/batalkan', [CheckoutController::class, 'cancel'])->name('checkout.cancel');
Route::post('/pesanan/{order}/refund', [RefundController::class, 'store'])
    ->middleware('feature:refund-requests')
    ->name('refunds.store');

/*
| Verifikasi pembayaran manual — KHUSUS super-admin.
| Untuk course dengan requires_payment_verification=true: uang sudah masuk,
| akses ditahan sampai disetujui di sini.
*/
Route::middleware(['auth', 'role:super-admin'])
    ->prefix('admin/verifikasi-pembayaran')
    ->name('admin.payment-verifications.')
    ->group(function () {
        Route::get('/', [PaymentVerificationController::class, 'index'])->name('index');
        Route::get('/{order}', [PaymentVerificationController::class, 'show'])->name('show');
        Route::post('/{order}/setujui', [PaymentVerificationController::class, 'approve'])->name('approve');
        Route::post('/{order}/tolak', [PaymentVerificationController::class, 'reject'])->name('reject');
    });

Route::middleware(['auth', 'permission:manage coupons'])
    ->prefix('admin/coupons')
    ->name('admin.coupons.')
    ->group(function () {
        Route::patch('/checkout', [CouponController::class, 'updateCheckout'])->name('checkout.update');
        Route::get('/', [CouponController::class, 'index'])->name('index');
        Route::get('/create', [CouponController::class, 'create'])->name('create');
        Route::post('/', [CouponController::class, 'store'])->name('store');
        Route::get('/{coupon}/edit', [CouponController::class, 'edit'])->name('edit');
        Route::put('/{coupon}', [CouponController::class, 'update'])->name('update');
        Route::delete('/{coupon}', [CouponController::class, 'destroy'])->name('destroy');
    });

Route::middleware(['auth', 'permission:manage course commerce'])
    ->prefix('admin/course-commerce')
    ->name('admin.course-commerce.')
    ->group(function () {
        Route::get('/', [CourseCommerceController::class, 'index'])->name('index');
        Route::get('/{course}/edit', [CourseCommerceController::class, 'edit'])->name('edit');
        Route::put('/{course}', [CourseCommerceController::class, 'update'])->name('update');
    });

Route::middleware(['auth', 'permission:manage bundles'])
    ->prefix('admin/bundles')
    ->name('admin.bundles.')
    ->group(function () {
        Route::patch('/availability', [AdminBundleController::class, 'updateAvailability'])->name('availability.update');
        Route::get('/course-options', [AdminBundleController::class, 'courseOptions'])->name('course-options');
        Route::get('/', [AdminBundleController::class, 'index'])->name('index');
        Route::get('/create', [AdminBundleController::class, 'create'])->name('create');
        Route::post('/', [AdminBundleController::class, 'store'])->name('store');
        Route::get('/{bundle}/edit', [AdminBundleController::class, 'edit'])->name('edit');
        Route::put('/{bundle}', [AdminBundleController::class, 'update'])->name('update');
        Route::delete('/{bundle}', [AdminBundleController::class, 'destroy'])->name('destroy');
    });

Route::middleware(['auth', 'permission:manage learning paths'])
    ->prefix('admin/learning-paths')
    ->name('admin.learning-paths.')
    ->group(function () {
        Route::patch('/availability', [AdminLearningPathController::class, 'updateAvailability'])->name('availability.update');
        Route::get('/course-options', [AdminLearningPathController::class, 'courseOptions'])->name('course-options');
        Route::get('/', [AdminLearningPathController::class, 'index'])->name('index');
        Route::get('/create', [AdminLearningPathController::class, 'create'])->name('create');
        Route::post('/', [AdminLearningPathController::class, 'store'])->name('store');
        Route::get('/{learningPath}/edit', [AdminLearningPathController::class, 'edit'])->name('edit');
        Route::put('/{learningPath}', [AdminLearningPathController::class, 'update'])->name('update');
        Route::delete('/{learningPath}', [AdminLearningPathController::class, 'destroy'])->name('destroy');
    });

Route::middleware(['auth', 'role:super-admin'])
    ->prefix('admin/refund')
    ->name('admin.refunds.')
    ->group(function () {
        Route::get('/', [AdminRefundController::class, 'index'])->name('index');
        Route::patch('/pengaturan', [AdminRefundController::class, 'updateSettings'])->name('settings.update');
        Route::get('/{refund}', [AdminRefundController::class, 'show'])->name('show');
        Route::post('/{refund}/setujui', [AdminRefundController::class, 'approve'])->name('approve');
        Route::post('/{refund}/tolak', [AdminRefundController::class, 'reject'])->name('reject');
        Route::post('/{refund}/coba-lagi', [AdminRefundController::class, 'retry'])->name('retry');
        Route::post('/{refund}/selesaikan-manual', [AdminRefundController::class, 'completeManual'])->name('complete-manual');
        Route::post('/{refund}/rekonsiliasi', [AdminRefundController::class, 'reconcile'])->name('reconcile');
    });

Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Kredensial Sertifikat
    Route::get('/certificate/{code}', [CertificateController::class, 'show'])->name('certificate.show');

    // Upload image teks editor
    Route::post('/images/upload', [ImageUploadController::class, 'store'])
        ->name('images.upload')
        ->middleware('permission:upload files');

    // File Control routes
    Route::get('/file-control', [FileControlController::class, 'index'])
        ->name('file-control.index')
        ->middleware('permission:view files');
    Route::post('/file-control/upload', [FileControlController::class, 'upload'])
        ->name('file-control.upload')
        ->middleware('permission:upload files');
    Route::post('/file-control/delete', [FileControlController::class, 'delete'])
        ->name('file-control.delete')
        ->middleware('permission:delete files');
    Route::get('/file-control/files', [FileControlController::class, 'getFiles'])
        ->name('file-control.files')
        ->middleware('permission:view files');

    // Activity Logs
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])
        ->name('activity-logs.index')
        ->middleware('permission:view activity logs');
    Route::get('/activity-logs/{id}', [ActivityLogController::class, 'show'])
        ->name('activity-logs.show')
        ->middleware('permission:view activity logs');
    Route::post('/activity-logs/clear', [ActivityLogController::class, 'clear'])
        ->name('activity-logs.clear')
        ->middleware('permission:clear activity logs');
    Route::get('/activity-logs/export', [ActivityLogController::class, 'export'])
        ->name('activity-logs.export')
        ->middleware('permission:export activity logs');

    // Attendance Management
    // IMPORTANT: Specific routes BEFORE generic routes to avoid conflicts
    Route::get('/attendance/content/{content}/export', [AttendanceController::class, 'export'])
        ->name('attendance.export')
        ->middleware('permission:export attendance');
    Route::get('/attendance/content/{content}', [AttendanceController::class, 'index'])
        ->name('attendance.index')
        ->middleware('permission:view attendance');
    Route::post('/attendance/content/{content}/mark', [AttendanceController::class, 'mark'])
        ->name('attendance.mark')
        ->middleware('permission:mark attendance');
    Route::post('/attendance/content/{content}/bulk-mark', [AttendanceController::class, 'bulkMark'])
        ->name('attendance.bulk-mark')
        ->middleware('permission:bulk mark attendance');
    Route::put('/attendance/record/{attendance}', [AttendanceController::class, 'update'])
        ->name('attendance.update')
        ->middleware('permission:update attendance');
    Route::delete('/attendance/record/{attendance}', [AttendanceController::class, 'destroy'])
        ->name('attendance.destroy')
        ->middleware('permission:delete attendance');
    Route::get('/course/{course}/attendance-report', [AttendanceController::class, 'courseReport'])
        ->name('attendance.course-report')
        ->middleware('permission:view attendance reports');

    // Profile Pengguna
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/email-preferences', [ProfileController::class, 'updateEmailPreferences'])
        ->name('profile.email-preferences.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/avpn-verification/request', [ProfileController::class, 'requestAvpnVerification'])
        ->name('profile.avpn.request');

    // DUPLICATION ROUTES
    Route::post('/courses/{course}/duplicate', [CourseController::class, 'duplicate'])
        ->name('courses.duplicate')
        ->middleware('permission:duplicate courses');
    Route::post('/courses/{course}/lessons/{lesson}/duplicate', [LessonController::class, 'duplicate'])
        ->name('lessons.duplicate')
        ->middleware('permission:duplicate lessons');
    Route::post('/lessons/{lesson}/contents/{content}/duplicate', [ContentController::class, 'duplicate'])
        ->name('contents.duplicate')
        ->middleware('permission:duplicate contents');

    // ✅ PERBAIKAN: Mengubah URL rute AJAX agar tidak konflik
    Route::get('/ajax/quizzes/get-full-quiz-form-partial', fn () => view('quizzes.partials.full-quiz-form')->render())->name('quiz-full-form-partial');
    Route::get('/ajax/quizzes/get-question-form-partial', fn (Illuminate\Http\Request $request) => view('quizzes.partials.question-form-fields', ['question_loop_index' => $request->query('index'), 'question' => null])->render())->name('quiz-question-partial');

    // Pengumuman
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [AnnouncementController::class, 'indexForUser'])->name('index');
        Route::get('/api/for-user', [AnnouncementController::class, 'getForUser'])->name('api.for-user');
        Route::post('/mark-as-read/{announcement}', [AnnouncementController::class, 'markAsRead'])->name('mark-as-read');
        Route::post('/mark-all-as-read', [AnnouncementController::class, 'markAllAsRead'])->name('mark-all-as-read');
        Route::get('/unread-count', [AnnouncementController::class, 'getUnreadCount'])->name('unread-count');
    });

    // Rute untuk Riwayat Pengumuman
    Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show'])->name('announcements.show');

    // Kursus, Pelajaran, dan Konten
    Route::get('/courses', [CourseController::class, 'index'])
        ->name('courses.index')
        ->middleware(['permission:view courses|manage all courses', 'throttle:30,1']);
    Route::resource('courses', CourseController::class)
        ->except(['index'])
        ->middleware('permission:view courses|manage all courses');
    Route::post('/courses/{course}/enroll', [CourseController::class, 'enrollParticipant'])->name('courses.enroll')->middleware('permission:add class participants');
    Route::delete('/courses/{course}/unenroll-mass', [CourseController::class, 'unenrollParticipants'])->name('courses.unenroll_mass')->middleware('permission:remove class participants');
    Route::get('/courses/{course}/participants/search', [CourseController::class, 'searchParticipants'])->name('courses.participants.search');
    Route::post('/courses/{course}/add-instructor', [CourseController::class, 'addInstructor'])->name('courses.addInstructor')->middleware('permission:assign instructors');
    Route::delete('/courses/{course}/remove-instructor', [CourseController::class, 'removeInstructor'])->name('courses.removeInstructor')->middleware('permission:assign instructors');

    // Course Token Management
    Route::get('/courses/{course}/tokens', [CourseController::class, 'tokens'])->name('courses.tokens')->middleware('permission:manage course tokens');
    Route::post('/courses/{course}/token/generate', [CourseController::class, 'generateToken'])->name('courses.token.generate')->middleware('permission:manage course tokens');
    Route::post('/courses/{course}/token/regenerate', [CourseController::class, 'regenerateToken'])->name('courses.token.regenerate')->middleware('permission:manage course tokens');
    Route::post('/courses/{course}/token/toggle', [CourseController::class, 'toggleToken'])->name('courses.token.toggle')->middleware('permission:manage course tokens');

    // Enrollment Codes (kode pribadi sekali-pakai) — sistem baru
    Route::get('/courses/{course}/enrollment-codes', [EnrollmentCodeController::class, 'index'])->name('courses.enrollment-codes')->middleware('permission:manage course tokens');
    Route::post('/courses/{course}/enrollment-codes', [EnrollmentCodeController::class, 'store'])->name('courses.enrollment-codes.store')->middleware('permission:manage course tokens');
    Route::post('/courses/{course}/enrollment-codes/{code}/revoke', [EnrollmentCodeController::class, 'revoke'])->name('courses.enrollment-codes.revoke')->middleware('permission:manage course tokens');
    Route::delete('/courses/{course}/enrollment-codes/{code}', [EnrollmentCodeController::class, 'destroy'])->name('courses.enrollment-codes.destroy')->middleware('permission:manage course tokens');

    Route::get('/courses/{course}/progress', [CourseController::class, 'showProgress'])->name('courses.progress');
    Route::get('/courses/{course}/progress/pdf', [CourseController::class, 'downloadProgressPdf'])->name('courses.progress.pdf');
    Route::get('/courses/{course}/participant/{user}/progress', [CourseController::class, 'showParticipantProgress'])->name('courses.participant.progress');

    Route::resource('courses.lessons', LessonController::class)->except(['index', 'show'])->middleware('permission:manage own courses');
    Route::post('lessons/update-order', [LessonController::class, 'updateOrder'])->name('lessons.update_order')->middleware('permission:update lessons');
    Route::post('contents/update-order', [ContentController::class, 'updateOrder'])->name('contents.update_order')->middleware('permission:update contents');
    Route::resource('lessons.contents', ContentController::class)->except(['index', 'show'])->middleware('permission:manage own courses');
    Route::get('/contents/{content}', [ContentController::class, 'show'])->name('contents.show');
    Route::post('lessons/{lesson}/complete', [ProgressController::class, 'markLessonAsCompleted'])->name('lessons.complete');

    // Kuis & Esai
    // IMPORTANT: Specific routes must come BEFORE dynamic routes with parameters
    Route::get('/quizzes', [QuizController::class, 'index'])->name('quizzes.index')->middleware('permission:view quizzes');
    Route::get('/quizzes/download-template', [QuizController::class, 'downloadTemplate'])->name('quizzes.download-template');
    Route::get('/quizzes/import/form', [QuizController::class, 'showImport'])->name('quizzes.import-form')->middleware('permission:manage own courses');
    Route::post('/quizzes/import', [QuizController::class, 'import'])->name('quizzes.import')->middleware('permission:manage own courses');

    // Dynamic routes with parameters come AFTER specific routes
    Route::get('/quizzes/{quiz}', [QuizController::class, 'show'])->name('quizzes.show');
    Route::get('/quizzes/{quiz}/start', [QuizController::class, 'start'])->name('quizzes.start');
    Route::post('/quizzes/{quiz}/start', [QuizController::class, 'startAttempt'])->name('quizzes.start_attempt');
    Route::post('/quizzes/{quiz}/attempts/{attempt}/save-progress', [QuizController::class, 'saveProgress'])
        ->name('quizzes.save_progress')
        ->middleware('auth');
    Route::get('/quizzes/{quiz}/attempts/{attempt}/check-time', [QuizController::class, 'checkTimeRemaining'])
        ->name('quizzes.check_time')
        ->middleware('auth');
    Route::post('/quizzes/{quiz}/attempt/{attempt}/submit', [QuizController::class, 'submitAttempt'])->name('quizzes.submit_attempt');
    Route::get('/quizzes/{quiz}/attempt/{attempt}/result', [QuizController::class, 'showResult'])->name('quizzes.result');
    Route::get('/quizzes/{quiz}/leaderboard', [QuizController::class, 'leaderboard'])->name('quizzes.leaderboard');

    Route::post('/essays/{content}/submit', [EssaySubmissionController::class, 'store'])->name('essays.store');
    Route::post('/essays/{content}/autosave', [EssaySubmissionController::class, 'autosave'])->name('essays.autosave');
    Route::get('/essays/{content}/drafts', [EssaySubmissionController::class, 'getDrafts'])->name('essays.get_drafts');

    // Studi Kasus (case_study)
    Route::post('/case-studies/{content}/submit', [App\Http\Controllers\CaseStudyController::class, 'store'])->name('case-studies.store');
    Route::post('/case-studies/{content}/autosave', [App\Http\Controllers\CaseStudyController::class, 'autosave'])->name('case-studies.autosave');
    Route::get('/case-studies/{content}/download', [App\Http\Controllers\CaseStudyController::class, 'download'])->name('case-studies.download');
    Route::get('/case-studies/{content}/submissions/{submission}/download', [App\Http\Controllers\CaseStudyController::class, 'download'])->name('case-studies.download-submission');

    // Pengumpulan tugas dokumen oleh peserta (konten tipe 'document')
    Route::post('/document-submissions/{content}/upload', [App\Http\Controllers\DocumentSubmissionController::class, 'upload'])->name('document-submissions.upload');
    Route::delete('/document-submissions/{content}/file', [App\Http\Controllers\DocumentSubmissionController::class, 'removeFile'])->name('document-submissions.remove-file');
    Route::post('/document-submissions/{content}/submit', [App\Http\Controllers\DocumentSubmissionController::class, 'submit'])->name('document-submissions.submit');
    Route::get('/document-submissions/{content}/{submission}/download', [App\Http\Controllers\DocumentSubmissionController::class, 'download'])->name('document-submissions.download');

    // Feedback (form survei, tanpa penilaian)
    Route::post('/feedback/{content}/submit', [App\Http\Controllers\FeedbackController::class, 'store'])->name('feedback.store');

    Route::post('/contents/{content}/essay-questions', [EssayQuestionController::class, 'store'])
        ->name('essay.questions.store')
        ->middleware('permission:manage essay questions');

    Route::delete('/essay-questions/{question}', [EssayQuestionController::class, 'destroy'])
        ->name('essay.questions.destroy')
        ->middleware('permission:manage essay questions');

    Route::put('/contents/{content}/essay-questions/order', [EssayQuestionController::class, 'updateOrder'])
        ->name('essay.questions.update-order')
        ->middleware('permission:manage essay questions');

    Route::put('/essay-questions/{question}', [EssayQuestionController::class, 'update'])
        ->name('essay.questions.update')
        ->middleware('permission:manage essay questions');

    // Route untuk Forum Diskusi
    Route::get('/discussions/manage', [App\Http\Controllers\DiscussionController::class, 'chooseCourse'])
        ->name('discussions.choose-course')
        ->middleware('permission:view discussions');
    Route::get('/courses/{course}/discussions', [App\Http\Controllers\DiscussionController::class, 'index'])->name('courses.discussions.index')->middleware('permission:view discussions');
    Route::post('/contents/{content}/discussions', [App\Http\Controllers\DiscussionController::class, 'store'])->name('discussions.store')->middleware('permission:create discussions');
    Route::post('/discussions/{discussion}/replies', [App\Http\Controllers\DiscussionController::class, 'storeReply'])->name('discussions.replies.store')->middleware('permission:reply discussions');

    // Route Assign EO
    Route::post('/courses/{course}/add-eo', [CourseController::class, 'addEventOrganizer'])->name('courses.addEo')->middleware('permission:assign event organizers');
    Route::delete('/courses/{course}/remove-eo', [CourseController::class, 'removeEventOrganizer'])->name('courses.removeEo')->middleware('permission:assign event organizers');

    // Token Enrollment routes
    Route::post('/enroll', [TokenEnrollmentController::class, 'enroll'])
        ->name('enroll')
        ->middleware('permission:enroll courses');
    Route::post('/enroll/course', [TokenEnrollmentController::class, 'enrollCourse'])
        ->name('enroll.course')
        ->middleware('permission:enroll courses');
    Route::post('/enroll/class', [TokenEnrollmentController::class, 'enrollClass'])
        ->name('enroll.class')
        ->middleware('permission:enroll courses');

    // Course Class routes
    Route::get('/courses/{course}/periods', [CourseClassController::class, 'index'])
        ->name('course-periods.index')
        ->middleware('permission:view classes');
    Route::get('/courses/{course}/periods/create', [CourseClassController::class, 'create'])
        ->name('course-periods.create')
        ->middleware('permission:create classes');
    Route::post('/courses/{course}/periods', [CourseClassController::class, 'store'])
        ->name('course-periods.store')
        ->middleware('permission:create classes');
    Route::get('/courses/{course}/periods/{period}', [CourseClassController::class, 'show'])
        ->name('course-periods.show')
        ->middleware('permission:view classes');
    Route::get('/courses/{course}/periods/{period}/edit', [CourseClassController::class, 'edit'])
        ->name('course-periods.edit')
        ->middleware('permission:update classes');
    Route::put('/courses/{course}/periods/{period}', [CourseClassController::class, 'update'])
        ->name('course-periods.update')
        ->middleware('permission:update classes');
    Route::delete('/courses/{course}/periods/{period}', [CourseClassController::class, 'destroy'])
        ->name('course-periods.destroy')
        ->middleware('permission:delete classes');
    Route::post('/courses/{course}/periods/{period}/duplicate', [CourseClassController::class, 'duplicate'])
        ->name('course-periods.duplicate')
        ->middleware('permission:duplicate classes');

    // Class management routes
    Route::get('/courses/{course}/periods/{period}/manage', [CourseClassController::class, 'manage'])
        ->name('course-periods.manage')
        ->middleware('permission:update classes');
    Route::post('/courses/{course}/periods/{period}/instructors', [CourseClassController::class, 'addInstructor'])
        ->name('course-periods.add-instructor')
        ->middleware('permission:assign class instructors');
    Route::delete('/courses/{course}/periods/{period}/instructors/{user}', [CourseClassController::class, 'removeInstructor'])
        ->name('course-periods.remove-instructor')
        ->middleware('permission:remove class instructors');
    Route::post('/courses/{course}/periods/{period}/participants', [CourseClassController::class, 'addParticipant'])
        ->name('course-periods.add-participant')
        ->middleware('permission:add class participants');
    Route::delete('/courses/{course}/periods/{period}/participants/{user}', [CourseClassController::class, 'removeParticipant'])
        ->name('course-periods.remove-participant')
        ->middleware('permission:remove class participants');
    Route::delete('/courses/{course}/periods/{period}/participants', [CourseClassController::class, 'bulkRemoveParticipants'])
        ->name('course-periods.bulk-remove-participants')
        ->middleware('permission:remove class participants');
    Route::post('/courses/{course}/periods/{period}/enroll', [CourseClassController::class, 'enroll'])
        ->name('course-periods.enroll')
        ->middleware('permission:enroll class participants');

    // Class Token Management
    Route::post('/courses/{course}/periods/{period}/token/generate', [CourseClassController::class, 'generateToken'])->name('course-periods.token.generate')->middleware('permission:manage class tokens');
    Route::post('/courses/{course}/periods/{period}/token/regenerate', [CourseClassController::class, 'regenerateToken'])->name('course-periods.token.regenerate')->middleware('permission:manage class tokens');
    Route::post('/courses/{course}/periods/{period}/token/toggle', [CourseClassController::class, 'toggleToken'])->name('course-periods.token.toggle')->middleware('permission:manage class tokens');

    // ============================================================================
    // 🔥 UPDATED CHAT ROUTES - Layout Terpadu dengan Sidebar + Main Chat Area
    // ============================================================================

    // Main chat interface - unified layout (index dengan sidebar + chat area)
    Route::get('/chat', [App\Http\Controllers\Api\ChatController::class, 'webIndex'])
        ->name('chat.index');

    // Individual chat view - AJAX endpoint untuk load chat ke main area
    Route::get('/chat/{chat}', [App\Http\Controllers\Api\ChatController::class, 'webShow'])
        ->name('chat.show');

    // Chat search endpoint untuk search functionality di sidebar
    Route::get('/chat/search', [App\Http\Controllers\Api\ChatController::class, 'search'])
        ->name('chat.search');

    // Message routes - untuk send/receive messages
    Route::post('/chats/{chat}/messages', [MessageController::class, 'store'])
        ->name('messages.store');

    Route::post('/chats/{chat}/typing', [MessageController::class, 'UserTyping'])
        ->name('messages.UserTyping');

    // Chat API routes untuk WEB interface (JSON responses) - tetap menggunakan force.json middleware
    Route::middleware('force.json')->group(function () {
        Route::post('/chats', [App\Http\Controllers\Api\ChatController::class, 'store'])
            ->name('chats.store');

        Route::get('/users/available', [App\Http\Controllers\Api\ChatController::class, 'availableUsers'])
            ->name('chats.users');

        Route::get('/course-classes/available', [App\Http\Controllers\Api\ChatController::class, 'availableCourseClasses'])
            ->name('chats.periods');

        // Chat participants management
        Route::post('/chats/{chat}/participants', [App\Http\Controllers\Api\ChatController::class, 'addParticipants'])
            ->name('chats.participants.add');
        Route::delete('/chats/{chat}/participants/{user}', [App\Http\Controllers\Api\ChatController::class, 'removeParticipant'])
            ->name('chats.participants.remove');
    });

    // ============================================================================
    // END CHAT ROUTES
    // ============================================================================

    // Export PDF
    Route::get('/courses/{course}/export-progress-pdf', [ProgressController::class, 'exportCourseProgressPdf'])
        ->name('courses.exportProgressPdf')
        ->middleware('permission:generate reports');

    // Export Participants (async via queue)
    Route::post('/courses/{course}/export-participants', [CourseController::class, 'exportParticipants'])
        ->name('courses.export.participants')
        ->middleware('permission:view progress reports|manage own courses');

    Route::get('/courses/{course}/participants/count', [CourseController::class, 'participantsCount'])
        ->name('courses.participants.count')
        ->middleware('permission:view progress reports|manage own courses');

    // Export Notifications (polled by frontend toast) — must be before {export} wildcard
    Route::get('/exports/notifications/pending', [\App\Http\Controllers\ExportHistoryController::class, 'pendingNotifications'])
        ->name('exports.notifications.pending');

    // Export History Download
    Route::get('/exports/{export}/download', [\App\Http\Controllers\ExportHistoryController::class, 'download'])
        ->name('exports.download');

    // Participant: My Scores page (per course)
    Route::get('/courses/{course}/my-scores', [ProgressController::class, 'myScores'])
        ->name('courses.my-scores');

    // Course Scores (Admin/Instruktur/EO) - view-only participant scores per course
    Route::get('/courses/{course}/scores', [CourseController::class, 'showScores'])
        ->name('courses.scores')
        ->middleware('permission:view progress reports');

    // Prasyarat
    Route::post('/contents/{content}/complete-and-continue', [ContentController::class, 'completeAndContinue'])->name('contents.complete_and_continue')->middleware('auth');

    // Grup Route untuk Admin, Instruktur, dan EO
    Route::middleware(['permission:manage users|manage roles|view certificate templates|create certificate templates|update certificate templates|delete certificate templates|duplicate certificate templates|preview certificate templates|view activity logs|view announcements|view certificate analytics|view certificate management|manage course taxonomy'])->prefix('admin')->name('admin.')->group(function () {
        // Add explicit permission middleware so these can be opened to admin-like roles later safely
        Route::resource('roles', RoleController::class)->except(['show'])->middleware('permission:manage roles');

        // Participants
        Route::get('/participants', [\App\Http\Controllers\Admin\ParticipantController::class, 'index'])->name('participants.index')->middleware('permission:manage users');
        Route::get('/participants/analytics', [\App\Http\Controllers\Admin\ParticipantController::class, 'analytics'])->name('participants.analytics')->middleware('permission:manage users');
        Route::post('/participants/avpn/sync-legacy', [\App\Http\Controllers\Admin\ParticipantController::class, 'syncLegacyAvpnParticipants'])->name('participants.avpn.sync-legacy')->middleware('permission:manage users');
        Route::post('/participants/avpn/batch-approve', [\App\Http\Controllers\Admin\ParticipantController::class, 'batchApproveAvpn'])->name('participants.avpn.batch-approve')->middleware('permission:manage users');
        Route::post('/participants/avpn/batch-reject', [\App\Http\Controllers\Admin\ParticipantController::class, 'batchRejectAvpn'])->name('participants.avpn.batch-reject')->middleware('permission:manage users');
        Route::get('/participants/{user}', [\App\Http\Controllers\Admin\ParticipantController::class, 'show'])->name('participants.show')->middleware('permission:manage users');
        Route::post('/participants/{user}/access/force', [\App\Http\Controllers\Admin\ParticipantController::class, 'forceAccess'])->name('participants.access.force')->middleware('permission:manage users');
        Route::post('/participants/{user}/avpn/approve', [\App\Http\Controllers\Admin\ParticipantController::class, 'approveAvpn'])->name('participants.avpn.approve')->middleware('permission:manage users');
        Route::post('/participants/{user}/avpn/reject', [\App\Http\Controllers\Admin\ParticipantController::class, 'rejectAvpn'])->name('participants.avpn.reject')->middleware('permission:manage users');

        // Sertifikat
        Route::get('certificate-templates/create/enhanced', [CertificateTemplateController::class, 'createEnhanced'])->name('certificate-templates.create-enhanced')->middleware('permission:create certificate templates');
        Route::get('certificate-templates/create/advanced', [CertificateTemplateController::class, 'createAdvanced'])->name('certificate-templates.create-advanced')->middleware('permission:create certificate templates');
        Route::get('certificate-templates/{certificateTemplate}/edit/enhanced', [CertificateTemplateController::class, 'editEnhanced'])->name('certificate-templates.edit-enhanced')->middleware('permission:update certificate templates');
        Route::get('certificate-templates/{certificateTemplate}/edit/advanced', [CertificateTemplateController::class, 'editAdvanced'])->name('certificate-templates.edit-advanced')->middleware('permission:update certificate templates');
        Route::get('certificate-templates/{certificateTemplate}/preview', [CertificateTemplateController::class, 'preview'])->name('certificate-templates.preview')->middleware('permission:preview certificate templates');
        Route::post('certificate-templates/{certificateTemplate}/preview', [CertificateTemplateController::class, 'generatePreview'])->name('certificate-templates.generate-preview')->middleware('permission:preview certificate templates');
        Route::post('certificate-templates/{certificateTemplate}/duplicate', [CertificateTemplateController::class, 'duplicate'])->name('certificate-templates.duplicate')->middleware('permission:duplicate certificate templates');
        Route::resource('certificate-templates', CertificateTemplateController::class)->only(['index', 'show'])->middleware('permission:view certificate templates');
        Route::resource('certificate-templates', CertificateTemplateController::class)->only(['create', 'store'])->middleware('permission:create certificate templates');
        Route::resource('certificate-templates', CertificateTemplateController::class)->only(['edit', 'update'])->middleware('permission:update certificate templates');
        Route::resource('certificate-templates', CertificateTemplateController::class)->only(['destroy'])->middleware('permission:delete certificate templates');

        // Tools (Admin Utilities)
        Route::get('/tools', [\App\Http\Controllers\Admin\ToolsController::class, 'index'])
            ->name('tools.index')
            ->middleware('permission:manage users|manage roles');
        Route::post('/tools/permissions/refresh', [\App\Http\Controllers\Admin\ToolsController::class, 'refreshPermissionCache'])
            ->name('tools.permissions.refresh')
            ->middleware('permission:manage users|manage roles');
        Route::get('/tools/roles/export', [\App\Http\Controllers\Admin\ToolsController::class, 'exportRoleMatrix'])
            ->name('tools.roles.export')
            ->middleware('permission:manage users|manage roles');

        // [BARU] Route untuk Manajemen Pengumuman (use admin controller)

        // [PERBAIKAN] Mendefinisikan rute pengguna secara eksplisit (avoid duplicating resource routes)
        Route::get('/users', [UserController::class, 'index'])->name('users.index')->middleware('permission:manage users');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create')->middleware('permission:manage users');
        Route::post('/users', [UserController::class, 'store'])->name('users.store')->middleware('permission:manage users');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit')->middleware('permission:manage users');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update')->middleware('permission:manage users');
        Route::get('/users/{user}/reset-password', [UserController::class, 'resetPasswordForm'])->name('users.reset-password-form')->middleware('permission:manage users');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password')->middleware('permission:manage users');
        Route::post('/users/{user}/verify-email', [UserController::class, 'verifyEmail'])
            ->name('users.verify-email')
            ->middleware(['permission:manage users', 'can:super-admin-only']);
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy')->middleware('permission:manage users');

        // Bulk Import User
        Route::get('/users/import', [UserImportController::class, 'show'])->name('users.import.show');
        Route::post('/users/import', [UserImportController::class, 'store'])->name('users.import.store');
        Route::get('/users/import/template', [UserImportController::class, 'downloadTemplate'])->name('users.import.template');

        // Pengumuman
        Route::resource('announcements', AdminAnnouncementController::class)->middleware('permission:view announcements|create announcements|update announcements|delete announcements|publish announcements');
        Route::patch('announcements/{announcement}/toggle-status', [AdminAnnouncementController::class, 'toggleStatus'])
            ->name('announcements.toggle-status')
            ->middleware('permission:publish announcements|update announcements');

        Route::resource('categories', CategoryController::class)
            ->except(['show'])
            ->middleware('permission:manage course taxonomy');
        Route::resource('tags', TagController::class)
            ->except(['show'])
            ->middleware('permission:manage course taxonomy');

        // Automatic Grading Completion
        Route::get('/auto-grade', [\App\Http\Controllers\Admin\AutoGradeController::class, 'index'])->name('auto-grade.index')->middleware('permission:grade essays|grade quizzes');
        Route::post('/auto-grade/complete', [\App\Http\Controllers\Admin\AutoGradeController::class, 'processAutoGrade'])->name('auto-grade.complete')->middleware('permission:grade essays|grade quizzes');
        Route::post('/auto-grade/complete-all', [\App\Http\Controllers\Admin\AutoGradeController::class, 'processAutoGradeAll'])->name('auto-grade.complete-all')->middleware('permission:grade essays|grade quizzes');

        // Force Complete (mark all contents completed)
        Route::get('/force-complete', [\App\Http\Controllers\Admin\ForceCompleteController::class, 'index'])->name('force-complete.index');
        Route::post('/force-complete/complete', [\App\Http\Controllers\Admin\ForceCompleteController::class, 'processForceComplete'])->name('force-complete.complete');
        Route::post('/force-complete/complete-all', [\App\Http\Controllers\Admin\ForceCompleteController::class, 'processForceCompleteAll'])->name('force-complete.complete-all');
        Route::post('/force-complete/bulk', [\App\Http\Controllers\Admin\ForceCompleteController::class, 'bulkForceComplete'])->name('force-complete.bulk');
        Route::post('/force-complete/bulk-certificates', [\App\Http\Controllers\Admin\ForceCompleteController::class, 'bulkGenerateCertificates'])->name('force-complete.bulk-certificates');
    });

    // Route untuk Gradebook
    // GET index terbuka untuk pengguna yang berhak lihat progres (policy di controller),
    // sedangkan aksi grading tetap dibatasi dengan permission 'grade quizzes'.
    Route::get('/courses/{course}/gradebook', [GradebookController::class, 'index'])->name('courses.gradebook');
    Route::middleware(['permission:grade quizzes'])->group(function () {
        Route::get('/courses/{course}/gradebook/essays/user/{user}', [GradebookController::class, 'showUserEssays'])->name('gradebook.user_essays');
        Route::post('/essay-submissions/{submission}/grade', [GradebookController::class, 'storeEssayGrade'])->name('gradebook.storeEssayGrade');
        Route::post('/courses/{course}/participant/{user}/feedback', [GradebookController::class, 'storeFeedback'])->name('gradebook.storeFeedback');

        Route::post('/essay-submissions/{submission}/grade-multi', [GradebookController::class, 'storeMultiQuestionGrade'])
            ->name('gradebook.store-multi-grade');

        // ✅ TAMBAHAN: Route untuk overall grading (dengan scoring)
        Route::post('/essay-submissions/{submission}/grade-overall', [GradebookController::class, 'storeOverallGrade'])
            ->name('gradebook.store-overall-grade');

        // ✅ TAMBAHAN: Route untuk overall feedback (tanpa scoring)
        Route::post('/essay-submissions/{submission}/feedback-overall', [GradebookController::class, 'storeOverallFeedback'])
            ->name('gradebook.store-overall-feedback');

        Route::get('/essay-submissions/{submission}/detail', [GradebookController::class, 'showEssayDetail'])
            ->name('gradebook.essay-detail');

        Route::post('/essay-submissions/{submission}/grade-overall', [GradebookController::class, 'storeOverallGrade'])
            ->name('gradebook.store-overall-grade');
        Route::post('/essay-submissions/{submission}/feedback-overall', [GradebookController::class, 'storeOverallFeedback'])
            ->name('gradebook.store-overall-feedback');

        Route::post('/essay-submissions/{submission}/feedback-only', [GradebookController::class, 'storeEssayFeedbackOnly'])
            ->name('gradebook.storeEssayFeedbackOnly');

        // Penilaian Studi Kasus (case_study)
        Route::get('/case-studies/{content}/submissions', [App\Http\Controllers\CaseStudyController::class, 'submissions'])
            ->name('case-studies.submissions');
        Route::get('/case-studies/{content}/submissions/{submission}/review', [App\Http\Controllers\CaseStudyController::class, 'review'])
            ->name('case-studies.review');
        Route::post('/case-studies/{content}/submissions/{submission}/grade', [App\Http\Controllers\CaseStudyController::class, 'grade'])
            ->name('case-studies.grade');

        // Penilaian pengumpulan dokumen (document submission)
        Route::get('/document-submissions/{content}/submissions', [App\Http\Controllers\DocumentSubmissionController::class, 'submissions'])
            ->name('document-submissions.index');
        Route::post('/document-submissions/{content}/submissions/{submission}/grade', [App\Http\Controllers\DocumentSubmissionController::class, 'grade'])
            ->name('document-submissions.grade');

        // Hasil agregat Feedback (untuk instruktur/admin)
        Route::get('/feedback/{content}/results', [App\Http\Controllers\FeedbackController::class, 'results'])
            ->name('feedback.results');
    });

    Route::get('/essay-submissions/{submission}/result', [EssaySubmissionController::class, 'showResult'])->name('essays.result');

    Route::middleware(['permission:view courses|view progress reports'])->prefix('event-organizer')->name('eo.')->group(function () {
        Route::get('/courses', [EventOrganizerController::class, 'index'])->name('courses.index');
    });

    // Self-service certificate generation for participants (no permission check, logic handled in controller)
    Route::get('/my-certificates/generate/{course}', [CertificateController::class, 'create'])->name('my-certificates.generate');

    // Admin/Instructor certificate management routes (requires permission)
    Route::get('/certificates/create/{course}', [CertificateController::class, 'create'])->name('certificates.create')->middleware('permission:issue certificates');
    Route::post('/certificates/generate', [CertificateController::class, 'generate'])->name('certificates.generate')->middleware('permission:issue certificates');
    Route::post('/certificates/store', [CertificateController::class, 'store'])->name('certificates.store')->middleware('permission:issue certificates');

    Route::get('/certificates', [CertificateController::class, 'index'])
        ->name('certificates.index')
        ->middleware('permission:view certificates');

    Route::get('/certificates/{certificate}/download', [CertificateController::class, 'download'])
        ->name('certificates.download')
        ->middleware('permission:download certificates');

    // Course-specific certificate management (for instructors/organizers)
    Route::get('/courses/{course}/certificates', [CertificateController::class, 'courseIndex'])
        ->name('courses.certificates.index')
        ->middleware('permission:view certificates');

    Route::post('/courses/{course}/users/{user}/certificates/generate', [CertificateController::class, 'generate'])
        ->name('courses.certificates.generate')
        ->middleware('permission:issue certificates');

    Route::post('/courses/{course}/certificates/bulk-generate', [CertificateController::class, 'bulkGenerate'])
        ->name('courses.certificates.bulk-generate')
        ->middleware('permission:bulk issue certificates');

    Route::post('/certificates/{certificate}/regenerate', [CertificateController::class, 'regenerate'])
        ->name('certificates.regenerate')
        ->middleware('permission:regenerate certificates');
    Route::get('/certificates/{certificate}', [CertificateController::class, 'destroy'])
        ->name('certificates.show')
        ->middleware('permission:view certificates');

    Route::delete('/certificates/{certificate}', [CertificateController::class, 'destroy'])
        ->name('certificates.destroy')
        ->middleware('permission:delete certificates');

    // Certificate Management Routes
    Route::middleware(['permission:view certificate management|view progress reports'])->prefix('certificate-management')->name('certificate-management.')->group(function () {
        Route::get('/', [CertificateController::class, 'managementIndex'])->name('index');
        Route::get('/analytics', [CertificateController::class, 'analytics'])->name('analytics')->middleware('permission:view certificate analytics|view progress reports');
        Route::get('/by-course/{course}', [CertificateController::class, 'byCourse'])->name('by-course')->middleware('permission:view certificate management|view progress reports');
        Route::post('/bulk-action', [CertificateController::class, 'bulkAction'])->name('bulk-action')->middleware('permission:bulk issue certificates');
        Route::post('/{certificate}/update-template', [CertificateController::class, 'updateTemplate'])->name('update-template')->middleware('permission:update certificate template');

        // Bulk download all certificates (async)
        Route::post('/download-all', [CertificateController::class, 'downloadAll'])->name('download-all')->middleware('permission:view certificate management|view progress reports');
        Route::get('/download-status/{batchId}', [CertificateController::class, 'downloadStatus'])->name('download-status')->middleware('permission:view certificate management|view progress reports');
        Route::get('/download-zip/{batchId}', [CertificateController::class, 'downloadZip'])->name('download-zip')->middleware('permission:view certificate management|view progress reports');
        Route::get('/update-template-status/{batchId}', [CertificateController::class, 'bulkUpdateTemplateStatus'])->name('update-template-status')->middleware('permission:view certificate management|view progress reports');
        Route::post('/update-template-chunk', [CertificateController::class, 'bulkUpdateTemplateChunk'])->name('update-template-chunk')->middleware('permission:view certificate management|view progress reports');
    });

    // Instructor Analytics Routes
    Route::middleware(['permission:view instructor analytics'])->prefix('instructor-analytics')->name('instructor-analytics.')->group(function () {
        Route::get('/', [GradebookController::class, 'instructorAnalytics'])->name('index');
        Route::get('/instructor/{user}', [GradebookController::class, 'instructorDetail'])->name('detail');
        Route::get('/compare', [GradebookController::class, 'instructorCompare'])->name('compare');
    });
});

// ============================================================================
// 🔥 TRUE API ROUTES - untuk mobile apps, external integrations, etc (dengan sanctum)
// ============================================================================
Route::middleware('auth:sanctum')->prefix('api')->group(function () {
    // Chat API routes untuk mobile/external apps
    Route::prefix('chats')->group(function () {
        Route::get('/', [App\Http\Controllers\Api\ChatController::class, 'index']);
        Route::post('/', [App\Http\Controllers\Api\ChatController::class, 'store']);
        Route::get('/{chat}', [App\Http\Controllers\Api\ChatController::class, 'show']);
        Route::get('/{chat}/messages', [App\Http\Controllers\Api\MessageController::class, 'index']);
        Route::post('/{chat}/messages', [App\Http\Controllers\Api\MessageController::class, 'store']);
        Route::post('/{chat}/typing', [App\Http\Controllers\Api\MessageController::class, 'UserTyping']);
        Route::get('/search', [App\Http\Controllers\Api\ChatController::class, 'search']);
    });

    // Helper routes untuk mobile/external apps
    Route::get('/users/available', [App\Http\Controllers\Api\ChatController::class, 'availableUsers']);
    Route::get('/course-classes/available', [App\Http\Controllers\Api\ChatController::class, 'availableCourseClasses']);
});

require __DIR__.'/auth.php';
// Tools (Admin Utilities)
Route::get('/tools', [\App\Http\Controllers\Admin\ToolsController::class, 'index'])
    ->name('tools.index')
    ->middleware('permission:manage users|manage roles');
Route::post('/tools/permissions/refresh', [\App\Http\Controllers\Admin\ToolsController::class, 'refreshPermissionCache'])
    ->name('tools.permissions.refresh')
    ->middleware('permission:manage users|manage roles');
Route::get('/tools/roles/export', [\App\Http\Controllers\Admin\ToolsController::class, 'exportRoleMatrix'])
    ->name('tools.roles.export')
    ->middleware('permission:manage users|manage roles');
