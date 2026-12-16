<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminCompanyVideoController;
use App\Http\Controllers\Admin\AdminCourseController;
use App\Http\Controllers\Admin\AdminCourseEnrollmentController;
use App\Http\Controllers\Admin\AdminCourseVideoController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminReferralController;
use App\Http\Controllers\Admin\AdminSliderController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BenefitsController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\frontend\BusinessController;
use App\Http\Controllers\frontend\CompanyInfoController;
use App\Http\Controllers\frontend\ContactController;
use App\Http\Controllers\frontend\EmployeeProfileController;
use App\Http\Controllers\frontend\HomeController;
use App\Http\Controllers\frontend\RentalController;
use App\Http\Controllers\frontend\ShopController;
use App\Http\Controllers\frontend\TermsAndConditionsController;
use App\Http\Controllers\GenealogyController;
use App\Http\Controllers\RazorpayController;
use App\Http\Controllers\SubscriptionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/course-catalog', [CourseController::class, 'catalog'])->name('courses.catalog');
Route::get('/course-catalog/{course:slug}', [CourseController::class, 'preview'])->name('courses.preview');
Route::get('/course-catalog/{course:slug}/join', [CourseController::class, 'registerToEnroll'])->middleware('guest')->name('courses.join');
Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::post('/contact', [ContactController::class, 'submit'])->name('contact.submit');

Route::get('/company-info', [CompanyInfoController::class, 'index'])->name('company.info');

Route::get('/employee-profile/{employee}', [EmployeeProfileController::class, 'show'])->name('employee.profile');

Route::get('/certificate/verify/{certificate:certificate_number}', [CertificateController::class, 'verify'])->name('certificate.verify');

Route::get('/terms-and-conditions', [TermsAndConditionsController::class, 'index'])->name('terms.conditions');

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
Route::post('/login/otp/send', [LoginController::class, 'sendOtp'])->middleware('throttle:10,1')->name('login.otp.send');

Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [RegisterController::class, 'register'])->name('register.submit');
Route::post('/register/otp/send', [RegisterController::class, 'sendOtp'])->name('register.otp.send');
Route::post('/register/otp/verify', [RegisterController::class, 'verifyOtp'])->name('register.otp.verify');

Route::prefix('shops')->name('shops.')->group(function () {
    Route::get('/', [ShopController::class, 'index'])->name('index');
});

Route::prefix('business')->name('business.')->group(function () {
    Route::get('/new', [BusinessController::class, 'create'])->name('create');
    Route::get('/{business}', [BusinessController::class, 'show'])->name('show');
    Route::get('/{business}/enquiry', [BusinessController::class, 'enquiry'])->name('enquiry');
    Route::post('/{business}/quote', [BusinessController::class, 'quote'])->name('quote');
});

Route::prefix('rentals')->name('rentals.')->group(function () {
    Route::get('/', [RentalController::class, 'index'])->name('index');
    Route::get('/{rental}', [RentalController::class, 'show'])->name('show');
});

Route::get('/category/{category}', [ShopController::class, 'category'])->name('category.show');

