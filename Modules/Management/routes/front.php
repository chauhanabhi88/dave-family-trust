<?php

Route::prefix('management')->group(function () {
    Route::get('/past-chairmen', [
        'as' => 'management.past_chairmen',
        'uses' => 'ManagementController@pastChairmen',
    ]);

    Route::get('/board-of-trustees', [
        'as' => 'management.trustees',
        'uses' => 'ManagementController@trustees',
    ]);

    Route::get('/committees/{slug}', [
        'as' => 'management.committee',
        'uses' => 'ManagementController@committee',
    ]);
});
