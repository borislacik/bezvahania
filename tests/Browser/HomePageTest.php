<?php

use App\Models\ContactMessage;
use App\Models\Testimonial;

it('shows the home page without JavaScript errors', function () {
    visit('/')
        ->assertSee(__('site.home.title_highlight'))
        ->assertNoJavaScriptErrors();
});

it('loads the self-hosted brand fonts', function () {
    $page = visit('/');

    $loaded = $page->script(<<<'JS'
        () => document.fonts.ready.then(() => [...document.fonts]
            .filter((font) => font.status === 'loaded')
            .map((font) => font.family.replaceAll('"', '')))
        JS);

    expect($loaded)->toContain('Space Grotesk', 'Work Sans');
});

it('renders Slovak letters with the brand fonts, not a fallback font', function () {
    $page = visit('/');

    // Faces covering Latin Extended-A (č, š, ľ, ť, ž, ň…) must be loaded for both brand fonts.
    $extended = $page->script(<<<'JS'
        () => document.fonts.ready
            .then(() => Promise.all([
                document.fonts.load('400 16px "Work Sans"', 'čšľťžň'),
                document.fonts.load('700 16px "Space Grotesk"', 'ČŠĽŤŽŇ'),
            ]))
            .then(() => [...new Set([...document.fonts]
                .filter((font) => font.status === 'loaded' && font.unicodeRange.includes('U+100-'))
                .map((font) => font.family.replaceAll('"', '')))])
        JS);

    expect($extended)->toContain('Work Sans', 'Space Grotesk');
});

it('renders every public page without JavaScript errors', function () {
    $pages = visit(['/', '/workshopy/kpr-a-aed', '/rezervacia', '/ochrana-osobnych-udajov', '/obchodne-podmienky', '/storno-podmienky', '/odstupenie-od-zmluvy']);

    $pages->assertNoJavaScriptErrors()->assertNoConsoleLogs();
});

it('stores the cookie choice and keeps analytics off after rejecting', function () {
    $page = visit('/')
        ->assertVisible('[data-testid="cookie-banner"]')
        ->click(__('cookies.reject'))
        ->assertMissing('[data-testid="cookie-banner"]');

    $consent = $page->script("() => JSON.parse(localStorage.getItem('bv-cookie-consent'))");

    expect($consent['analytics'])->toBeFalse()
        ->and($page->script('() => window.__bvGaLoaded === true'))->toBeFalse();
});

it('sends a message from the contact box on the home page', function () {
    visit('/')
        ->click('[data-cookie-reject]')
        ->type('#cta-name', 'Ján Návštevník')
        ->type('#cta-email', 'jan@example.com')
        ->type('#cta-phone', '+421 905 111 222')
        ->type('#cta-message', 'Dobrý deň, mali by ste voľno aj v sobotu?')
        ->press(__('contact.submit'))
        ->assertSee(__('contact.sent'))
        ->assertNoJavaScriptErrors();

    expect(ContactMessage::query()->where('email', 'jan@example.com')->value('phone'))->toBe('+421 905 111 222');
});

it('scrolls to the home page section from the menu, also from another page', function () {
    $page = visit('/rezervacia')
        ->click('[data-cookie-reject]')
        ->click('header nav [data-nav="otazky"]')
        ->assertPathIs('/')
        ->assertSee(__('site.home.faq_title'));

    $page->wait(1);
    $top = $page->script("() => Math.round(document.getElementById('otazky').getBoundingClientRect().top)");
    expect($top)->toBeLessThan(200)->toBeGreaterThan(-50);

    $page->click('header nav [data-nav="kontakt"]');
    $page->wait(1);
    $top = $page->script("() => Math.round(document.getElementById('kontakt').getBoundingClientRect().top)");
    expect($top)->toBeLessThan(200)->toBeGreaterThan(-50);
    $page->assertNoJavaScriptErrors();
});

it('lights the pillars up one after another while scrolling and lands on the workshops from the menu', function () {
    $page = visit('/rezervacia')
        ->resize(1366, 768)
        ->click('[data-cookie-reject]');

    $page->click('header nav [data-nav="workshopy"]')->assertPathIs('/');
    $page->wait(1.5);

    $top = $page->script("() => Math.round(document.getElementById('workshopy').getBoundingClientRect().top)");
    expect($top)->toBeLessThan(200)->toBeGreaterThan(-50);

    // Scrolls so that the top of pillar $index is at $fraction of the screen height and counts the lit pillars.
    $lit = fn (int $index, float $fraction): int => $page->script(<<<JS
        async () => {
            const item = document.querySelectorAll('[data-pillar]')[{$index}];
            const y = item.getBoundingClientRect().top + window.scrollY - window.innerHeight * {$fraction};
            window.scrollTo({ top: y, behavior: 'instant' });
            window.dispatchEvent(new Event('scroll'));
            await new Promise((resolve) => setTimeout(resolve, 100));
            return document.querySelectorAll('[data-testid="pillars"] .pillar-item.is-added').length;
        }
        JS);

    expect($lit(0, 1.2))->toBe(0)
        ->and($lit(0, 0.8))->toBe(1)
        ->and($lit(2, 0.5))->toBe(3);

    // No slowed scrolling: the section moves exactly with the page.
    $moved = $page->script(<<<'JS'
        () => {
            const pillars = document.getElementById('preco');
            const before = pillars.getBoundingClientRect().top;
            window.scrollBy({ top: 150, behavior: 'instant' });
            return Math.round(before - pillars.getBoundingClientRect().top);
        }
        JS);
    expect($moved)->toBe(150);
    $page->assertNoJavaScriptErrors();
});

