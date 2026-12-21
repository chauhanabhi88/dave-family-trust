<?php

Route::get('/gallery', ['as' => 'gallery.index', 'uses' => 'GalleryController@index']);
Route::get('/gallery/{slug}', ['as' => 'gallery.album', 'uses' => 'GalleryController@album']);
