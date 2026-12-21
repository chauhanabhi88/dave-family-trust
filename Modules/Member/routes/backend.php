<?php

/*
|--------------------------------------------------------------------------
| Member backend routes (prefix `backend`, middleware `backend`)
|--------------------------------------------------------------------------
*/

Route::prefix('member')->group(function () {
    Route::get('/', ['as' => 'admin.member.index', 'uses' => 'MemberController@index', 'middleware' => 'can:admin.member.index']);
    Route::post('/filters', ['as' => 'admin.member.filters', 'uses' => 'MemberController@filters', 'middleware' => 'can:admin.member.filters']);
    Route::get('/view/{id}', ['as' => 'admin.member.view', 'uses' => 'MemberController@view', 'middleware' => 'can:admin.member.view']);
    Route::get('/create', ['as' => 'admin.member.create', 'uses' => 'MemberController@create', 'middleware' => 'can:admin.member.create']);
    Route::post('/', ['as' => 'admin.member.store', 'uses' => 'MemberController@store', 'middleware' => 'can:admin.member.create']);
    Route::get('/edit/{id}', ['as' => 'admin.member.edit', 'uses' => 'MemberController@edit', 'middleware' => 'can:admin.member.edit']);
    Route::put('/update/{id}', ['as' => 'admin.member.update', 'uses' => 'MemberController@update', 'middleware' => 'can:admin.member.edit']);
    Route::post('/update_status', ['as' => 'admin.member.update_status', 'uses' => 'MemberController@updateStatus', 'middleware' => 'can:admin.member.edit']);
    Route::post('/resend-verification/{id}', ['as' => 'admin.member.resend_verification', 'uses' => 'MemberController@resendVerification', 'middleware' => 'can:admin.member.edit']);
    Route::delete('/delete/{id}', ['as' => 'admin.member.delete', 'uses' => 'MemberController@delete', 'middleware' => 'can:admin.member.delete']);
    Route::delete('/massDelete', ['as' => 'admin.member.mass_delete', 'uses' => 'MemberController@massDelete', 'middleware' => 'can:admin.member.mass_delete']);
    Route::get('/export', ['as' => 'admin.member.export', 'uses' => 'MemberController@export', 'middleware' => 'can:admin.member.export']);

    Route::get('/import', ['as' => 'admin.member.import', 'uses' => 'MemberImportController@index', 'middleware' => 'can:admin.member.import']);
    Route::post('/import/preview', ['as' => 'admin.member.import.preview', 'uses' => 'MemberImportController@preview', 'middleware' => 'can:admin.member.import']);
    Route::post('/import/run', ['as' => 'admin.member.import.run', 'uses' => 'MemberImportController@run', 'middleware' => 'can:admin.member.import']);
    Route::get('/import/sample', ['as' => 'admin.member.import.sample', 'uses' => 'MemberImportController@sample', 'middleware' => 'can:admin.member.import']);
});

Route::prefix('member-change')->group(function () {
    Route::get('/', ['as' => 'admin.member_change.index', 'uses' => 'MemberChangeController@index', 'middleware' => 'can:admin.member_change.index']);
    Route::post('/filters', ['as' => 'admin.member_change.filters', 'uses' => 'MemberChangeController@filters', 'middleware' => 'can:admin.member_change.filters']);
    Route::get('/review/{id}', ['as' => 'admin.member_change.review', 'uses' => 'MemberChangeController@review', 'middleware' => 'can:admin.member_change.review']);
    Route::post('/approve/{id}', ['as' => 'admin.member_change.approve', 'uses' => 'MemberChangeController@approve', 'middleware' => 'can:admin.member_change.approve']);
    Route::post('/reject/{id}', ['as' => 'admin.member_change.reject', 'uses' => 'MemberChangeController@reject', 'middleware' => 'can:admin.member_change.approve']);
});
