<?php
use App\Http\Controllers\{AccountController,OrderController,DocumentController,GoogleAuthController,ProfileController,CustomerDashboardController,CustomerOrderController,CustomerPaymentController,CustomerDocumentController,CustomerAddressController,CustomerNotificationController,CustomerCatalogController,CustomerCartController,TwoFactorController,MidtransController,CateringConsultationController};
use App\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;

Route::pattern('order', '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}');

Route::view('/', 'landing')->name('home');
Route::post('/webhooks/midtrans', [MidtransController::class, 'webhook'])->name('midtrans.webhook');

Route::get('/auth/google/redirect',[GoogleAuthController::class,'redirect'])->middleware('guest')->name('auth.google.redirect');
Route::get('/admin/auth/google/redirect',[GoogleAuthController::class,'adminRedirect'])->middleware('guest:admin')->name('admin.auth.google.redirect');
Route::get('/auth/google/callback',[GoogleAuthController::class,'callback'])->name('auth.google.callback');

Route::redirect('/admin/sign-in', '/login')->name('admin.sign-in');

Route::middleware('guest')->group(function () {
    Route::view('/login','account',['register'=>false])->name('login');
    Route::view('/register','account',['register'=>true]);
    Route::post('/login',[AccountController::class,'login'])->middleware('throttle:8,1')->name('login.submit');
    Route::post('/register',[AccountController::class,'register'])->middleware('throttle:8,1');
});
Route::get('/two-factor', [TwoFactorController::class, 'show'])->name('two-factor.show');
Route::post('/two-factor', [TwoFactorController::class, 'verify'])->middleware('throttle:12,1')->name('two-factor.verify');
Route::post('/two-factor/cancel', [TwoFactorController::class, 'cancel'])->name('two-factor.cancel');
Route::middleware(['auth:admin', RequireTwoFactor::class.':admin'])->group(function () {
    Route::get('/admin/documents/{document}/{format}', DocumentController::class)
        ->whereIn('format', ['pdf', 'preview', '58', '80'])->name('admin.documents.show');
    Route::get('/admin/security', [TwoFactorController::class, 'adminSettings'])->name('admin.security');
    Route::post('/admin/security/two-factor', [TwoFactorController::class, 'enroll'])
        ->middleware('throttle:5,1')->name('admin.two-factor.enroll');
});
Route::post('/customer/two-factor', [TwoFactorController::class, 'enroll'])
    ->middleware(['auth', 'customer', 'throttle:5,1'])->name('two-factor.enroll');

Route::post('/orders',[OrderController::class,'create']);
Route::get('/admin/payments/{payment}/evidence',[CustomerPaymentController::class,'evidence'])->middleware(['auth:admin', RequireTwoFactor::class.':admin'])->name('admin.payments.evidence');
Route::prefix('customer')->name('customer.')->middleware(['auth','customer'])->group(function () {
    Route::get('/dashboard',CustomerDashboardController::class)->name('dashboard');
    Route::get('/orders',[CustomerOrderController::class,'index'])->name('orders.index');
    Route::get('/orders/{order}',[CustomerOrderController::class,'show'])->name('orders.show');
    Route::post('/orders/{order}/repeat',[CustomerOrderController::class,'repeat'])->name('orders.repeat');
    Route::post('/orders/{order}/midtrans', [MidtransController::class, 'start'])->middleware('throttle:10,1')->name('midtrans.start');
    Route::post('/orders/{order}/midtrans/status', [MidtransController::class, 'refresh'])->middleware('throttle:10,1')->name('midtrans.refresh');
    Route::get('/payments',[CustomerPaymentController::class,'index'])->name('payments.index');
    Route::post('/orders/{order}/payments',[CustomerPaymentController::class,'store'])->name('orders.payments.store');
    Route::get('/documents',[CustomerDocumentController::class,'index'])->name('documents.index');
    Route::get('/catalog',[CustomerCatalogController::class,'index'])->name('catalog');
    Route::get('/cart',[CustomerCartController::class,'index'])->name('cart.index');
    Route::post('/cart/items',[CustomerCartController::class,'add'])->name('cart.add');
    Route::put('/cart/items/{key}',[CustomerCartController::class,'update'])->name('cart.update');
    Route::delete('/cart/items/{key}',[CustomerCartController::class,'remove'])->name('cart.remove');
    Route::post('/cart/checkout',[CustomerCartController::class,'checkout'])->name('cart.checkout');
    Route::get('/addresses',[CustomerAddressController::class,'index'])->name('addresses.index');
    Route::post('/addresses',[CustomerAddressController::class,'store'])->name('addresses.store');
    Route::put('/addresses/{address}',[CustomerAddressController::class,'update'])->name('addresses.update');
    Route::delete('/addresses/{address}',[CustomerAddressController::class,'destroy'])->name('addresses.destroy');
    Route::put('/addresses/{address}/primary',[CustomerAddressController::class,'primary'])->name('addresses.primary');
    Route::get('/profile',[ProfileController::class,'edit'])->name('profile.edit');
    Route::put('/profile',[ProfileController::class,'update'])->name('profile.update');
    Route::put('/profile/credentials', [ProfileController::class, 'credentials'])->middleware('throttle:5,1')->name('profile.credentials');
    Route::get('/notifications',[CustomerNotificationController::class,'index'])->name('notifications.index');
    Route::post('/notifications/read-all',[CustomerNotificationController::class,'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read',[CustomerNotificationController::class,'read'])->name('notifications.read');
    Route::get('/consultation', [CateringConsultationController::class, 'index'])->name('consultation');
    Route::post('/consultation', [CateringConsultationController::class, 'suggest'])
        ->middleware('throttle:6,1')->name('consultation.suggest');
    Route::get('/calculator',[CustomerCatalogController::class,'calculator'])->name('calculator');
});
Route::middleware('auth')->group(function () {
    Route::get('/profile',[ProfileController::class,'edit'])->name('profile.edit');
    Route::put('/profile',[ProfileController::class,'update'])->name('profile.update');
    Route::post('/logout',[AccountController::class,'logout']);
    Route::get('/dashboard',CustomerDashboardController::class)->middleware('customer')->name('dashboard');
    Route::get('/orders/{order}',[OrderController::class,'show'])->name('orders.show');
    Route::post('/orders/{order}/receive',[OrderController::class,'receive'])->name('orders.receive');
    Route::post('/orders/{order}/payments',[OrderController::class,'payment']);
    Route::post('/notifications/read',[OrderController::class,'read']);
    Route::get('/documents/{document}/{format}',DocumentController::class)->whereIn('format',['pdf','preview','58','80'])->name('documents.show');
});
