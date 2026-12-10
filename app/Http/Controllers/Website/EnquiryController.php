<?php

namespace App\Http\Controllers\Website;

use App\Actions\Leads\CaptureLead;
use App\Enums\LeadSource;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Lead;
use App\Models\Service;
use App\Models\User;
use App\Notifications\NewLeadReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;

/**
 * Public consultation enquiry (REQ §7 "Website Lead Form", §11 step 1).
 * Fields follow the Figma Contact page form; the form itself is the
 * "contact" CMS section on the Contact page.
 */
class EnquiryController extends Controller
{
    private const ENGLISH_TESTS = ['IELTS', 'Duolingo', 'PTE', 'TOEFL', 'MOI', 'Other'];

    private const ACADEMICS = ['SSC', 'HSC', 'O Level', 'A Level', 'Diploma', "Bachelor's", "Master's", 'Other'];

    public function store(Request $request, CaptureLead $capture): RedirectResponse
    {
        // Honeypot: real visitors never see or fill this field.
        if ($request->filled('website')) {
            return back();
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:32', 'regex:/^[0-9+()\-\s]{6,32}$/'],
            'service_id' => ['required', 'integer', Rule::exists(Service::class, 'id')->where('is_active', true)],
            'country_id' => ['nullable', 'integer', Rule::exists(Country::class, 'id')->where('is_destination', true)],
            'contact_preference' => ['nullable', Rule::in(['phone', 'email', 'whatsapp', 'video', 'in_person'])],
            'message' => ['required', 'string', 'max:2000'],
            'consent' => ['accepted'],
        ], [
            'phone.regex' => __('Enter a valid phone number, including the country code.'),
            'consent.accepted' => __('Please agree to be contacted so we can respond to your enquiry.'),
        ]);

        $lead = $capture([
            ...$data,
            'consent' => true,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ], LeadSource::Website);

        $this->alertLeadManagers($lead);

        $this->toast(['type' => 'success', 'message' => __('Thank you! Your enquiry has been sent. Our team will be in touch soon.')]);

        return back();
    }

    /** The "Apply now" popup: a shorter form with academic background and English tests. */
    public function apply(Request $request, CaptureLead $capture): RedirectResponse
    {
        if ($request->filled('website')) {
            return back();
        }

        // People type spaces, hyphens or +88 in front; keep the plain 01XXXXXXXXX form.
        $phone = (string) preg_replace('/[\s\-()]/', '', $request->string('phone')->value());
        $request->merge(['phone' => preg_replace('/^\+?88(?=01)/', '', $phone)]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^01[3-9][0-9]{8}$/'],
            'last_academic' => ['nullable', Rule::in(self::ACADEMICS)],
            'proficiency' => ['nullable', 'array', 'max:'.count(self::ENGLISH_TESTS)],
            'proficiency.*' => ['distinct', Rule::in(self::ENGLISH_TESTS)],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'phone.regex' => __('Enter a valid Bangladeshi mobile number, like 01712345678.'),
        ]);

        // Kept in the lead's message so staff read the whole application in one place.
        $message = implode("\n", array_filter([
            'Application from the "Apply now" form',
            filled($data['last_academic'] ?? null) ? "Last academic: {$data['last_academic']}" : null,
            filled($data['proficiency'] ?? null) ? 'English proficiency: '.implode(', ', $data['proficiency']) : null,
            filled($data['description'] ?? null) ? "\n{$data['description']}" : null,
        ]));

        $lead = $capture([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'message' => $message,
            'consent' => true,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ], LeadSource::Website);

        $this->alertLeadManagers($lead);

        return back();
    }

    private function alertLeadManagers(Lead $lead): void
    {
        $lead->load('service');

        Notification::send(
            User::permission('leads.assign')->where('status', UserStatus::Active->value)->get()
                ->merge(User::role('super-admin')->where('status', UserStatus::Active->value)->get())
                ->unique('id'),
            new NewLeadReceived($lead),
        );
    }
}
