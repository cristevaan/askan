<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\TicketController as AdminTicketController;
use App\Http\Controllers\Admin\TicketNoteController as AdminTicketNoteController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $user = auth()->user();

    if ($user) {
        return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'tickets.index');
    }

    return view('home');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:register');

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login');

    Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'store'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:password-reset')->name('password.update');
});

Route::middleware(['auth', 'not-suspended'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware('signed')
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:verification-resend')
        ->name('verification.send');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::get('/attachments/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');

    Route::middleware('customer')->group(function () {
        Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
        Route::post('/tickets', [TicketController::class, 'store'])->middleware('throttle:ticket-create')->name('tickets.store');
        Route::get('/tickets/{ticket:ticket_code}', [TicketController::class, 'show'])->name('tickets.show');
        Route::post('/tickets/{ticket:ticket_code}/messages', [TicketController::class, 'storeMessage'])->middleware('throttle:message-create')->name('tickets.messages.store');
        Route::post('/tickets/{ticket:ticket_code}/close', [TicketController::class, 'close'])->name('tickets.close');
    });

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/tickets/{ticket:ticket_code}', [AdminTicketController::class, 'show'])->withTrashed()->name('tickets.show');
        Route::post('/tickets/{ticket:ticket_code}/messages', [AdminTicketController::class, 'storeMessage'])->middleware('throttle:message-create')->name('tickets.messages.store');
        Route::patch('/tickets/{ticket:ticket_code}', [AdminTicketController::class, 'update'])->name('tickets.update');
        Route::delete('/tickets/{ticket:ticket_code}', [AdminTicketController::class, 'destroy'])->name('tickets.destroy');
        Route::post('/tickets/{ticket:ticket_code}/restore', [AdminTicketController::class, 'restore'])->withTrashed()->name('tickets.restore');
        Route::post('/tickets/{ticket:ticket_code}/notes', [AdminTicketNoteController::class, 'store'])->name('tickets.notes.store');
        Route::patch('/tickets/{ticket:ticket_code}/notes/{note}', [AdminTicketNoteController::class, 'update'])->name('tickets.notes.update');
        Route::delete('/tickets/{ticket:ticket_code}/notes/{note}', [AdminTicketNoteController::class, 'destroy'])->name('tickets.notes.destroy');

        Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::patch('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
        Route::patch('/categories/{category}/toggle', [AdminCategoryController::class, 'toggle'])->name('categories.toggle');
        Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/customers', [AdminCustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/{customer}', [AdminCustomerController::class, 'show'])->name('customers.show');
        Route::post('/customers/{customer}/suspend', [AdminCustomerController::class, 'suspend'])->name('customers.suspend');
        Route::post('/customers/{customer}/unsuspend', [AdminCustomerController::class, 'unsuspend'])->name('customers.unsuspend');
    });
});
