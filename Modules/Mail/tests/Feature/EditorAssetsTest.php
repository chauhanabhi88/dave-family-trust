<?php

it('has the published summernote files that the mail template pages load', function () {
    foreach (['modules/pages/js/summernote.min.js', 'modules/pages/css/summernote.css', 'modules/theme/backend/js/jquery.slug.js'] as $asset) {
        expect(file_exists(public_path($asset)))->toBeTrue("{$asset} is not published; run php artisan module:publish");
    }
});

it('points the create and edit pages at assets that exist', function () {
    actingAsAdmin();

    $html = $this->get(route('admin.mail.create', updateUrlParams()))->assertOk()->getContent();

    expect($html)->toContain('modules/pages/js/summernote.min.js')->toContain('modules/pages/css/summernote.css');
});
