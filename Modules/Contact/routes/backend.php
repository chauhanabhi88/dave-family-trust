<?php

/*
|--------------------------------------------------------------------------
| Backend Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::prefix('contact')->group(function () {
    Route::get('/', [
        'as' => 'admin.contact.index',
        'uses' => 'ContactController@index',
        'middleware' => 'can:admin.contact.index',
    ]);

    Route::post('/filters', [
        'as' => 'admin.contact.filters',
        'uses' => 'ContactController@filters',
        'middleware' => 'can:admin.contact.filters',
    ]);

    // Route::get('/create', [
    //     'as' => 'admin.contact.create',
    //     'uses' => 'ContactController@create',
    //     'middleware' => 'can:admin.contact.create'
    // ]);

    Route::post('/export', [
        'as' => 'admin.contact.export',
        'uses' => 'ContactController@export',
        'middleware' => 'can:admin.contact.export',
    ]);

    Route::post('/', [
        'as' => 'admin.contact.store',
        'uses' => 'ContactController@store',
        'middleware' => 'can:admin.contact.create',
    ]);

    Route::get('/edit/{id}', [
        'as' => 'admin.contact.edit',
        'uses' => 'ContactController@edit',
        'middleware' => 'can:admin.contact.edit',
    ]);

    Route::put('/{id}', [
        'as' => 'admin.contact.update',
        'uses' => 'ContactController@update',
        'middleware' => 'can:admin.contact.edit',
    ]);

    Route::delete('/delete/{id}', [
        'as' => 'admin.contact.delete',
        'uses' => 'ContactController@delete',
        'middleware' => 'can:admin.contact.delete',
    ]);

    Route::delete('/massDelete', [
        'as' => 'admin.contact.mass_delete',
        'uses' => 'ContactController@massDelete',
        'middleware' => 'can:admin.contact.mass_delete',
    ]);

    Route::get('/view/{id}', [
        'as' => 'admin.contact.view',
        'uses' => 'ContactController@view',
        'middleware' => 'can:admin.contact.view',
    ]);

    Route::post('/mark-read', [
        'as' => 'admin.contact.mark_read',
        'uses' => 'ContactController@markRead',
        'middleware' => 'can:admin.contact.mark_read',
    ]);
});

Route::prefix('suggestion')->group(function () {
    Route::get('/', ['as' => 'admin.suggestion.index', 'uses' => 'SuggestionController@index', 'middleware' => 'can:admin.suggestion.index']);
    Route::post('/filters', ['as' => 'admin.suggestion.filters', 'uses' => 'SuggestionController@filters', 'middleware' => 'can:admin.suggestion.filters']);
    Route::post('/export', ['as' => 'admin.suggestion.export', 'uses' => 'SuggestionController@export', 'middleware' => 'can:admin.suggestion.export']);
    Route::get('/view/{id}', ['as' => 'admin.suggestion.view', 'uses' => 'SuggestionController@view', 'middleware' => 'can:admin.suggestion.view']);
    Route::delete('/delete/{id}', ['as' => 'admin.suggestion.delete', 'uses' => 'SuggestionController@delete', 'middleware' => 'can:admin.suggestion.delete']);
    Route::delete('/massDelete', ['as' => 'admin.suggestion.mass_delete', 'uses' => 'SuggestionController@massDelete', 'middleware' => 'can:admin.suggestion.mass_delete']);
    Route::post('/mark-read', ['as' => 'admin.suggestion.mark_read', 'uses' => 'SuggestionController@markRead', 'middleware' => 'can:admin.suggestion.mark_read']);
});
