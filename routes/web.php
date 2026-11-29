<?php

use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\GalleryController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\PostController;
use App\Http\Controllers\Public\PpdbController;
use App\Http\Controllers\Public\ProfileController;
use Illuminate\Support\Facades\Route;

// Portal Publik
Route::get('/', HomeController::class)->name('home');
Route::get('/profil', [ProfileController::class, 'index'])->name('public.profile');
Route::get('/unduhan', [ProfileController::class, 'downloads'])->name('public.downloads');
Route::get('/berita', [PostController::class, 'index'])->name('public.posts.index');
Route::get('/berita/{slug}', [PostController::class, 'show'])->name('public.posts.show');
Route::get('/galeri', [GalleryController::class, 'index'])->name('public.galleries.index');
Route::get('/galeri/{slug}', [GalleryController::class, 'show'])->name('public.galleries.show');
Route::get('/kontak', [ContactController::class, 'index'])->name('public.contact.index');
Route::post('/kontak', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('public.contact.store');

// Portal PPDB Online
Route::get('/ppdb', [PpdbController::class, 'index'])->name('public.ppdb.index');
Route::get('/ppdb/daftar', [PpdbController::class, 'create'])->name('public.ppdb.create');
Route::post('/ppdb/daftar', [PpdbController::class, 'store'])->name('public.ppdb.store');

require __DIR__.'/settings.php';
