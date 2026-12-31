<?php

use App\Models\Course;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Providers\AppServiceProvider;
use Database\Seeders\ContentSeeder;
use Illuminate\Http\Middleware\TrustProxies;

beforeEach(function () {
    $this->seed(ContentSeeder::class);
});

it('renders the home page in Slovak with the seeded content', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<html lang="sk">', escape: false)
        ->assertSee(__('site.home.title_highlight'))
        ->assertSee(Course::query()->where('slug', 'kpr-a-aed')->value('slug'))
        ->assertSee(TeamMember::query()->value('name'))
        ->assertSee(e(Testimonial::query()->value('author')), escape: false)
        ->assertSee(__('cookies.title'));
});

it('renders the SEO tags from the admin', function () {
    Page::query()->where('key', 'home')->update([
        'seo_title' => ['sk' => 'Vlastný titulok z adminu'],
        'seo_description' => ['sk' => 'Vlastný popis z adminu'],
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<title>Vlastný titulok z adminu | Bez váhania</title>', escape: false)
        ->assertSee('<meta name="description" content="Vlastný popis z adminu" />', escape: false)
        ->assertSee('<meta property="og:title" content="Vlastný titulok z adminu | Bez váhania" />', escape: false)
        ->assertSee('<link rel="canonical" href="http://bezvahania.localhost" />', escape: false)
        ->assertSee('"@type":"LocalBusiness"', escape: false)
        ->assertSee('<meta property="og:image" content="', escape: false);
});

it('exposes the health check endpoint', function () {
    $this->get('/up')->assertOk();
});

it('shows the three pillars before the workshops and answers how a workshop runs in the FAQ', function () {
    $pillars = __('site.home.pillars');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-testid="pillars"', escape: false)
        ->assertSeeInOrder([
            __('site.home.fact_title'),
            __('site.home.pillars_title'),
            ...array_column($pillars, 'title'),
            __('site.home.workshops_title'),
            __('site.home.faq_title'),
            'Ako prebieha workshop?',
        ])
        ->assertDontSee('id="ako-prebieha"', escape: false);
});

it('shows all instructor photos, the main one first, with dots to switch them', function () {
    $response = $this->get(route('home'))->assertOk();

    $response->assertSeeInOrder(['team/instructor.webp', 'team/instructor-field.webp', 'team/instructor-2.webp'], escape: false)
        ->assertSee(__('site.home.instructor_photo_show', ['number' => 3]));

    TeamMember::query()->update(['gallery' => null]);

    $this->get(route('home'))->assertOk()
        ->assertSee('team/instructor.webp', escape: false)
        ->assertDontSee(__('site.home.instructor_photo_show', ['number' => 1]));
});

it('hides the Facebook link by default and shows it once the address is set', function () {
    $url = 'https://www.facebook.com/profile.php?id=61596209436961';

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee(__('site.home.contact_facebook'))
        ->assertDontSee('facebook.com', escape: false);

    Setting::put(['social_facebook' => $url]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('href="'.e($url).'"', escape: false)
        ->assertSee(__('site.home.contact_facebook'))
        ->assertSee('"sameAs":["'.$url.'"]', escape: false);
});

it('shows the business details in the footer by default', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder(['Boris Lacík', 'IČO: 54842280', 'DIČ: 1077502657', 'Nie som platiteľ DPH', 'Studenohorská 2061/17, 841 03 Bratislava']);
});

it('introduces the instructor and keeps the hero without key figures', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Boris Lacík')
        ->assertSee('Profesionálny hasič a zdravotnícky záchranár')
        ->assertSee(__('site.home.instructor_badge_value'))
        ->assertSee('9+')
        ->assertDontSee('rokov v záchrannej službe');
});

it('shows the workshop cards without the equipment row, the equipment stays on the workshop detail', function () {
    $course = Course::query()->where('slug', 'kpr-a-aed')->sole();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee($course->short_description)
        ->assertSee('cca 2 hodiny')
        ->assertDontSee(__('site.common.equipment').':')
        ->assertDontSee($course->equipment);

    $this->get(route('workshops.show', $course))
        ->assertOk()
        ->assertSee($course->equipment);
});

it('shows the instructor bio as paragraphs without the credential cards', function () {
    TeamMember::query()->sole()->update(['bio' => "Prvý odsek.\nDruhý odsek."]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder(['<p>Prvý odsek.</p>', '<p>Druhý odsek.</p>'], escape: false)
        ->assertDontSee('Prax z terénu')
        ->assertDontSee('Prednemocničná starostlivosť');
});

it('renders Markdown links in FAQ answers safely and keeps plain text in the structured data', function () {
    $faq = Faq::query()->get()->firstOrFail(fn (Faq $item): bool => $item->question === 'Môžem termín zrušiť alebo presunúť?');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<a href="/storno-podmienky">storno podmienkach</a>', escape: false)
        ->assertSee('"text":"Áno. Napíšte mi e-mail', escape: false)
        ->assertDontSee('[storno podmienkach]');

    $faq->update(['answer' => "Prvý riadok <b>tučne</b>\n[zlý](javascript:alert(1)) a [dobrý](https://example.com)"]);

    expect($faq->answerHtml()->toHtml())
        ->toContain('Prvý riadok &lt;b&gt;tučne&lt;/b&gt;<br />')
        ->toContain('<a href="https://example.com">dobrý</a>')
        ->not->toContain('javascript:')
        ->and($faq->answerText())->toBe("Prvý riadok <b>tučne</b>\nzlý a dobrý");
});

it('hides the hero pills on phones', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('class="hidden flex-wrap items-center gap-2 pb-6 md:flex xl:hidden" data-testid="hero-pills"', escape: false);
});

it('trusts the forwarded scheme and host only when trusted proxies are configured', function () {
    $headers = ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Port' => '443'];

    $this->get('/', $headers)->assertOk()->assertDontSee('https://bezvahania.localhost/rezervacia', escape: false);

    config(['app.trusted_proxies' => '*']);
    (new AppServiceProvider(app()))->boot();

    $this->get('/', $headers)->assertOk()->assertSee('https://bezvahania.localhost/rezervacia', escape: false);

    TrustProxies::flushState();
});

it('underlines the hero highlight with a brush stroke', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-testid="hero-brush"', escape: false);
});

