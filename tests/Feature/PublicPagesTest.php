<?php

use App\Models\Course;
use App\Models\Faq;
use App\Models\Page;
use Database\Seeders\ContentSeeder;

beforeEach(function () {
    $this->seed(ContentSeeder::class);
});

it('renders every public page', function (string $route, array $parameters = []) {
    $this->get(route($route, $parameters))
        ->assertOk()
        ->assertSee('<html lang="sk">', escape: false)
        ->assertSee('<link rel="canonical"', escape: false)
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
})->with([
    'home' => ['home'],
    'workshop detail' => ['workshops.show', ['course' => 'kpr-a-aed']],
    'booking' => ['booking.create'],
    'privacy' => ['legal.privacy'],
    'terms' => ['legal.terms'],
    'cancellation' => ['legal.cancellation'],
    'withdrawal' => ['legal.withdrawal'],
]);

it('shows the contact phone and e-mail, never the automatic booking address', function (string $route) {
    $this->get(route($route))
        ->assertOk()
        ->assertSee('+421 915 918 386')
        ->assertSee('href="tel:+421915918386"', escape: false)
        ->assertSee('href="mailto:info@bezvahania.sk"', escape: false)
        ->assertDontSee('rezervacie@bezvahania.sk');
})->with(['home', 'booking.create', 'legal.terms']);

it('is a one-pager: the menu links to home page sections from every page', function (string $route, array $parameters = []) {
    $response = $this->get(route($route, $parameters))->assertOk();

    foreach (['workshopy', 'lektor', 'otazky', 'kontakt'] as $section) {
        $response->assertSee('href="http://bezvahania.localhost#'.$section.'"', escape: false);
    }
})->with([
    'home' => ['home'],
    'booking' => ['booking.create'],
    'workshop detail' => ['workshops.show', ['course' => 'kpr-a-aed']],
    'legal' => ['legal.privacy'],
]);

it('has a section for every menu item on the home page', function () {
    $response = $this->get(route('home'))->assertOk();

    foreach (['workshopy', 'lektor', 'otazky', 'kontakt'] as $section) {
        $response->assertSee('id="'.$section.'"', escape: false);
    }
});

it('redirects the former separate pages to their home page section', function (string $path, string $section) {
    $this->get('http://bezvahania.localhost'.$path)
        ->assertStatus(301)
        ->assertRedirect('http://bezvahania.localhost/#'.$section);
})->with([
    ['/workshopy', 'workshopy'],
    ['/o-lektorovi', 'lektor'],
    ['/caste-otazky', 'otazky'],
    ['/kontakt', 'kontakt'],
]);

it('shows active workshops and hides inactive ones', function () {
    $inactive = Course::factory()->inactive()->create(['name' => 'Skrytý workshop']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('KPR a záchrana života s AED')
        ->assertDontSee('Skrytý workshop');

    $this->get(route('workshops.show', $inactive))->assertNotFound();
});

it('lists the workshops in the agreed order', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder(['Prvá pomoc doma a na cestách', 'KPR a záchrana života s AED', 'Taktická prvá pomoc v kríze']);
});

it('preselects the first workshop in the booking form when none is chosen', function () {
    $firstWorkshop = Course::query()->where('slug', 'prva-pomoc-doma-a-na-cestach')->sole();

    expect($firstWorkshop->is_featured)->toBeTrue();

    $html = (string) $this->get(route('booking.create'))->assertOk()->getContent();

    expect($html)->toMatch('/value="'.$firstWorkshop->id.'"[^>]*checked/s');
});

it('renders the workshop detail with Course structured data', function () {
    $this->get(route('workshops.show', 'kpr-a-aed'))
        ->assertOk()
        ->assertSee('KPR a záchrana života s AED')
        ->assertSee('"@type":"Course"', escape: false)
        ->assertSee('"priceCurrency":"EUR"', escape: false)
        ->assertSee(route('booking.create', ['workshop' => 'kpr-a-aed']), escape: false);
});