it('shows two testimonials next to the FAQ and switches to the next ones', function () {
    Testimonial::factory()->count(2)->create(['is_active' => true]);

    $page = visit('/')
        ->resize(1366, 768)
        ->click('[data-cookie-reject]');

    $visible = "() => [...document.querySelectorAll('[data-testid=\"testimonials\"] [data-testimonial-page]')]
        .filter((item) => item.offsetParent !== null).map((item) => item.dataset.testimonialPage)";

    expect($page->script($visible))->toBe(['0', '0']);

    $page->click('[aria-label="'.__('site.home.testimonials_page', ['page' => 2]).'"]');

    expect($page->script($visible))->toBe(['1', '1']);
    $page->assertNoJavaScriptErrors();
});

it('closes the cookie settings opened from the footer after a choice', function () {
    $page = visit('/')
        ->click('[data-cookie-reject]')
        ->assertMissing('[data-testid="cookie-banner"]');

    $page->click('footer [data-cookie-settings]')
        ->assertVisible('[data-testid="cookie-banner"]')
        ->click(__('cookies.accept_all'))
        ->assertMissing('[data-testid="cookie-banner"]');

    $page->click('footer [data-cookie-settings]')
        ->click(__('cookies.save'))
        ->assertMissing('[data-testid="cookie-banner"]');

    $page->click('footer [data-cookie-settings]')
        ->click('[data-cookie-close]')
        ->assertMissing('[data-testid="cookie-banner"]')
        ->assertNoJavaScriptErrors();
});

it('switches the instructor photos with the dots', function () {
    $page = visit('/')->resize(1366, 768)->click('[data-cookie-reject]');

    $visible = <<<'JS'
        () => [...document.querySelectorAll('[data-testid="instructor-photos"] img')]
            .findIndex((img) => getComputedStyle(img).opacity === '1')
        JS;

    $page->click('[aria-label="'.__('site.home.instructor_photo_show', ['number' => 3]).'"]');
    $page->wait(1);

    expect($page->script($visible))->toBe(2);
    $page->assertNoJavaScriptErrors();
});

it('lines up the blocks of the workshop cards on desktop', function () {
    $page = visit('/')->resize(1366, 900);

    $tops = $page->script(<<<'JS'
        () => [...document.querySelectorAll('[data-testid="course-card"]')].map((card) => [...card.children]
            .map((block) => Math.round(block.getBoundingClientRect().top - card.getBoundingClientRect().top)))
        JS);

    expect($tops)->toHaveCount(3)
        ->and(array_column($tops, 3))->each->toBe($tops[0][3])
        ->and(array_column($tops, 5))->each->toBe($tops[0][5]);
    $page->assertNoJavaScriptErrors();
});

it('shows the FAQ before the testimonials on phones and beside them on desktop', function () {
    $page = visit('/')->resize(375, 812);
    $order = "() => document.getElementById('otazky').getBoundingClientRect().top < document.getElementById('skusenosti').getBoundingClientRect().top";

    expect($page->script($order))->toBeTrue();

    $page->resize(1366, 900);
    $side = "() => document.getElementById('otazky').getBoundingClientRect().left < document.getElementById('skusenosti').getBoundingClientRect().left";
    expect($page->script($side))->toBeTrue();
    $page->assertNoJavaScriptErrors();
});

it('switches the instructor photos with a finger swipe', function () {
    $page = visit('/')->resize(375, 812);

    $swipe = <<<'JS'
        (from, to) => {
            const box = document.querySelector('[data-testid="instructor-photos"]');
            const touch = (x) => new Touch({ identifier: 1, target: box, clientX: x, clientY: 200 });
            box.dispatchEvent(new TouchEvent('touchstart', { touches: [touch(from)], changedTouches: [touch(from)], bubbles: true }));
            box.dispatchEvent(new TouchEvent('touchend', { touches: [], changedTouches: [touch(to)], bubbles: true }));
            return Alpine.$data(box).current;
        }
        JS;

    expect($page->script("() => ({$swipe})(300, 100)"))->toBe(1)
        ->and($page->script("() => ({$swipe})(100, 300)"))->toBe(0)
        ->and($page->script("() => ({$swipe})(100, 300)"))->toBe(2)
        ->and($page->script("() => ({$swipe})(200, 180)"))->toBe(2);
    $page->assertNoJavaScriptErrors();
});

it('fills in the company enquiry but keeps a message already written', function () {
    visit('/')
        ->click('[data-cookie-reject]')
        ->click('[data-testid="company-offer-cta"]')
        ->assertValue('#cta-message', __('contact.company_outline'))
        ->fill('#cta-message', 'Moja vlastná správa')
        ->click('[data-testid="company-offer-cta"]')
        ->assertValue('#cta-message', 'Moja vlastná správa')
        ->assertNoJavaScriptErrors();
});

it('always starts with the first instructor photo when the section comes into view', function () {
    $page = visit('/')->resize(1366, 768)->click('[data-cookie-reject]');
    $scroll = fn (string $target) => $page->script("document.querySelector('{$target}').scrollIntoView({ block: 'center', behavior: 'instant' })");
    $visible = fn () => $page->script("[...document.querySelectorAll('[data-photo]')].findIndex((photo) => photo.classList.contains('opacity-100'))");

    // Longer than one 6 s step at the top of the page: nothing may change out of sight.
    $page->wait(6.5);
    expect($visible())->toBe(0);

    $scroll('[data-testid="instructor-photos"]');
    $page->wait(6.8);
    expect($visible())->toBe(1);

    $scroll('[data-testid="hero"]');
    $page->wait(0.5);
    expect($visible())->toBe(0);
});