it('links both the photo and the title of a workshop card to the workshop page', function () {
    $html = (string) $this->get(route('home'))->assertOk()->getContent();
    $url = route('workshops.show', 'kpr-a-aed');

    expect(substr_count($html, 'href="'.$url.'"'))->toBeGreaterThanOrEqual(2)
        ->and($html)->toMatch('/<a\s+href="'.preg_quote($url, '/').'"[^>]*tabindex="-1"[^>]*data-testid="course-photo-link"/s');

    $this->get($url)->assertOk()->assertSee('KPR a záchrana života s AED');
});

it('shows no workshop badge anywhere and the duration among the card details', function () {
    $home = (string) $this->get(route('home'))->assertOk()->getContent();
    $card = substr($home, (int) strpos($home, 'data-testid="course-card"'));

    expect($card)->toMatch('/data-testid="course-duration".*cca 2 hodiny/s')
        ->and($home)->not->toContain('Kľúčový')
        ->not->toContain('data-testid="course-badge"');

    $this->get(route('booking.create'))->assertOk()->assertDontSee('Kľúčový');
    $this->get(route('workshops.show', 'kpr-a-aed'))->assertOk()
        ->assertDontSee('Kľúčový')
        ->assertDontSee('data-testid="course-badge"', escape: false);
});

it('shows the fixed mobile booking button on the website but not on the booking page', function () {
    $this->get(route('home'))->assertOk()->assertSee('data-testid="mobile-booking-bar"', escape: false);
    $this->get(route('workshops.show', 'kpr-a-aed'))->assertOk()
        ->assertSee('data-testid="mobile-booking-bar"', escape: false)
        ->assertSee(route('booking.create', ['workshop' => 'kpr-a-aed']).'#rezervacia', escape: false);

    $this->get(route('booking.create'))->assertOk()
        ->assertDontSee('data-testid="mobile-booking-bar"', escape: false)
        ->assertSee('data-testid="booking-progress-bar"', escape: false);
});

