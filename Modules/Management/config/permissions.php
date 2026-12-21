<?php

$set = function (string $key): array {
    return [
        "admin.{$key}.index" => "management::{$key}.permissions.list",
        "admin.{$key}.filters" => "management::{$key}.permissions.filters",
        "admin.{$key}.create" => "management::{$key}.permissions.create",
        "admin.{$key}.edit" => "management::{$key}.permissions.edit",
        "admin.{$key}.delete" => "management::{$key}.permissions.delete",
        "admin.{$key}.mass_delete" => "management::{$key}.permissions.mass_delete",
    ];
};

return [
    'management::past_chairman.titles.module' => $set('past_chairman'),
    'management::trustee.titles.module' => $set('trustee'),
    'management::committee.titles.module' => $set('committee'),
    'management::committee_member.titles.module' => $set('committee_member'),
];