it('shows all FAQs on the home page with FAQPage structured data', function () {
    $response = $this->get(route('home'))->assertOk()->assertSee('"@type":"FAQPage"', escape: false);

    foreach (Faq::query()->active()->get() as $faq) {
        $response->assertSee(e($faq->question), escape: false);
    }

    expect(Faq::query()->active()->count())->toBeGreaterThan(4);
});

it('renders legal page content from the admin and a fallback when empty', function () {
    $this->get(route('legal.privacy'))->assertOk()
        ->assertSee('Ochrana osobných údajov a používanie cookies')
        ->assertSee('Google Analytics');

    Page::query()->where('key', 'privacy')->update(['content' => null]);
    $this->get(route('legal.privacy'))->assertOk()->assertSee('info@bezvahania.sk');

    Page::query()->where('key', 'privacy')->update(['content' => ['sk' => '<h2>Prevádzkovateľ</h2><p>Text GDPR</p>']]);
    $this->get(route('legal.privacy'))->assertOk()->assertSee('<h2>Prevádzkovateľ</h2>', escape: false);
});

it('serves a sitemap with all public pages and workshops', function () {
    $response = $this->get(route('sitemap'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

    foreach (['home', 'booking.create', 'legal.privacy', 'legal.terms', 'legal.cancellation', 'legal.withdrawal'] as $route) {
        $response->assertSee('<loc>'.route($route).'</loc>', escape: false);
    }

    $response->assertDontSee('/o-lektorovi')->assertDontSee('/caste-otazky')->assertDontSee('/kontakt<');

    $response->assertSee('<loc>'.route('workshops.show', 'kpr-a-aed').'</loc>', escape: false);
});

it('blocks robots outside production and allows them in production', function () {
    $this->get(route('robots'))->assertOk()->assertSee('Disallow: /');

    $this->app->detectEnvironment(fn () => 'production');

    $this->get(route('robots'))
        ->assertOk()
        ->assertSee('Allow: /')
        ->assertSee('Sitemap: '.route('sitemap'));
});

it('does not index pages outside production', function () {
    $this->get(route('home'))->assertSee('<meta name="robots" content="noindex, nofollow" />', escape: false);
});

it('redirects www to the bare domain', function () {
    $this->get('http://www.bezvahania.localhost/obchodne-podmienky?x=1')
        ->assertStatus(301)
        ->assertRedirect('http://bezvahania.localhost/obchodne-podmienky?x=1');
});

it('sends HSTS only over HTTPS', function () {
    $this->get(route('home'))->assertHeaderMissing('Strict-Transport-Security');
    $this->get('https://bezvahania.localhost/')->assertHeader('Strict-Transport-Security');
});

it('uses only WebP images for content', function () {
    $html = $this->get(route('home'))->getContent();

    preg_match_all('/<img[^>]+src="([^"]+)"/', (string) $html, $matches);

    expect($matches[1])->not->toBeEmpty();
    foreach ($matches[1] as $src) {
        expect($src)->toEndWith('.webp');
    }
});

it('describes the group as 2 to 4 people, while the booking form also accepts a single person', function () {
    $this->get(route('home'))->assertOk()->assertSee('2 – 4')->assertDontSee('1 – 4')->assertDontSee('1 až 4');

    $html = (string) $this->get(route('booking.create'))->assertOk()->getContent();
    expect($html)->toMatch('/name="participants"[^>]*min="1"[^>]*max="4"/s');
});

it('uses the designer logo as inline SVG and favicons made from its emblem', function () {
    $html = (string) $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-testid="site-logo"', escape: false)
        ->assertSee('/favicon.ico', escape: false)
        ->assertSee('/favicon.svg', escape: false)
        ->assertSee('/apple-touch-icon.png', escape: false)
        ->getContent();

    // Header (with the tagline) and footer (without it): the name follows the text colour, the emblem keeps the logo red.
    expect(substr_count($html, 'viewBox="0 0 2289.89 582.38"'))->toBe(2)
        ->and(substr_count($html, '<g fill="currentColor">'))->toBe(2)
        ->and($html)->toContain('M728.76,288.49')
        ->toContain('fill="#d23a2e"');

    foreach (['favicon.ico', 'favicon.svg', 'favicon.png', 'apple-touch-icon.png'] as $file) {
        expect(filesize(public_path($file)))->toBeGreaterThan(0);
    }

    expect(getimagesize(public_path('apple-touch-icon.png'))[0])->toBe(180)
        ->and(file_get_contents(public_path('favicon.svg')))->toBe(file_get_contents(resource_path('svg/brand/emblem.svg')));
});

it('redirects the former legal page addresses', function () {
    $this->get('/podmienky-rezervacie')->assertMovedPermanently()->assertRedirect(route('legal.terms'));
    $this->get('/cookies')->assertMovedPermanently()->assertRedirect(route('legal.privacy'));
});

it('lists the legal pages and the cookie settings in the footer', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder(['Obchodné podmienky', 'Storno podmienky', 'Ochrana osobných údajov a cookies', __('site.footer.cookie_settings')])
        ->assertDontSee('Zásady používania cookies');
});

it('shows the operator cancellation terms and keeps them when seeding again', function () {
    $this->get(route('legal.cancellation'))->assertOk()
        ->assertSee('<h2>1. Zrušenie alebo presun termínu zákazníkom</h2>', escape: false)
        ->assertSee('3 až 6 kalendárnych dní pred termínom: storno poplatok 20 % z dohodnutej ceny.')
        ->assertSee('<h2>4. Spoločné ustanovenia</h2>', escape: false);

    Page::query()->where('key', 'cancellation')->sole()->update(['content' => '<p>Upravené v admine</p>']);
    $this->seed(ContentSeeder::class);

    expect(Page::query()->where('key', 'cancellation')->sole()->content)->toBe('<p>Upravené v admine</p>');
});

it('answers how to cancel a workshop in the FAQ', function () {
    $this->get(route('home'))->assertOk()->assertSee('Môžem termín zrušiť alebo presunúť?');
});

it('shows the operator privacy and cookies text', function () {
    $this->get(route('legal.privacy'))->assertOk()
        ->assertSee('<h2>1. Prevádzkovateľ osobných údajov</h2>', escape: false)
        ->assertSee('Okresný úrad Bratislava, č. 110-317766')
        ->assertSee('Studenohorská 2061/17, 841 03 Bratislava<br />', escape: false)
        ->assertSee('anonymizujeme 3 roky po termíne workshopu')
        ->assertSee('<h2>9. Používanie cookies</h2>', escape: false)
        ->assertSee('href="https://dataprotection.gov.sk/"', escape: false)
        ->assertDontSee('Text sa pripravuje');
});

it('shows the operator terms and refers to the cancellation terms', function () {
    $this->get(route('legal.terms'))->assertOk()
        ->assertSee('<h2>1. Identifikácia poskytovateľa</h2>', escape: false)
        ->assertSee('<h2>7. Zmena termínu a zrušenie workshopu</h2>', escape: false)
        ->assertSee('href="/storno-podmienky"', escape: false)
        ->assertSee('href="/ochrana-osobnych-udajov"', escape: false)
        ->assertSee('<h2>14. Záverečné ustanovenia</h2>', escape: false);

    $this->get('/storno-podmienky')->assertOk();
    $this->get('/ochrana-osobnych-udajov')->assertOk();
});

it('publishes the model withdrawal form linked from the terms and the footer', function () {
    $this->get(route('legal.withdrawal'))->assertOk()
        ->assertSee('Vzorový formulár na odstúpenie od zmluvy uzavretej na diaľku')
        ->assertSee('Komu: Boris Lacík, Studenohorská 2061/17, 841 03 Bratislava, info@bezvahania.sk')
        ->assertSee('* Nehodiace sa prečiarknite.');

    $this->get(route('legal.terms'))->assertOk()->assertSee('href="/odstupenie-od-zmluvy"', escape: false);
    $this->get(route('home'))->assertOk()->assertSee('href="'.route('legal.withdrawal').'"', escape: false);
});
