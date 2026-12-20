<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Loaded by the RouteServiceProvider within the "web" middleware group.
|
*/
Route::get('/contact-us', [
    'as' => 'contact.index',
    'uses' => 'ContactController@index',
]);

Route::post('/contact-us', [
    'as' => 'contact.store',
    'uses' => 'ContactController@store',
    'middleware' => 'throttle:front-forms',
]);

Route::post('/suggestion', [
    'as' => 'suggestion.store',
    'uses' => 'SuggestionController@store',
    'middleware' => 'throttle:front-forms',
]);

Route::permanentRedirect('/contact/info', '/contact-us');
