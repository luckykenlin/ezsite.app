$tenant = \App\Models\Tenant::factory()->withDomain('verify')->create();
$this->createTenantBusiness($tenant, ['name' => 'Verify Nails']);
$this->createTenantPage($tenant, [
    ['type' => 'heading', 'data' => ['content' => 'Open seven days', 'level' => 'h1']],
    ['type' => 'contact', 'data' => ['heading' => 'Visit us', 'intro' => 'Drop by any time.']],
]);

$page = visit($this->tenantUrl($tenant, '/'))
    ->assertSee('Open seven days')
    ->assertSee('Visit us')
    ->assertNoJavaScriptErrors();
$page->screenshot(fullPage: true, filename: 'verify-public-site-home');
dump($page->script('document.title'), $page->script('location.host'));
