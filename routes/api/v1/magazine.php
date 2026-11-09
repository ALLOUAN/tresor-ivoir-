<?php

use App\Http\Controllers\Api\V1\Magazine\ArticleController;
use Illuminate\Support\Facades\Route;

// Magazine : catégories et articles publiés (page /articles du site).
Route::get('article-categories', [ArticleController::class, 'categories'])->name('article-categories.index');
Route::get('articles', [ArticleController::class, 'index'])->name('articles.index');
Route::get('articles/{slug}', [ArticleController::class, 'show'])->name('articles.show');
