<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\PersonController;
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

    Route::controller(SubcategoryController::class)->group(function () {
        Route::post('categories/{category}/subcategories', 'store')->name('subcategories.store');
        Route::put('categories/{category}/subcategories/order', 'reorder')->name('subcategories.reorder');
        Route::patch('subcategories/{subcategory}', 'update')->name('subcategories.update');
        Route::patch('subcategories/{subcategory}/archive', 'archive')->name('subcategories.archive');
        Route::patch('subcategories/{subcategory}/restore', 'restore')->name('subcategories.restore');
    });
});

require __DIR__.'/settings.php';
