<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\ContentPreviewController;
// use App\Http\Controllers\HospitalController;
use App\Http\Controllers\CrmLeadController;
use App\Http\Controllers\DokterController;
use App\Http\Controllers\DynamicFormController;
use App\Http\Controllers\FacilityController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\GlossaryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\OnlineLibraryController;
use App\Http\Controllers\PromotionsController;
use App\Http\Controllers\QuestionnaireController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\SitemapController;
use App\Services\CmsApiService;
use App\Support\CrmLeadFeature;
use App\Support\LocalizedUrl;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;

// Slug konten CMS harus diawali huruf/angka agar `.` dan `..` tidak pernah diteruskan ke path API CMS.
Route::pattern('slug', '[A-Za-z0-9][A-Za-z0-9._-]*');

// Route::get('/', function () {
//     return view('welcome');
// });
Route::get('/', [HomeController::class, 'index'])->name('home.index');

// Respons yang boleh disimpan cache publik tidak boleh membawa cookie session maupun bahasa pengunjung.
Route::withoutMiddleware('web')->group(function () {
    Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('seo.robots');
    Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('seo.sitemap');
});

// Route::get('/dokter', function() {
//     return view('dokter');
// });

// Halaman Dokter
Route::prefix('dokter')->name('dokter.')->group(function () {
    Route::get('/profil/{paramedicCode}', [DokterController::class, 'profile'])->name('profile')->middleware('throttle:doctor-profile');
    // Route::get('/',       [DokterController::class, 'index'])->name('index');
    Route::get('/', [DokterController::class, 'spesialisasi'])->name('index');
    Route::get('/init', [DokterController::class, 'dokterInit'])->name('dokterInit');
    Route::get('/{specialtyCode}', [DokterController::class, 'dokterBySpesialisasi'])->name('dokterBySpesialisasi')
        ->where('specialtyCode', '[A-Z]{3}-[0-9]{2}');
    // Jadwal tampil di profil tiap dokter. Halaman lama ini berisi jadwal contoh.
    Route::permanentRedirect('/jadwal', '/dokter');
    Route::get('/all-dokter', [DokterController::class, 'allDokter'])->name('allDokter');
    Route::post('/booking/dispatch', [DokterController::class, 'dispatchBooking'])->name('booking.dispatch')->middleware('throttle:booking');
    // Route::get('/{id}',   [DokterController::class, 'dokterByUnitId'])->name('dokterByUnitId')
    // ->where('id', '[A-Z]{2}-[0-9]{2}');
    // Route::get('/{id}',   [DokterController::class, 'detail'])->name('detail')
    //      ->where('id', '[0-9]+');
});

// Halaman Promotions
Route::prefix('promotions')->name('promotions.')->group(function () {
    Route::get('/', [PromotionsController::class, 'index'])->name('index');
    Route::get('/{slug}', [PromotionsController::class, 'show'])->name('show');
});

// Halaman Fasilitas dan Layanan
Route::get('/fasilitas', [FacilityController::class, 'index'])->name('facilities.index');

// Halaman Ruang Perawatan
Route::get('/ruang-perawatan', [RoomController::class, 'index'])->name('ruang-perawatan.index');
Route::get('/ruang-perawatan/{slug}', [RoomController::class, 'show'])->name('ruang-perawatan.show');

// Halaman Tentang Kami
Route::get('/tentang-kami', function () {
    return view('tentang-kami.index');
})->name('tentang-kami.index');

// Halaman Informasi Pelanggan
Route::get('/informasi-pelanggan', function (CmsApiService $cmsApiService) {
    $leadTopics = CrmLeadFeature::isSourceEnabled('general')
        ? $cmsApiService->getLeadTopics()
        : [];

    return view('customer-information.index', [
        'leadTopics' => $leadTopics,
    ]);
})->name('customer-information.index');

// Pratinjau Konten Draf/Terjadwal dari CMS (Stateless Token HMAC-SHA256, non-cacheable)
Route::get('/preview', [ContentPreviewController::class, 'show'])
    ->name('content.preview')
    ->middleware('throttle:content-preview');

// Permintaan Informasi & Prospek Pasien (CRM Leads ke CMS API)
Route::post('/permintaan-informasi', [CrmLeadController::class, 'store'])
    ->name('crm-leads.store')
    ->middleware('throttle:crm-leads');

