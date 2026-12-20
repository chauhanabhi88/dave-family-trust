<?php

Route::get('/visitors-online', [
    'as' => 'website.visitors_online',
    'uses' => 'VisitorsController@count',
]);

Route::get('/sitemap.xml', [
    'as' => 'website.sitemap',
    'uses' => 'SitemapController@index',
]);

Route::get('/robots.txt', [
    'as' => 'website.robots',
    'uses' => 'SitemapController@robots',
]);

Route::get('/student-corner', [
    'as' => 'website.student_corner',
    'uses' => 'StudentCornerController@index',
]);
