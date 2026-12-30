<?php

/*
|--------------------------------------------------------------------------
| Member public routes
|--------------------------------------------------------------------------
*/

Route::middleware('member.directory_access')->group(function () {
    Route::get('/members', ['as' => 'member.directory', 'uses' => 'DirectoryController@index']);
    Route::get('/members/{slug}', ['as' => 'member.profile', 'uses' => 'DirectoryController@show']);
});

Route::post('/member/verification/resend', [
    'as' => 'member.verification.resend',
    'uses' => 'VerificationController@resend',
    'middleware' => 'throttle:3,10',
]);

Route::prefix('my-account')->middleware(['auth:customer', 'member.approved', 'member.password_changed'])->group(function () {
    Route::get('/', ['as' => 'member.account.index', 'uses' => 'AccountController@index']);
    Route::get('/profile', ['as' => 'member.account.profile', 'uses' => 'AccountController@editProfile']);
    Route::put('/profile', ['as' => 'member.account.profile.update', 'uses' => 'AccountController@updateProfile']);
    Route::get('/family', ['as' => 'member.account.family', 'uses' => 'AccountController@family']);
    Route::post('/family', ['as' => 'member.account.family.store', 'uses' => 'AccountController@storeFamily']);
    Route::put('/family/{key}', ['as' => 'member.account.family.update', 'uses' => 'AccountController@updateFamily']);
    Route::delete('/family/{key}', ['as' => 'member.account.family.destroy', 'uses' => 'AccountController@destroyFamily']);
});
