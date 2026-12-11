\Illuminate\Support\Facades\Mail::fake();
$tenant = \App\Models\Tenant::factory()->withDomain('verify')->create();
$this->createTenantBusiness($tenant, ['name' => 'Verify Nails']);
\App\Models\User::factory()->memberOf($tenant)->create();
$this->createTenantPage($tenant, [
    ['type' => 'contact', 'data' => ['heading' => 'Visit us']],
]);

$page = visit($this->tenantUrl($tenant, '/'))
    ->assertSee('Visit us')
    ->type('name', 'Ada Verify')
    ->type('email', 'ada@example.com')
    ->type('message', 'Do you take walk-ins on Sunday?');
$page->screenshot(fullPage: true, filename: 'verify-lead-form-1-filled');
$page->press('Send message')
    ->assertSee('Thanks — we got your message and will be in touch.')
    ->assertNoJavaScriptErrors();
$page->screenshot(fullPage: true, filename: 'verify-lead-form-2-sent');

$lead = $this->runInTenant($tenant, fn () => \App\Models\Lead::query()->sole());
expect($lead->name)->toBe('Ada Verify')
    ->and($lead->email)->toBe('ada@example.com')
    ->and($lead->message)->toBe('Do you take walk-ins on Sunday?')
    ->and($lead->tenant_id)->toBe($tenant->id);
dump($lead->only(['id', 'tenant_id', 'name', 'email', 'source']));
\Illuminate\Support\Facades\Mail::assertSent(\App\Mail\NewEnquiry::class);
\Illuminate\Support\Facades\Mail::assertSent(\App\Mail\EnquiryReceipt::class);
