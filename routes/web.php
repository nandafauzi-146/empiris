<?php

use App\Http\Controllers\Account\ConsultationController as AccountConsultationController;
use App\Http\Controllers\Account\ConsultationReplyController;
use App\Http\Controllers\Account\OfferResponseController;
use App\Http\Controllers\Account\PaymentProofController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\ProposalController as AccountProposalController;
use App\Http\Controllers\Admin\ChatbotController as AdminChatbotController;
use App\Http\Controllers\Admin\ConsultationController as AdminConsultationController;
use App\Http\Controllers\Admin\ContentController as AdminContentController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\Admin\ProposalController as AdminProposalController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationOtpController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Public\CeritaDuluController;
use App\Http\Controllers\Public\ChatbotPublicController;
use App\Http\Controllers\Public\ConsultationController;
use App\Http\Controllers\Public\DestinationController;
use App\Http\Controllers\Public\PackageController;
use App\Http\Controllers\Public\SharedProposalController;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::view('/tentang', 'pages.about')->name('about');

Route::view('/layanan', 'pages.services.index')->name('services.index');
Route::view('/layanan/{slug}', 'pages.services.show')
    ->whereIn('slug', [
        'tour-wisata',
        'event-gathering',
        'outbound',
        'rental-armada',
        'team-building',
        'kunjungan-industri-edukasi',
        'pelatihan-pengembangan-sdm',
        'hiburan-awarding',
    ])
    ->name('services.show');

