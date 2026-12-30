<?php

use Illuminate\Support\Facades\Mail;
use Modules\Contact\Emails\ContactMail;
use Modules\Contact\Emails\SuggestionMail;
use Modules\Contact\Models\Contact;
use Modules\Core\Services\SimpleCaptcha;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function contactPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Asha Patel',
        'email' => 'asha@example.org',
        'contact_number' => '+91 98765 43210',
        'content' => 'Please share the darshan timings.',
        'website_url' => '',
        'form_ts' => encrypt(now()->subSeconds(30)->getTimestamp()),
    ], $overrides);
}

beforeEach(function () {
    Mail::fake();
});

it('serves the contact page at /contact-us under the same route name', function () {
    expect(route('contact.index', [], false))->toBe('/contact-us');

    $this->get('/contact-us')->assertOk()->assertSee('Send us a message')->assertDontSee('@livewire', false);
});

it('redirects the old /contact/info url permanently', function () {
    $this->get('/contact/info')->assertStatus(301)->assertRedirect('/contact-us');
});

it('stores a contact message with its type, ip and user agent and queues the mail', function () {
    $this->withHeader('User-Agent', 'TestBrowser/1.0')
        ->post(route('contact.store'), contactPayload())
        ->assertRedirect(route('contact.index'))
        ->assertSessionHas('success');

    $contact = Contact::firstOrFail();
    expect($contact->type)->toBe(1)
        ->and($contact->is_read)->toBe(2)
        ->and($contact->contact_number)->toBe('+91 98765 43210')
        ->and($contact->ip_address)->toBe('127.0.0.1')
        ->and($contact->user_agent)->toBe('TestBrowser/1.0');
    Mail::assertQueued(ContactMail::class);
});

it('shows validation errors and keeps the old input', function () {
    $this->from(route('contact.index'))
        ->post(route('contact.store'), contactPayload(['name' => '', 'email' => 'nope', 'content' => '']))
        ->assertRedirect(route('contact.index'))
        ->assertSessionHasErrors(['name', 'email', 'content']);

    $this->get(route('contact.index'))->assertOk();
    expect(Contact::count())->toBe(0);
    Mail::assertNothingQueued();
});

it('keeps the visitor input after a failed post', function () {
    $this->post(route('contact.store'), contactPayload(['name' => '', 'email' => 'keep@example.org']));

    $this->get(route('contact.index'))->assertSee('keep@example.org', false);
});

it('rejects a bad phone number but accepts a missing one', function () {
    $this->post(route('contact.store'), contactPayload(['contact_number' => 'call me']))->assertSessionHasErrors('contact_number');
    $this->post(route('contact.store'), contactPayload(['contact_number' => null]))->assertSessionHasNoErrors();

    expect(Contact::count())->toBe(1);
});

it('blocks a filled honeypot and a missing or too-fast timestamp', function () {
    $this->post(route('contact.store'), contactPayload(['website_url' => 'http://spam.example']))->assertSessionHasErrors('website_url');
    $this->post(route('contact.store'), contactPayload(['form_ts' => null]))->assertSessionHasErrors('website_url');
    $this->post(route('contact.store'), contactPayload(['form_ts' => encrypt(now()->getTimestamp())]))->assertSessionHasErrors('website_url');

    expect(Contact::count())->toBe(0);
});

it('sends the hidden fields the honeypot needs with both public forms', function (string $url) {
    $this->get($url)->assertOk()
        ->assertSee('name="form_ts"', false)
        ->assertSee('name="website_url"', false);
})->with(['the contact page' => '/contact-us', 'the home page suggestion form' => '/']);

it('checks the captcha when it is enabled', function () {
    setModuleSettings('core', ['captcha_enabled' => config('core.enabled')]);

    app(SimpleCaptcha::class)->issue('contact', '9');
    $this->post(route('contact.store'), contactPayload(['captcha' => '8']))->assertSessionHasErrors('captcha');
    expect(Contact::count())->toBe(0);

    app(SimpleCaptcha::class)->issue('contact', '9');
    $this->post(route('contact.store'), contactPayload(['captcha' => '9']))->assertSessionHasNoErrors();
    expect(Contact::count())->toBe(1);
});

it('answers the sixth post within a minute with 429', function () {
    foreach (range(1, 5) as $i) {
        $this->post(route('contact.store'), contactPayload())->assertRedirect();
    }

    $this->post(route('contact.store'), contactPayload())->assertStatus(429)->assertSee('Too many attempts');
});

