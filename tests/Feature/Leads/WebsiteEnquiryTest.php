<?php

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\Role;
use App\Models\Lead;
use App\Models\Service;
use App\Notifications\NewLeadReceived;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\WebsiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(ReferenceDataSeeder::class));

function enquiry(array $overrides = []): array
{
    return array_merge([
        'name' => 'Ayesha Rahman',
        'email' => 'ayesha@example.com',
        'phone' => '+880 1806-428212',
        'service_id' => Service::first()->id,
        'message' => 'I would like to study in Canada.',
        'consent' => true,
    ], $overrides);
}

it('shows the enquiry form on the CMS contact page', function () {
    Storage::fake('public');
    $this->seed(WebsiteContentSeeder::class);

    $this->get(route('contact'))->assertOk()->assertInertia(fn ($page) => $page
        ->component('website/Page')
        ->where('sections.1.type', 'contact')
        ->has('sections.1.records.services', 4));
});

it('turns a website enquiry into a new lead and alerts lead managers', function () {
    Notification::fake();
    $manager = $this->userWithRole(Role::LeadManager);

    $this->post(route('enquiry.store'), enquiry())->assertRedirect();

    $lead = Lead::sole();

    expect($lead->source)->toBe(LeadSource::Website)
        ->and($lead->status)->toBe(LeadStatus::New)
        ->and($lead->lead_number)->toStartWith('LD-')
        ->and($lead->consent_at)->not->toBeNull()
        ->and($lead->phone_normalized)->toBe('1806428212');

    Notification::assertSentTo($manager, NewLeadReceived::class);
});

it('validates the required fields and consent', function () {
    $this->post(route('enquiry.store'), enquiry(['name' => '', 'email' => 'bad', 'consent' => false, 'service_id' => (int) Service::max('id') + 1000]))
        ->assertSessionHasErrors(['name', 'email', 'consent', 'service_id']);

    expect(Lead::count())->toBe(0);
});

it('silently drops submissions that fill the honeypot', function () {
    $this->post(route('enquiry.store'), enquiry(['website' => 'http://spam.example']))->assertRedirect();

    expect(Lead::count())->toBe(0);
});

it('flags repeat enquiries as possible duplicates', function () {
    $this->post(route('enquiry.store'), enquiry());
    $this->post(route('enquiry.store'), enquiry(['email' => 'other@example.com', 'phone' => '01806428212']));

    [$first, $second] = Lead::orderBy('id')->get();

    expect($first->duplicate_of_id)->toBeNull()->and($second->duplicate_of_id)->toBe($first->id);
});

it('rate-limits the public form', function () {
    foreach (range(1, 5) as $i) {
        $this->post(route('enquiry.store'), enquiry(['email' => "p{$i}@example.com"]));
    }

    $this->post(route('enquiry.store'), enquiry(['email' => 'p6@example.com']))->assertTooManyRequests();
});

it('turns an Apply now popup submission into a lead with the academic details', function () {
    Notification::fake();
    $manager = $this->userWithRole(Role::LeadManager);

    $this->post(route('apply.store'), [
        'name' => 'Rafi Ahmed',
        'phone' => '01806428212',
        'last_academic' => 'HSC',
        'proficiency' => ['IELTS', 'PTE'],
        'description' => 'Interested in Australia.',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $lead = Lead::sole();

    expect($lead->source)->toBe(LeadSource::Website)
        ->and($lead->email)->toBeNull()
        ->and($lead->message)->toContain('Last academic: HSC', 'English proficiency: IELTS, PTE', 'Interested in Australia.');

    Notification::assertSentTo($manager, NewLeadReceived::class);
});

it('validates the Apply now popup', function () {
    $this->post(route('apply.store'), ['last_academic' => 'PhD', 'proficiency' => ['GRE']])
        ->assertSessionHasErrors(['name', 'phone', 'last_academic', 'proficiency.0']);

    expect(Lead::count())->toBe(0);
});

it('accepts Bangladeshi mobile numbers on the Apply now popup', function (string $typed) {
    $this->post(route('apply.store'), ['name' => 'Rafi', 'phone' => $typed])->assertSessionHasNoErrors();

    expect(Lead::sole()->phone)->toBe('01712345678');
})->with(['01712345678', '+880 1712-345678', '8801712345678']);

it('rejects other numbers on the Apply now popup', function (string $typed) {
    $this->post(route('apply.store'), ['name' => 'Rafi', 'phone' => $typed])->assertSessionHasErrors('phone');
})->with(['12345678901', '01212345678', '0171234567', '017123456789', '+44 7911 123456']);