Route::get('/destinasi', [DestinationController::class, 'index'])->name('destinations.index');
Route::get('/destinasi/{slug}', [DestinationController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('destinations.show');

Route::get('/paket/{slug}', [PackageController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('packages.show');
Route::view('/armada', 'pages.vehicles.index')->name('vehicles.index');

Route::view('/portofolio', 'pages.portfolios.index')->name('portfolios.index');
Route::view('/portofolio/{slug}', 'pages.portfolios.show')
    ->whereIn('slug', [
        'rapat-kerja-nasional-instansi',
        'gathering-tahunan-400-karyawan',
        'studi-lapangan-mahasiswa-arsitektur',
        'outbound-pegawai-dinas',
        'team-building-startup-teknologi',
    ])
    ->name('portfolios.show');

Route::view('/klien', 'pages.clients.index')->name('clients.index');
Route::get('/konsultasi/baru', [ConsultationController::class, 'create'])
    ->name('consultation.create');
Route::get('/konsultasi', [ConsultationController::class, 'create'])
    ->name('consultation.legacy');
Route::post('/konsultasi', [ConsultationController::class, 'store'])
    ->middleware('throttle:konsultasi')
    ->name('consultation.store');
Route::view('/faq-kontak', 'pages.contact')->name('contact');
Route::post('/pesan', [AccountConsultationController::class, 'beginFromRecommendation'])
    ->middleware('throttle:konsultasi')
    ->name('order.gate');

Route::post('/api/chatbot', ChatbotPublicController::class)
    ->middleware('throttle:chatbot')
    ->name('chatbot.chat');
Route::post('/api/rekomendasi/cerita', CeritaDuluController::class)
    ->middleware('throttle:chatbot')
    ->name('recommendation.story');

Route::middleware('guest')->group(function () {
    Route::get('/daftar', [RegisteredUserController::class, 'create'])
        ->name('register');
    Route::post('/daftar', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:register')
        ->name('register.store');

    Route::get('/masuk', [AuthenticatedSessionController::class, 'create'])
        ->name('login');
    Route::post('/masuk', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::get('/lupa-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');
    Route::post('/lupa-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('password.email');

    Route::get('/reset-password', [NewPasswordController::class, 'create'])
        ->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('password.update');
});

Route::post('/keluar', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::post('/api/penawaran/{offer}/respons', [OfferResponseController::class, 'store'])
    ->middleware(['auth', 'verified', 'role:klien', 'throttle:proposal-response'])
    ->whereNumber('offer')
    ->name('api.offers.respond');
Route::post('/api/termin/{term}/bukti', [PaymentProofController::class, 'store'])
    ->middleware(['auth', 'verified', 'role:klien', 'throttle:payment-proof'])
    ->whereNumber('term')
    ->name('api.payment-proofs.store');

Route::get('/email/verifikasi', [EmailVerificationOtpController::class, 'notice'])
    ->middleware('auth')
    ->name('verification.notice');
Route::post('/email/verifikasi', [EmailVerificationOtpController::class, 'verify'])
    ->middleware(['auth', 'throttle:email-verification'])
    ->name('verification.verify');
Route::post('/email/verifikasi/kirim-ulang', [EmailVerificationOtpController::class, 'resend'])
    ->middleware(['auth', 'throttle:email-verification'])
    ->name('verification.send');

Route::prefix('akun')
    ->name('account.')
    ->middleware(['auth', 'verified', 'role:klien'])
    ->group(function () {
        Route::get('/proyek', function (Request $request) {
            $projects = Project::query()
                ->with('terms')
                ->where('id_klien', $request->user()->getKey())
                ->latest('tgl_mulai')
                ->get();

            return view('account.projects.index', ['projects' => $projects]);
        })->name('projects.index');
        Route::get('/penawaran/{offer}/pdf', [AccountConsultationController::class, 'downloadOfferPdf'])
            ->middleware('throttle:proposal-pdf')
            ->whereNumber('offer')
            ->name('offers.pdf');
        Route::get('/penawaran/{offer}', [AccountProposalController::class, 'show'])
            ->whereNumber('offer')
            ->name('offers.show');
        Route::post('/penawaran/{offer}/bagikan', [AccountProposalController::class, 'share'])
            ->middleware('throttle:proposal-share')
            ->whereNumber('offer')
            ->name('offers.share');
        Route::delete('/penawaran/tautan/{link}', [AccountProposalController::class, 'revokeLink'])
            ->whereNumber('link')
            ->name('offers.links.destroy');
        Route::get('/profil', [ProfileController::class, 'edit'])
            ->name('profile.edit');
        Route::patch('/profil', [ProfileController::class, 'update'])
            ->name('profile.update');
        Route::get('/konsultasi/baru', [AccountConsultationController::class, 'create'])
            ->name('consultations.create');
        Route::post('/konsultasi/baru', [AccountConsultationController::class, 'store'])
            ->middleware('throttle:konsultasi')
            ->name('consultations.store');
        Route::get('/pesan/lanjut', [AccountConsultationController::class, 'resumeRecommendationOrder'])
            ->name('orders.resume');
        Route::post('/pesan/lanjut', [AccountConsultationController::class, 'storeRecommendationOrder'])
            ->middleware('throttle:konsultasi')
            ->name('orders.resume.store');
        Route::get('/konsultasi', [AccountConsultationController::class, 'index'])
            ->name('consultations.index');
        Route::get('/konsultasi/{consultation}', [AccountConsultationController::class, 'show'])
            ->whereNumber('consultation')
            ->name('consultations.show');
        Route::post('/konsultasi/{consultation}/batal', [AccountConsultationController::class, 'cancel'])
            ->whereNumber('consultation')
            ->name('consultations.cancel');
        Route::post('/konsultasi/{consultation}/balasan', [ConsultationReplyController::class, 'store'])
            ->whereNumber('consultation')
            ->middleware('throttle:consultation-replies')
            ->name('consultations.replies.store');
    });

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {
        Route::get('/penawaran/{offer}', [AdminProposalController::class, 'show'])
            ->whereNumber('offer')
            ->name('offers.show');
        Route::put('/penawaran/{offer}', [AdminProposalController::class, 'update'])
            ->whereNumber('offer')
            ->name('offers.update');
        Route::post('/penawaran/{offer}/pratinjau', [AdminProposalController::class, 'preview'])
            ->whereNumber('offer')
            ->name('offers.preview');
        Route::post('/penawaran/{offer}/foto', [AdminProposalController::class, 'uploadPhoto'])
            ->whereNumber('offer')
            ->name('offers.photos.store');
        Route::delete('/penawaran/{offer}/logo', [AdminProposalController::class, 'deleteLogo'])
            ->whereNumber('offer')
            ->name('offers.logo.destroy');
        Route::delete('/penawaran/{offer}/foto/{photo}', [AdminProposalController::class, 'deletePhoto'])
            ->whereNumber('offer')
            ->whereNumber('photo')
            ->name('offers.photos.destroy');
        Route::post('/penawaran/{offer}/kirim', [AdminProposalController::class, 'send'])
            ->whereNumber('offer')
            ->name('offers.send');
        Route::post('/penawaran/{offer}/kirim-ulang-email', [AdminProposalController::class, 'resend'])
            ->middleware('throttle:proposal-resend')
            ->whereNumber('offer')
            ->name('offers.resend');
        Route::post('/penawaran/{offer}/versi-baru', [AdminProposalController::class, 'newVersion'])
            ->whereNumber('offer')
            ->name('offers.new-version');
        Route::get('/penawaran/{offer}/pdf', [AdminProposalController::class, 'downloadPdf'])
            ->whereNumber('offer')
            ->name('offers.pdf');
        Route::get('/', AdminDashboardController::class)
            ->name('dashboard');
        Route::get('/konsultasi', [AdminConsultationController::class, 'index'])
            ->name('consultations.index');
        Route::get('/konsultasi/{consultation}', [AdminConsultationController::class, 'show'])
            ->whereNumber('consultation')
            ->name('consultations.show');
        Route::patch('/konsultasi/{consultation}/status', [AdminConsultationController::class, 'updateStatus'])
            ->whereNumber('consultation')
            ->name('consultations.status');
        Route::post('/konsultasi/{consultation}/buka-kembali', [AdminConsultationController::class, 'reopen'])
            ->whereNumber('consultation')
            ->name('consultations.reopen');
        Route::post('/konsultasi/{consultation}/pertemuan', [AdminConsultationController::class, 'storeMeeting'])
            ->whereNumber('consultation')
            ->name('consultations.meetings.store');
        Route::post('/konsultasi/{consultation}/penawaran-cepat', [AdminConsultationController::class, 'storeQuickOffer'])
            ->whereNumber('consultation')
            ->name('consultations.quick-offer');
        Route::post('/konsultasi/{consultation}/balasan', [AdminConsultationController::class, 'storeReply'])
            ->whereNumber('consultation')
            ->middleware('throttle:consultation-replies')
            ->name('consultations.replies.store');
        Route::post('/konsultasi/{consultation}/penawaran', [AdminConsultationController::class, 'storeOffer'])
            ->whereNumber('consultation')
            ->name('consultations.offers.store');
        Route::post('/konsultasi/{consultation}/penawaran/{offer}/kirim', [AdminConsultationController::class, 'sendOffer'])
            ->whereNumber('consultation')
            ->whereNumber('offer')
            ->name('consultations.offers.send');
        Route::post('/konsultasi/{consultation}/penawaran/{offer}/versi-baru', [AdminConsultationController::class, 'newOfferVersion'])
            ->whereNumber('consultation')
            ->whereNumber('offer')
            ->name('consultations.offers.new-version');
        Route::get('/konsultasi/{consultation}/penawaran/{offer}/pdf', [AdminConsultationController::class, 'downloadPdf'])
            ->whereNumber('consultation')
            ->whereNumber('offer')
            ->name('consultations.offers.pdf');
        Route::get('/konsultasi/{consultation}/penawaran/{offer}/pratinjau', [AdminConsultationController::class, 'previewProposal'])
            ->whereNumber('consultation')
            ->whereNumber('offer')
            ->name('consultations.offers.preview');
        Route::post('/konsultasi/{consultation}/penawaran/{offer}/logo', [AdminConsultationController::class, 'uploadLogo'])
            ->whereNumber('consultation')
            ->whereNumber('offer')
            ->name('consultations.offers.logo');
        Route::post('/konsultasi/{consultation}/penawaran/{offer}/foto', [AdminConsultationController::class, 'uploadPhoto'])
            ->whereNumber('consultation')
            ->whereNumber('offer')
            ->name('consultations.offers.photos.store');
        Route::put('/konsultasi/{consultation}/penawaran/{offer}/foto/{photo}', [AdminConsultationController::class, 'updatePhoto'])
            ->whereNumber('consultation')
            ->whereNumber('offer')
            ->whereNumber('photo')
            ->name('consultations.offers.photos.update');
        Route::delete('/konsultasi/{consultation}/penawaran/{offer}/foto/{photo}', [AdminConsultationController::class, 'deletePhoto'])
            ->whereNumber('consultation')
            ->whereNumber('offer')
            ->whereNumber('photo')
            ->name('consultations.offers.photos.destroy');
        Route::get('/proyek', [AdminProjectController::class, 'index'])->name('projects.index');
        Route::post('/proyek', [AdminProjectController::class, 'store'])->name('projects.store');
        Route::patch('/proyek/{project}/status', [AdminProjectController::class, 'updateStatus'])
            ->whereNumber('project')
            ->name('projects.status');
        Route::post('/termin/{term}/pembayaran', [AdminProjectController::class, 'recordPayment'])
            ->whereNumber('term')
            ->name('projects.payments.store');
        Route::get('/termin/{term}/bukti', [AdminProjectController::class, 'downloadPaymentProof'])
            ->whereNumber('term')
            ->name('projects.payments.proof');
        Route::get('/konten', [AdminContentController::class, 'index'])->name('content.index');
        Route::post('/konten', [AdminContentController::class, 'store'])->name('content.store');
        Route::patch('/konten/{content}', [AdminContentController::class, 'update'])
            ->whereNumber('content')
            ->name('content.update');
        Route::delete('/konten/{content}', [AdminContentController::class, 'destroy'])
            ->whereNumber('content')
            ->name('content.destroy');
        Route::get('/laporan', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('/laporan/{report}/{format}', [AdminReportController::class, 'export'])
            ->whereIn('report', ['konsultasi', 'proyek', 'pembayaran'])
            ->whereIn('format', ['csv', 'xlsx'])
            ->name('reports.export');
        Route::get('/chatbot', [AdminChatbotController::class, 'index'])->name('chatbot.index');
        Route::post('/chatbot/faq', [AdminChatbotController::class, 'storeFaq'])->name('chatbot.faq.store');
        Route::delete('/chatbot/faq/{faq}', [AdminChatbotController::class, 'destroyFaq'])
            ->whereNumber('faq')
            ->name('chatbot.faq.destroy');
        Route::get('/pengguna', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/pengguna/admin', [AdminUserController::class, 'store'])->name('users.store');
        Route::patch('/pengguna/{user}/peran', [AdminUserController::class, 'updateRole'])
            ->whereNumber('user')
            ->name('users.role');
        Route::patch('/pengguna/{user}/aktif', [AdminUserController::class, 'toggleActive'])
            ->whereNumber('user')
            ->name('users.active');
    });

Route::get('/p/{token}', [SharedProposalController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{40}')
    ->name('proposals.shared.show');
