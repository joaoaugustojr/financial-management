<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\InstallmentPlanController;
use App\Http\Controllers\PaymentSourceController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\RecurringBillController;
use App\Http\Controllers\RecurringIncomeController;
use App\Http\Controllers\SubcategoryController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::controller(CategoryController::class)->group(function () {
        Route::get('categories', 'index')->name('categories.index');
        Route::post('categories', 'store')->name('categories.store');
        Route::put('categories/order', 'reorder')->name('categories.reorder');
        Route::patch('categories/{category}', 'update')->name('categories.update');
        Route::patch('categories/{category}/archive', 'archive')->name('categories.archive');
        Route::patch('categories/{category}/restore', 'restore')->name('categories.restore');
    });

    Route::controller(PersonController::class)->group(function () {
        Route::get('people', 'index')->name('people.index');
        Route::post('people', 'store')->name('people.store');
        Route::patch('people/{person}', 'update')->name('people.update');
        Route::patch('people/{person}/archive', 'archive')->name('people.archive');
        Route::patch('people/{person}/restore', 'restore')->name('people.restore');
    });

    Route::controller(PaymentSourceController::class)->group(function () {
        Route::get('payment-sources', 'index')->name('payment-sources.index');
        Route::post('payment-sources', 'store')->name('payment-sources.store');
        Route::patch('payment-sources/{paymentSource}', 'update')->name('payment-sources.update');
        Route::patch('payment-sources/{paymentSource}/archive', 'archive')->name('payment-sources.archive');
        Route::patch('payment-sources/{paymentSource}/restore', 'restore')->name('payment-sources.restore');
    });

    Route::controller(RecurringBillController::class)->group(function () {
        Route::get('recurring-bills', 'index')->name('recurring-bills.index');
        Route::post('recurring-bills', 'store')->name('recurring-bills.store');
        Route::patch('recurring-bills/{recurringBill}', 'update')->name('recurring-bills.update');
        Route::patch('recurring-bills/{recurringBill}/active', 'toggle')->name('recurring-bills.toggle');
        Route::delete('recurring-bills/{recurringBill}', 'destroy')->name('recurring-bills.destroy');
    });

    Route::controller(InstallmentPlanController::class)->group(function () {
        Route::get('installment-plans', 'index')->name('installment-plans.index');
        Route::post('installment-plans', 'store')->name('installment-plans.store');
        Route::patch('installment-plans/{installmentPlan}', 'update')->name('installment-plans.update');
        Route::delete('installment-plans/{installmentPlan}', 'destroy')->name('installment-plans.destroy');
    });

    Route::controller(RecurringIncomeController::class)->group(function () {
        Route::get('recurring-incomes', 'index')->name('recurring-incomes.index');
        Route::post('recurring-incomes', 'store')->name('recurring-incomes.store');
        Route::patch('recurring-incomes/{recurringIncome}', 'update')->name('recurring-incomes.update');
        Route::patch('recurring-incomes/{recurringIncome}/active', 'toggle')->name('recurring-incomes.toggle');
        Route::delete('recurring-incomes/{recurringIncome}', 'destroy')->name('recurring-incomes.destroy');
    });

    Route::controller(SubcategoryController::class)->group(function () {
        Route::post('categories/{category}/subcategories', 'store')->name('subcategories.store');
        Route::put('categories/{category}/subcategories/order', 'reorder')->name('subcategories.reorder');
        Route::patch('subcategories/{subcategory}', 'update')->name('subcategories.update');
        Route::patch('subcategories/{subcategory}/archive', 'archive')->name('subcategories.archive');
        Route::patch('subcategories/{subcategory}/restore', 'restore')->name('subcategories.restore');
    });
});

require __DIR__.'/settings.php';