it('stores a suggestion as type 2 and sends the user back to the form', function () {
    $this->from('/')->post(route('suggestion.store'), contactPayload(['contact_number' => null]))
        ->assertRedirect(url('/').'#suggestion')
        ->assertSessionHas('success');

    $suggestion = Contact::firstOrFail();
    expect($suggestion->type)->toBe(2);
    Mail::assertQueued(SuggestionMail::class);
    Mail::assertNotQueued(ContactMail::class);
});

it('returns suggestion validation errors to the form', function () {
    $this->from('/')->post(route('suggestion.store'), contactPayload(['content' => '', 'email' => '']))
        ->assertRedirect(url('/').'#suggestion')
        ->assertSessionHasErrors(['content', 'email']);

    expect(Contact::count())->toBe(0);
});

it('shows the suggestion form on the home page', function () {
    $this->get('/')->assertOk()->assertSee('id="suggestion"', false)->assertSee(route('suggestion.store'), false);
});

it('shows the map only when a map url is set and never accepts a javascript url', function () {
    $this->get('/contact-us')->assertDontSee('<iframe', false);

    setModuleSettings('website', ['map_embed_url' => 'javascript:alert(1)']);
    $this->get('/contact-us')->assertDontSee('<iframe', false)->assertDontSee('javascript:alert', false);

    setModuleSettings('website', ['map_embed_url' => 'https://www.google.com/maps/embed?pb=abc']);
    $this->get('/contact-us')->assertSee('<iframe', false)->assertSee('https://www.google.com/maps/embed?pb=abc', false)->assertSee('loading="lazy"', false);

    setModuleSettings('website', ['map_embed_url' => '<iframe src="https://www.google.com/maps/embed?pb=xyz" width="600"></iframe>']);
    $this->get('/contact-us')->assertSee('https://www.google.com/maps/embed?pb=xyz', false);
});

it('lists one tel link per phone line and mailto links', function () {
    setModuleSettings('website', ['contact_phones' => "+91 98765 43210\n02692 123456", 'contact_emails' => "trust@example.org\nnot-an-email"]);

    $this->get('/contact-us')->assertOk()
        ->assertSee('href="tel:+919876543210"', false)
        ->assertSee('href="tel:02692123456"', false)
        ->assertSee('href="mailto:trust@example.org"', false)
        ->assertDontSee('not-an-email');
});

it('shows only the map, contact details and form, ignoring the removed settings', function () {
    setModuleSettings('website', [
        'temple_name' => 'Old Temple', 'temple_address' => 'Old Temple Road', 'travel_by_bus' => 'Old bus route',
        'travel_by_train' => 'Old train route', 'travel_by_flight' => 'Old flight route', 'distance_heading' => 'Old distances',
        'office_address' => 'Trust Office, Rajkot',
    ]);

    $this->get('/contact-us')->assertOk()
        ->assertSee('Trust Office, Rajkot')
        ->assertSee('Send us a message')
        ->assertDontSee('Old Temple')
        ->assertDontSee('Old bus route')
        ->assertDontSee('Old train route')
        ->assertDontSee('Old flight route')
        ->assertDontSee('Old distances')
        ->assertDontSee('<table', false);
});

it('removes html from a contact message and a suggestion before storing', function () {
    $this->post(route('contact.store'), contactPayload(['name' => '<b>Asha</b> Patel', 'content' => 'Hello <script>alert(1)</script><em>there</em>']))
        ->assertSessionHas('success');
    $this->post(route('suggestion.store'), contactPayload(['name' => '<i>Ravi</i>', 'content' => '<a href="http://spam.example">More seating</a>']))
        ->assertSessionHasNoErrors();

    expect(Contact::where('type', Contact::TYPE_CONTACT)->firstOrFail()->only(['name', 'content']))->toBe(['name' => 'Asha Patel', 'content' => 'Hello alert(1)there'])
        ->and(Contact::latest('id')->firstOrFail()->only(['name', 'content']))->toBe(['name' => 'Ravi', 'content' => 'More seating']);
});

it('refuses a message that is nothing but html', function () {
    $this->post(route('contact.store'), contactPayload(['content' => '<p></p><br>']))->assertSessionHasErrors('content');

    expect(Contact::count())->toBe(0);
});
