<?php

$set = function (string $key): array {
    return [
        "admin.{$key}.index" => "website::{$key}.permissions.list",
        "admin.{$key}.filters" => "website::{$key}.permissions.filters",
        "admin.{$key}.create" => "website::{$key}.permissions.create",
        "admin.{$key}.edit" => "website::{$key}.permissions.edit",
        "admin.{$key}.delete" => "website::{$key}.permissions.delete",
        "admin.{$key}.mass_delete" => "website::{$key}.permissions.mass_delete",
    ];
};

return [
    'website::important_date.titles.module' => $set('important_date'),
    'website::bulletin.titles.module' => $set('bulletin'),
    'website::travel_distance.titles.module' => $set('travel_distance'),
    'website::advertisement.titles.module' => $set('advertisement'),
    'website::student_corner.titles.module' => $set('student_corner'),
];
