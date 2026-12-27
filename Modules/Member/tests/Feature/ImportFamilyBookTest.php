<?php

use Illuminate\Support\Facades\Process;
use Modules\Customer\Models\Customer;
use Modules\Member\Models\MemberProfile;
use Modules\User\Models\User;

require_once __DIR__.'/../MemberHelpers.php';

beforeEach(function () {
    memberTestSetup();
    User::factory()->create();
});

/** Invented people, typed the way the book prints them. */
function bookSheet(array $rows): string
{
    $path = tempnam(sys_get_temp_dir(), 'book').'.csv';
    $handle = fopen($path, 'w');
    fputcsv($handle, ['family_number', 'gotra', 'name', 'relation', 'date_of_birth', 'education', 'marital_status', 'occupation', 'home_address', 'mobiles'], escape: '');
    foreach ($rows as $row) {
        fputcsv($handle, array_pad($row, 10, ''), escape: '');
    }
    fclose($handle);

    return $path;
}

function twoFamilies(): string
{
    return bookSheet([
        ['૦૪', 'ગૌતમ', 'રમેશભાઈ કાંતિભાઈ દવે', 'પોતે', '૧૯-૧૨-૧૯૮૮', 'M.B.B.S.', 'પરણિત', 'ડોક્ટર', 'ઉદાહરણ સોસાયટી', 'મો. ૯૮૭૬૫ ૪૩૨૧૦, ૯૮૭૬૫ ૪૩૨૧૧'],
        ['૦૪', '', 'સીતાબેન રમેશભાઈ દવે', 'પત્ની', '૩૧-૦૮-૧૯૯૩', 'M.Com.', 'પરણિત', 'ગૃહિણી'],
        ['૦૪', '', 'મીરા રમેશભાઈ દવે', 'પુત્રી', '૧૬-૦૬-૨૦૨૦', 'Nursery', 'અપરણિત', 'અભ્યાસ'],
        ['૦૫', 'મૌદગલ', 'અમિતભાઈ અશોકભાઈ દવે', 'પોતે'],
    ]);
}

it('saves nothing without --commit', function () {
    $this->artisan('member:import-family-book', ['file' => twoFamilies()])
        ->expectsOutputToContain('Families ready: 2 (4 people)')
        ->assertSuccessful();

    expect(Customer::count())->toBe(0);
});

it('imports each head as a member with the family, and only once', function () {
    $file = twoFamilies();

    $this->artisan('member:import-family-book', ['file' => $file, '--commit' => true])->assertSuccessful();
    $this->artisan('member:import-family-book', ['file' => $file, '--commit' => true])
        ->expectsOutputToContain('Already imported: 2')
        ->assertSuccessful();

    expect(MemberProfile::count())->toBe(2);

    $profile = MemberProfile::where('family_number', 4)->firstOrFail();
    expect($profile->customer)->first_name->toBe('રમેશભાઈ')->middle_name->toBe('કાંતિભાઈ')->last_name->toBe('દવે')->contact_number->toBe('98765 43210')
        ->and($profile)->alternate_mobile->toBe('98765 43211')->gotra->toBe('ગૌતમ')->marital_status->toBe(2)
        ->and($profile->date_of_birth->format('Y-m-d'))->toBe('1988-12-19')
        ->and($profile->family->pluck('relationship')->all())->toBe(['wife', 'daughter'])
        ->and($profile->family->last())->marital_status->toBe(1)->education->toBe('Nursery');
});

it('imports every person even when values are missing or unreadable', function () {
    $file = bookSheet([
        ['1', '', 'Ramesh Patel', 'પોતે', '31-31-2000', '', 'xx', '', '', '123'],
        ['', '', 'Uncle Person', 'કાકા'],
        ['1', '', '', 'પુત્ર', '01-01-2001'],
        ['', '', 'Suresh', 'પોતે'],
        ['', '', '', ''],
    ]);

    $this->artisan('member:import-family-book', ['file' => $file, '--commit' => true])
        ->expectsOutputToContain('Families ready: 2 (4 people)')
        ->assertSuccessful();
    $this->artisan('member:import-family-book', ['file' => $file, '--commit' => true])
        ->expectsOutputToContain('Already imported: 2')
        ->assertSuccessful();

    $profile = MemberProfile::where('family_number', 1)->firstOrFail();
    expect($profile)->date_of_birth->toBeNull()->marital_status->toBeNull()
        ->and($profile->customer->contact_number)->toBeNull()
        ->and($profile->family->pluck('name')->all())->toBe(['Uncle Person', 'Unknown'])
        ->and($profile->family->first()->relationship)->toBe('other');

    $unnumbered = MemberProfile::whereNull('family_number')->firstOrFail();
    expect($unnumbered->customer)->first_name->toBe('Suresh')->last_name->toBe('-');
});

it('lists the family numbers missing from the sequence', function () {
    $file = bookSheet([['8', '', 'Ramesh Patel', 'પોતે'], ['10', '', 'Suresh Patel', 'પોતે']]);

    $this->artisan('member:import-family-book', ['file' => $file])
        ->expectsOutputToContain('No family with number 9:')
        ->assertSuccessful();
});

it('reads a PDF into a sheet, and saves only on the run after it', function () {
    $pdf = tempnam(sys_get_temp_dir(), 'book').'.pdf';
    $sheet = str_replace('.pdf', '.family-book.csv', $pdf);
    file_put_contents($pdf, '%PDF-1.7');
    $read = twoFamilies();
    // Stands in for the OCR script, whose fourth argument is the sheet to write.
    Process::fake(function ($process) use ($read) {
        copy($read, $process->command[3]);

        return Process::result();
    });

    $this->artisan('member:import-family-book', ['file' => $pdf, '--commit' => true])->assertSuccessful();
    expect(Customer::count())->toBe(0)->and(is_file($sheet))->toBeTrue();

    $this->artisan('member:import-family-book', ['file' => $pdf, '--commit' => true])->assertSuccessful();
    expect(Customer::count())->toBe(2);
    Process::assertRanTimes(fn () => true, 1);

    unlink($pdf);
    unlink($sheet);
});

it('writes an example sheet that imports', function () {
    $path = sys_get_temp_dir().'/book-template-'.uniqid().'.csv';

    $this->artisan('member:import-family-book', ['--template' => $path])->assertSuccessful();
    $this->artisan('member:import-family-book', ['file' => $path, '--commit' => true])->assertSuccessful();

    expect(MemberProfile::count())->toBe(1);
    unlink($path);
});
