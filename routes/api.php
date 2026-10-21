<?php

use App\Http\Controllers\Rag\AskController;
use App\Http\Controllers\Rag\DocumentController;
use Illuminate\Support\Facades\Route;

Route::get('/documents', [DocumentController::class, 'index']);
Route::post('/documents', [DocumentController::class, 'store']);
Route::delete('/documents/{document}', [DocumentController::class, 'destroy']);

Route::post('/ask', AskController::class)->middleware('throttle:30,1');
