<?php

use Illuminate\Support\Facades\Route;
use Modules\Donation\Http\Middleware\NoStoreForMembers;

Route::get('/donation', ['as' => 'donation.index', 'uses' => 'DonationController@index', 'middleware' => NoStoreForMembers::class]);
Route::post('/donation', ['as' => 'donation.store', 'uses' => 'DonationController@store', 'middleware' => 'throttle:donation']);
Route::get('/donation/thank-you/{donation}', ['as' => 'donation.thanks', 'uses' => 'DonationController@thanks', 'middleware' => 'signed']);
Route::get('/donation/receipt/{donation}', ['as' => 'donation.receipt', 'uses' => 'DonationController@receipt', 'middleware' => 'signed']);
Route::get('/donors', ['as' => 'donation.donors', 'uses' => 'DonationController@donors']);
