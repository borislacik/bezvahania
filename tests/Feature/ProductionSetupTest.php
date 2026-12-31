<?php

use App\Models\Course;
use App\Models\Testimonial;
use Database\Seeders\ContentSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Storage;

it('reports the running release on both domains and the health check', function (string $url) {
    config(['app.release' => '20270101120000-abcdef123456']);

    $this->get($url)->assertOk()->assertHeader('X-Release', '20270101120000-abcdef123456');
})->with([
    'health check' => 'http://bezvahania.localhost/up',
    'website' => 'http://bezvahania.localhost/',
    'admin' => 'http://admin.bezvahania.localhost/login',
]);

it('sends no release header outside a production package', function () {
    $this->get('http://bezvahania.localhost/up')->assertOk()->assertHeaderMissing('X-Release');
});

it('never publishes the invented testimonials in production', function () {
    Storage::fake('public');
    $this->app->detectEnvironment(fn (): string => 'production');

    app(ContentSeeder::class)->run();

    expect(Testimonial::query()->count())->toBe(0)
        ->and(Course::query()->count())->toBeGreaterThan(0);
});

it('retries queued e-mails when the mail server is temporarily unavailable', function () {
    $command = collect(app(Schedule::class)->events())->first(fn ($event): bool => str_contains((string) $event->command, 'queue:work'))->command;

    expect($command)->toContain('--tries=5')->toContain('--backoff=60');
});