// Halaman Formulir Kustom Dinamis Multi-User (Akses privat via token unik 24 karakter, tanpa halaman katalog)
Route::prefix('forms')->name('dynamic-forms.')->group(function () {
    Route::get('/{token}', [DynamicFormController::class, 'show'])
        ->where('token', '[A-Za-z0-9]{16,64}')
        ->name('show');
    Route::post('/{token}/uploads', [DynamicFormController::class, 'upload'])
        ->where('token', '[A-Za-z0-9]{16,64}')
        ->name('upload')
        ->middleware('throttle:dynamic-form-uploads');
    Route::post('/{token}/submit', [DynamicFormController::class, 'submit'])
        ->where('token', '[A-Za-z0-9]{16,64}')
        ->name('submit')
        ->middleware('throttle:dynamic-form-submissions');
});

// Halaman Kritik & Saran (Feedback Pelanggan)
Route::get('/kritik-dan-saran', [FeedbackController::class, 'index'])->name('feedback.index');
Route::post('/kritik-dan-saran', [FeedbackController::class, 'store'])
    ->name('feedback.store')
    ->middleware('throttle:feedback');
Route::redirect('/feedback', '/kritik-dan-saran');

// Halaman Kuesioner Kepuasan Pasien (Diakses khusus via QR Code / Barcode)
Route::prefix('kuesioner')->name('questionnaire.')->group(function () {
    Route::get('/', [QuestionnaireController::class, 'index'])->name('index');
    Route::get('/igd', [QuestionnaireController::class, 'igd'])->name('igd');
    Route::post('/igd', [QuestionnaireController::class, 'storeIgd'])
        ->name('igd.store')
        ->middleware('throttle:questionnaire-igd');
    Route::get('/rawat-jalan', [QuestionnaireController::class, 'rawatJalan'])->name('rawat-jalan');
    Route::post('/rawat-jalan', [QuestionnaireController::class, 'storeRawatJalan'])
        ->name('rawat-jalan.store')
        ->middleware('throttle:questionnaire-rawat-jalan');
    Route::get('/rawat-inap', [QuestionnaireController::class, 'rawatInap'])->name('rawat-inap');
    Route::post('/rawat-inap', [QuestionnaireController::class, 'storeRawatInap'])
        ->name('rawat-inap.store')
        ->middleware('throttle:questionnaire-rawat-inap');
});
Route::redirect('/kuisioner', '/kuesioner');
Route::redirect('/kuisioner/igd', '/kuesioner/igd');
Route::redirect('/kuisioner/rawat-jalan', '/kuesioner/rawat-jalan');
Route::redirect('/kuisioner/rawat-inap', '/kuesioner/rawat-inap');

// Glosarium
// Route::get('/kamus', [HospitalController::class, 'getKamusMedis'])->name('getKamusMedis');
// Route::prefix('kamus-medis')->name('glossary.')->group(function () {
Route::prefix('glosarium')->name('glossary.')->group(function () {
    Route::get('/', [GlossaryController::class, 'index'])->name('index');
    Route::get('/cari', [GlossaryController::class, 'search'])->name('search')->middleware('throttle:glossary-search');
    Route::get('/{term}', [GlossaryController::class, 'show'])->name('show');
});

// Artikel Kesehatan
Route::prefix('articles')->name('articles.')->group(function () {
    Route::get('/', [ArticleController::class, 'index'])->name('index');
    Route::get('/{slug}', [ArticleController::class, 'show'])->name('show');
});

// Berita (News)
Route::prefix('news')->name('news.')->group(function () {
    Route::get('/', [NewsController::class, 'index'])->name('index');
    Route::get('/{slug}', [NewsController::class, 'show'])->name('show');
});

// Perpustakaan Online (Online Library)
Route::prefix('perpustakaan-online')->name('online-library.')->group(function () {
    Route::get('/', [OnlineLibraryController::class, 'index'])->name('index');
    Route::get('/{slug}/file', [OnlineLibraryController::class, 'file'])->name('file')->withoutMiddleware('web');
    Route::get('/{slug}', [OnlineLibraryController::class, 'show'])->name('show');
});

// Route Language Switcher
Route::get('lang/{locale}', function ($locale) {
    if (in_array($locale, ['en', 'id'])) {
        Session::put('locale', $locale);
    }

    // Hindari redirect()->back() yang rapuh ketika header Referer tidak ada.
    // Fallback ke halaman utama bila referer kosong atau sama dengan URL switcher
    // (mencegah redirect loop).
    //
    // Keamanan: hanya izinkan redirect ke URL internal (host yang sama dengan
    // aplikasi) untuk mencegah open-redirect bila header Referer di-spoof
    // ke domain pihak ketiga.
    $previous = url()->previous();
    $current = url()->current();

    $previousHost = parse_url($previous, PHP_URL_HOST);
    $appHost = parse_url(url('/'), PHP_URL_HOST);

    $target = ($previous !== $current && $previousHost === $appHost) ? LocalizedUrl::withoutLocale($previous) : url('/');

    return redirect($target);
})->name('lang.switch');