it('has a "Čo sa naučíte" link under the text of each workshop card', function () {
    $html = (string) $this->get(route('home'))->assertOk()->getContent();

    expect(substr_count($html, 'data-testid="course-detail-link"'))->toBe(3)
        ->and($html)->toMatch('/href="'.preg_quote(route('workshops.show', 'kpr-a-aed'), '/').'"[^>]*data-testid="course-detail-link"/s');
});

it('shows the full-width hero photo on wide screens and the photo card below 1280 px', function () {
    $html = (string) $this->get(route('home'))->assertOk()->getContent();

    expect($html)->toContain('[mask-image:linear-gradient(to_right,transparent,black_45%)] xl:block')
        ->toContain('data-testid="hero-full"')
        ->not->toContain('-scale-x-100')
        ->and(substr_count($html, 'width="1600"'))->toBe(2)
        ->and($html)
        ->toContain('<div class="relative lg:col-span-5 lg:mt-7 xl:hidden">')
        ->toContain('md:flex xl:hidden" data-testid="hero-pills"')
        ->and(substr_count($html, '<h1'))->toBe(1);

    $this->get(route('home', ['navrh' => 'hero']))->assertOk();
});

it('hides the section badges on phones and titles the instructor section "Váš lektor" there', function () {
    $html = (string) $this->get(route('home'))->assertOk()->getContent();

    expect(substr_count($html, 'class="eyebrow bg-surface-container text-primary max-lg:hidden"'))->toBeGreaterThanOrEqual(3)
        ->and($html)->toContain('class="eyebrow bg-surface-container-lowest text-primary max-lg:hidden"')
        ->and($html)->toMatch('/<span class="lg:hidden">\s*'.preg_quote(__('site.home.instructor_eyebrow'), '/').'\s*<\/span>\s*<span class="max-lg:hidden">\s*Boris Lacík/')
        ->and($html)->toMatch('/data-testid="instructor-role">\s*<span class="text-on-surface lg:hidden">\s*Boris Lacík –\s*<\/span>\s*<span class="text-primary">/');
});

it('shows the detailed text and SEO of the first aid at home workshop', function () {
    $this->get(route('workshops.show', 'prva-pomoc-doma-a-na-cestach'))
        ->assertOk()
        ->assertSee('<title>Kurz prvej pomoci doma a na cestách v Bratislave | Bez váhania</title>', escape: false)
        ->assertSee('<h3>Čo sa naučíte</h3>', escape: false)
        ->assertSee('Hovor na linku tiesňového volania 155 alebo 112')
        ->assertDontSee('špecifiká prvej pomoci u malých detí');
});

it('shows the detailed text and SEO of the tactical first aid workshop', function () {
    $this->get(route('workshops.show', 'takticka-prva-pomoc'))
        ->assertOk()
        ->assertSee('<title>Kurz taktickej prvej pomoci (MARCH, turniket) v Bratislave | Bez váhania</title>', escape: false)
        ->assertSee('Protokol MARCH')
        ->assertSee('Cvičné turnikety, izraelské obväzy, trenažér na tamponádu rany, chest seal, IFAK');
});

it('shows the detailed text and SEO of the KPR and AED workshop', function () {
    $this->get(route('workshops.show', 'kpr-a-aed'))
        ->assertOk()
        ->assertSee('<title>Kurz KPR a AED v Bratislave – resuscitácia podľa ERC | Bez váhania</title>', escape: false)
        ->assertSee('rozlíšiť gasping od')
        ->assertSee('Resuscitačná figurína s vyhodnotením resuscitácie, cvičný AED');
});

it('labels the company offer with a badge and limits it to six people', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('class="eyebrow bg-surface-container text-primary" data-testid="company-offer-badge"', escape: false)
        ->assertSee('Najviac 6 ľudí');
});
