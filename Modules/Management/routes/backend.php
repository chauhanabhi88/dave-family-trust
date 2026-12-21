<?php

/*
|--------------------------------------------------------------------------
| Management backend routes (prefix `backend`, middleware `backend`)
|--------------------------------------------------------------------------
|
| Four entities share the standard action set plus a drag-and-drop sort pair. Sort reuses the
| entity's `.edit` permission, the same way `update_status` does.
*/

$entities = [
    'past_chairman' => ['prefix' => 'past-chairman', 'controller' => 'PastChairmanController'],
    'trustee' => ['prefix' => 'trustee', 'controller' => 'TrusteeController'],
    'committee' => ['prefix' => 'committee', 'controller' => 'CommitteeController'],
    'committee_member' => ['prefix' => 'committee-member', 'controller' => 'CommitteeMemberController'],
];

foreach ($entities as $key => $entity) {
    Route::prefix($entity['prefix'])->group(function () use ($key, $entity) {
        $controller = $entity['controller'];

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
}

Route::get('/committee/{id}/members', [
    'as' => 'admin.committee.members',
    'uses' => 'CommitteeController@members',
    'middleware' => 'can:admin.committee_member.index',
]);
