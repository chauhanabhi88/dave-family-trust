<?php

namespace Modules\Contact\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Modules\Contact\Emails\ContactMail;
use Modules\Contact\Http\Requests\Front\StoreContactRequest;
use Modules\Contact\Models\Contact;
use Modules\Contact\Repositories\ContactRepository;
use Modules\Core\Http\Controllers\FrontendController;
use Modules\Website\Repositories\TravelDistanceRepository;
use Modules\Website\Support\ModuleCheck;
use Throwable;

class ContactController extends FrontendController
{
    public function __construct(private ContactRepository $contact)
    {
        parent::__construct();
    }

    /**
     * The Contact Us page: map, form, addresses, phones, emails and the travel distance table.
     */
    public function index()
    {
        $settings = fn (string $key, string $default = '') => (string) settings('website', $key, $default);

        $lines = fn (string $key): array => array_values(array_filter(array_map('trim', preg_split('/\R/', $settings($key)) ?: [])));

        $distances = collect();
        if (interface_exists(TravelDistanceRepository::class) && class_exists(ModuleCheck::class) && ModuleCheck::enabled('Website')) {
            try {
                $distances = app(TravelDistanceRepository::class)->forContactPage();
            } catch (Throwable $e) {
                report($e);
            }
        }

        return view('contact::frontend.contact-us', [
            'templeName' => $settings('temple_name'),
            'templeAddress' => $settings('temple_address'),
            'officeAddress' => $settings('office_address'),
            'mapUrl' => $this->safeMapUrl($settings('map_embed_url')),
            'phones' => array_map(fn (string $line) => ['label' => $line, 'tel' => preg_replace('/[^0-9+]/', '', $line) ?? ''], $lines('contact_phones')),
            'emails' => array_values(array_filter($lines('contact_emails'), fn (string $email) => filter_var($email, FILTER_VALIDATE_EMAIL))),
            'travel' => [
                'bus' => $settings('travel_by_bus'),
                'train' => $settings('travel_by_train'),
                'flight' => $settings('travel_by_flight'),
            ],
            'distanceHeading' => $settings('distance_heading', trans('contact::contact_front.labels.distance_heading')),
            'distances' => $distances,
        ]);
    }

    public function store(StoreContactRequest $request): RedirectResponse
    {
        $contact = $this->contact->create([
            'name' => $request->string('name')->trim()->value(),
            'email' => $request->string('email')->trim()->value(),
            'contact_number' => $request->input('contact_number'),
            'content' => $request->string('content')->trim()->value(),
            'type' => Contact::TYPE_CONTACT,
            'is_read' => config('core.no'),
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
        ]);

        try {
            Mail::queue(new ContactMail($contact));
        } catch (Throwable $e) {
            report($e);
        }

        return redirect()->route('contact.index')->with('success', trans('contact::contact_front.messages.contact_sent'));
    }

    /**
     * Only an https URL is allowed in the map iframe, so a pasted `<iframe>` snippet or a
     * `javascript:` value from the settings can never reach the page.
     */
    protected function safeMapUrl(string $value): ?string
    {
        if (preg_match('/src="([^"]+)"/i', $value, $match)) {
            $value = html_entity_decode($match[1]);
        }

        $value = trim($value);

        return preg_match('#^https://#i', $value) && filter_var($value, FILTER_VALIDATE_URL) ? $value : null;
    }
}
