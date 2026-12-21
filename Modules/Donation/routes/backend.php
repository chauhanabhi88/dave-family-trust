<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Donation backend routes (prefix `backend`, middleware `backend`)
|--------------------------------------------------------------------------
|
| A donation is a financial record: there is no create, edit or delete route.
|
*/

Route::prefix('donation')->group(function () {
    $controller = 'DonationController';
    $key = 'donation';

    Route::get('/', ['as' => "admin.{$key}.index", 'uses' => "{$controller}@index", 'middleware' => "can:admin.{$key}.index"]);
    Route::get('/all', ['as' => "admin.{$key}.all", 'uses' => "{$controller}@all", 'middleware' => "can:admin.{$key}.index"]);
    Route::post('/filters', ['as' => "admin.{$key}.filters", 'uses' => "{$controller}@filters", 'middleware' => "can:admin.{$key}.filters"]);
    Route::get('/export', ['as' => "admin.{$key}.export", 'uses' => "{$controller}@export", 'middleware' => "can:admin.{$key}.export"]);
    Route::get('/view/{id}', ['as' => "admin.{$key}.view", 'uses' => "{$controller}@view", 'middleware' => "can:admin.{$key}.view"]);
    Route::get('/screenshot/{id}', ['as' => "admin.{$key}.screenshot", 'uses' => "{$controller}@screenshot", 'middleware' => "can:admin.{$key}.view"]);
    Route::get('/donor-photo/{id}', ['as' => "admin.{$key}.donor_photo", 'uses' => "{$controller}@donorPhoto", 'middleware' => "can:admin.{$key}.view"]);
    Route::post('/correct/{id}', ['as' => "admin.{$key}.correct", 'uses' => "{$controller}@correct", 'middleware' => "can:admin.{$key}.verify"]);
    Route::post('/verify/{id}', ['as' => "admin.{$key}.verify", 'uses' => "{$controller}@verify", 'middleware' => "can:admin.{$key}.verify"]);
    Route::post('/reject/{id}', ['as' => "admin.{$key}.reject", 'uses' => "{$controller}@reject", 'middleware' => "can:admin.{$key}.verify"]);
    Route::post('/create-story/{id}', ['as' => "admin.{$key}.create_story", 'uses' => "{$controller}@createStory", 'middleware' => 'can:admin.donor_story.create']);
    Route::get('/receipt/{id}', ['as' => "admin.{$key}.receipt", 'uses' => "{$controller}@receipt", 'middleware' => "can:admin.{$key}.view"]);
    Route::post('/resend-receipt/{id}', ['as' => "admin.{$key}.resend_receipt", 'uses' => "{$controller}@resendReceipt", 'middleware' => "can:admin.{$key}.resend_receipt"]);
    Route::post('/mark-refunded/{id}', ['as' => "admin.{$key}.refund", 'uses' => "{$controller}@markRefunded", 'middleware' => "can:admin.{$key}.refund"]);

    Route::get('/integrity', ['as' => "admin.{$key}.integrity", 'uses' => 'IntegrityController@index', 'middleware' => "can:admin.{$key}.integrity"]);
    Route::post('/integrity/run', ['as' => "admin.{$key}.integrity.run", 'uses' => 'IntegrityController@run', 'middleware' => "can:admin.{$key}.integrity"]);
});

Route::prefix('donor-story')->group(function () {
    $controller = 'DonorStoryController';
    $key = 'donor_story';

    Route::get('/', ['as' => "admin.{$key}.index", 'uses' => "{$controller}@index", 'middleware' => "can:admin.{$key}.index"]);
    Route::post('/filters', ['as' => "admin.{$key}.filters", 'uses' => "{$controller}@filters", 'middleware' => "can:admin.{$key}.filters"]);
    Route::get('/create', ['as' => "admin.{$key}.create", 'uses' => "{$controller}@create", 'middleware' => "can:admin.{$key}.create"]);
    Route::post('/', ['as' => "admin.{$key}.store", 'uses' => "{$controller}@store", 'middleware' => "can:admin.{$key}.create"]);
    Route::get('/edit/{id}', ['as' => "admin.{$key}.edit", 'uses' => "{$controller}@edit", 'middleware' => "can:admin.{$key}.edit"]);
    Route::put('/{id}', ['as' => "admin.{$key}.update", 'uses' => "{$controller}@update", 'middleware' => "can:admin.{$key}.edit"]);
    Route::post('/update_status', ['as' => "admin.{$key}.update_status", 'uses' => "{$controller}@updateStatus", 'middleware' => "can:admin.{$key}.edit"]);
    Route::delete('/delete/{id}', ['as' => "admin.{$key}.delete", 'uses' => "{$controller}@delete", 'middleware' => "can:admin.{$key}.delete"]);
    Route::delete('/massDelete', ['as' => "admin.{$key}.mass_delete", 'uses' => "{$controller}@massDelete", 'middleware' => "can:admin.{$key}.mass_delete"]);
    Route::get('/sort', ['as' => "admin.{$key}.sort", 'uses' => "{$controller}@sort", 'middleware' => "can:admin.{$key}.edit"]);
    Route::post('/sort', ['as' => "admin.{$key}.sort.save", 'uses' => "{$controller}@saveSort", 'middleware' => "can:admin.{$key}.edit"]);
});