// Authenticated routes (Accessible to both Pending & Active users)
Route::middleware('auth')->group(function () {
    // User Dashboard & Profile (accessible immediately after registration)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/profile', [DashboardController::class, 'profile'])->name('dashboard.profile');
    Route::put('/dashboard/profile', [DashboardController::class, 'updateProfile'])->name('dashboard.profile.update');
    Route::put('/dashboard/payment-details', [DashboardController::class, 'updatePaymentDetails'])->name('dashboard.payment-details.update');
    Route::get('/dashboard/referrals', [DashboardController::class, 'referrals'])->name('dashboard.referrals');
    Route::get('/dashboard/genealogy', [GenealogyController::class, 'index'])->name('dashboard.genealogy');
    Route::get('/dashboard/genealogy/tree', [GenealogyController::class, 'treeData'])->name('dashboard.genealogy.tree');
    Route::get('/dashboard/genealogy/node/{user}/children', [GenealogyController::class, 'nodeChildren'])->name('dashboard.genealogy.children');
    Route::get('/dashboard/genealogy/search', [GenealogyController::class, 'search'])->name('dashboard.genealogy.search');
    Route::get('/dashboard/genealogy/member/{user}', [GenealogyController::class, 'memberDetails'])->name('dashboard.genealogy.member');
    Route::get('/dashboard/idcard/download', [DashboardController::class, 'downloadIdCard'])->name('dashboard.idcard.download');
    Route::get('/business-pdf/download', [DashboardController::class, 'downloadPdf'])
        ->name('business.pdf.download');

    // Course registration (records the chosen course & video before payment)
    Route::post('/course-catalog/{course:slug}/enroll', [CourseController::class, 'enroll'])->name('courses.enroll');

    // Subscription & Course Purchase
    Route::get('/subscription', [SubscriptionController::class, 'show'])->name('subscription.show');
    Route::post('/subscription/checkout', [SubscriptionController::class, 'processSelection'])->name('subscription.checkout');
    Route::post('/subscription/payment/verify', [SubscriptionController::class, 'verifyPayment'])->name('subscription.payment.verify');
    Route::post('/subscription/razorpay/order', [RazorpayController::class, 'createOrder'])->name('subscription.razorpay.order');
    Route::post('/subscription/razorpay/confirm', [RazorpayController::class, 'confirm'])->name('subscription.razorpay.confirm');
    Route::get('/subscription/receipt/{payment?}', [SubscriptionController::class, 'downloadReceipt'])->name('subscription.receipt.download');

    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    })->name('logout');

    // Protected Active User Routes (Requires purchasing at least 1 course)
    Route::middleware('active')->group(function () {
        // Course & Video Learning Routes
        Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
        Route::get('/courses/{course}', [CourseController::class, 'show'])->name('courses.show');
        Route::post('/courses/{course}/videos/{video}/progress', [CourseController::class, 'updateVideoProgress'])->name('courses.video.progress');

        // Certificate Routes
        Route::get('/certificate', [CertificateController::class, 'show'])->name('certificate.show');
        Route::get('/certificate/download', [CertificateController::class, 'download'])->name('certificate.download');

        // Benefits Route (Protected by certified middleware)
        Route::middleware('certified')->group(function () {
            Route::get('/benefits', [BenefitsController::class, 'index'])->name('benefits.index');
        });
    });
});

// Administrator Portal Routes
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', function () {
        return redirect()->route('admin.dashboard');
    });

    Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

    Route::middleware('admin')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/referrals', [AdminReferralController::class, 'index'])->name('referrals');
        Route::get('/genealogy', [GenealogyController::class, 'adminIndex'])->name('genealogy');

        // Landing Page Sliders Settings
        Route::get('/sliders', [AdminSliderController::class, 'index'])->name('sliders.index');
        Route::get('/sliders/create', [AdminSliderController::class, 'create'])->name('sliders.create');
        Route::post('/sliders', [AdminSliderController::class, 'store'])->name('sliders.store');
        Route::get('/sliders/{slider}/edit', [AdminSliderController::class, 'edit'])->name('sliders.edit');
        Route::put('/sliders/{slider}', [AdminSliderController::class, 'update'])->name('sliders.update');
        Route::delete('/sliders/{slider}', [AdminSliderController::class, 'destroy'])->name('sliders.destroy');
        Route::patch('/sliders/{slider}/toggle', [AdminSliderController::class, 'toggle'])->name('sliders.toggle');

        // SKOPX Certified Courses
        Route::get('/courses', [AdminCourseController::class, 'index'])->name('courses.index');
        Route::get('/courses/create', [AdminCourseController::class, 'create'])->name('courses.create');
        Route::post('/courses', [AdminCourseController::class, 'store'])->name('courses.store');
        Route::get('/courses/{course}/edit', [AdminCourseController::class, 'edit'])->name('courses.edit');
        Route::put('/courses/{course}', [AdminCourseController::class, 'update'])->name('courses.update');
        Route::post('/courses/{course}/videos', [AdminCourseVideoController::class, 'store'])->name('courses.videos.store');
        Route::put('/courses/{course}/videos/{video}', [AdminCourseVideoController::class, 'update'])->name('courses.videos.update');
        Route::delete('/courses/{course}/videos/{video}', [AdminCourseVideoController::class, 'destroy'])->name('courses.videos.destroy');
        Route::get('/course-registrations', [AdminCourseEnrollmentController::class, 'index'])->name('courses.enrollments');

        // Homepage Company Videos
        Route::get('/videos', [AdminCompanyVideoController::class, 'index'])->name('videos.index');
        Route::get('/videos/{video}/edit', [AdminCompanyVideoController::class, 'edit'])->name('videos.edit');
        Route::put('/videos/{video}', [AdminCompanyVideoController::class, 'update'])->name('videos.update');
    });
});
