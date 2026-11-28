<?php

use App\Http\Controllers\ArtistController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CollectorController;
use App\Http\Controllers\CoverageController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\MarketController;
use App\Http\Controllers\MovementController;
use App\Http\Controllers\NotebookController;
use App\Http\Controllers\ReadingRoomController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SourceController;
use App\Http\Controllers\TodayController;
use App\Http\Controllers\WriterController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'show'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/', TodayController::class)->name('today');

    Route::get('/reading-room', [ReadingRoomController::class, 'index'])->name('reading.index');
    Route::get('/reading-room/{source:slug}', [ReadingRoomController::class, 'source'])->name('reading.source');
    Route::get('/reading-room/{source:slug}/issues/{issue}', [ReadingRoomController::class, 'issue'])->name('reading.issue');
    Route::get('/documents/{document}', [DocumentController::class, 'show'])->name('documents.show');

    Route::get('/coverage', CoverageController::class)->name('coverage');

    Route::get('/artists', [ArtistController::class, 'index'])->name('artists.index');
    Route::get('/artists/compare', [ArtistController::class, 'compare'])->name('artists.compare');
    Route::get('/artists/{artist}', [ArtistController::class, 'show'])->name('artists.show');

    Route::get('/atlas', [MovementController::class, 'index'])->name('movements.index');
    Route::post('/atlas/candidates', [MovementController::class, 'open'])->name('movements.open');
    Route::get('/atlas/{movement:slug}', [MovementController::class, 'show'])->name('movements.show');
    Route::put('/atlas/{movement:slug}', [MovementController::class, 'update'])->name('movements.update');
    Route::get('/writers/{writer}', [WriterController::class, 'show'])->name('writers.show');

    Route::get('/collectors', [CollectorController::class, 'index'])->name('collectors.index');
    Route::get('/collectors/{actor}', [CollectorController::class, 'show'])->name('collectors.show');

    Route::get('/market', MarketController::class)->name('market');

    Route::get('/notebook', [NotebookController::class, 'index'])->name('notebook');
    Route::get('/notebook/export', [NotebookController::class, 'export'])->name('notebook.export');
    Route::post('/notes', [NotebookController::class, 'storeNote'])->name('notes.store');
    Route::delete('/notes/{note}', [NotebookController::class, 'destroyNote'])->name('notes.destroy');
    Route::post('/watchlist', [NotebookController::class, 'toggleWatch'])->name('watch.toggle');
    Route::post('/saved-searches', [NotebookController::class, 'saveSearch'])->name('searches.store');

    Route::get('/sources', [SourceController::class, 'index'])->name('sources.index');
    Route::post('/sources/nominate', [SourceController::class, 'nominate'])->name('sources.nominate');

    Route::get('/search', SearchController::class)->name('search');

    Route::middleware('can:edit')->group(function () {
        Route::get('/review', [ReviewController::class, 'index'])->name('review.index');
        Route::post('/review/events/{event}', [ReviewController::class, 'decideEvent'])->name('review.event');
        Route::post('/review/mentions/{mention}', [ReviewController::class, 'decideMention'])->name('review.mention');
        Route::post('/review/claims/{claim}', [ReviewController::class, 'decideClaim'])->name('review.claim');
    });
});
