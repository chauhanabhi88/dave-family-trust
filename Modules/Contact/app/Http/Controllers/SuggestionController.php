<?php

namespace Modules\Contact\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Modules\Contact\Emails\SuggestionMail;
use Modules\Contact\Http\Requests\Front\StoreSuggestionRequest;
use Modules\Contact\Models\Contact;
use Modules\Contact\Repositories\ContactRepository;
use Modules\Core\Http\Controllers\FrontendController;
use Throwable;

class SuggestionController extends FrontendController
{
    public function __construct(private ContactRepository $contact)
    {
        parent::__construct();
    }

    public function store(StoreSuggestionRequest $request): RedirectResponse
    {
        $suggestion = $this->contact->create([
            'name' => $request->string('name')->trim()->value(),
            'email' => $request->string('email')->trim()->value(),
            'content' => $request->string('content')->trim()->value(),
            'type' => Contact::TYPE_SUGGESTION,
            'is_read' => config('core.no'),
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
        ]);

        try {
            Mail::queue(new SuggestionMail($suggestion));
        } catch (Throwable $e) {
            report($e);
        }

        return redirect(strtok((string) url()->previous(), '#').'#suggestion')
            ->with('success', trans('contact::contact_front.messages.suggestion_sent'));
    }
}
