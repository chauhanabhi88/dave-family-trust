<?php

/*
|--------------------------------------------------------------------------
| Gallery backend routes (prefix `backend`, middleware `backend`)
|--------------------------------------------------------------------------
*/

Route::prefix('gallery-album')->group(function () {
    $controller = 'GalleryAlbumController';
    $key = 'gallery_album';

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

    Route::get('/photos/{albumId}', ['as' => 'admin.gallery_photo.index', 'uses' => 'GalleryPhotoController@index', 'middleware' => 'can:admin.gallery_photo.index']);
});

Route::prefix('gallery-photo')->group(function () {
    $controller = 'GalleryPhotoController';
    $key = 'gallery_photo';

    Route::post('/upload/{albumId}', ['as' => "admin.{$key}.upload", 'uses' => "{$controller}@upload", 'middleware' => "can:admin.{$key}.create"]);
    Route::post('/caption/{id}', ['as' => "admin.{$key}.caption", 'uses' => "{$controller}@caption", 'middleware' => "can:admin.{$key}.edit"]);
    Route::post('/cover/{id}', ['as' => "admin.{$key}.cover", 'uses' => "{$controller}@cover", 'middleware' => "can:admin.{$key}.edit"]);
    Route::post('/sort/{albumId}', ['as' => "admin.{$key}.sort", 'uses' => "{$controller}@sort", 'middleware' => "can:admin.{$key}.edit"]);
    Route::delete('/delete/{id}', ['as' => "admin.{$key}.delete", 'uses' => "{$controller}@delete", 'middleware' => "can:admin.{$key}.delete"]);
    Route::delete('/massDelete/{albumId}', ['as' => "admin.{$key}.mass_delete", 'uses' => "{$controller}@massDelete", 'middleware' => "can:admin.{$key}.delete"]);
});
