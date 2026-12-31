<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Faq;
use App\Models\Page;
use App\Models\TeamMember;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Initial website content taken from the Stitch design (adjusted to docs/decisions.md).
 * Everything here is editable in the admin. Texts marked as placeholders must be replaced
 * by the operator before launch (instructor, testimonials, prices).
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->courses();
        $this->team();
        $this->faqs();

        // The bundled testimonials are invented examples, they must never be published.
        if (! app()->isProduction()) {
            $this->testimonials();
        }

        $this->pages();
    }

    private function courses(): void
    {
        $courses = [
            [
                'slug' => 'prva-pomoc-doma-a-na-cestach',
                'name' => 'Prvá pomoc doma a na cestách',
                'badge' => 'Univerzálny',
                'short_description' => 'Najčastejšie úrazy a akútne stavy: bezvedomie a dusenie, krvácanie a popáleniny, zlomeniny, ale aj epileptický záchvat či anafylaktický šok. Naučíte sa spoznať srdcový infarkt a náhlu cievnu mozgovú príhodu a prečo pri nich ide o čas. Prakticky a na modelových situáciách.',
                'description' => file_get_contents(database_path('seeders/content/courses/prva-pomoc-doma-a-na-cestach.html')),
                'seo_title' => 'Kurz prvej pomoci doma a na cestách v Bratislave',
                'seo_description' => 'Praktický kurz prvej pomoci u vás doma: krvácanie, bezvedomie, dusenie, popáleniny, infarkt, NCMP aj dopravná nehoda. Skupina 2 – 4 osoby, Bratislava a okolie.',
                'duration_label' => 'cca 3,5 – 4 hodiny',
                'duration_minutes' => 240,
                'equipment' => 'Obväzový materiál, figurína na nácvik pri dusení, cvičné adrenalínové pero',
                'price' => 200,
                'image' => 'workshop-family.webp',
                'is_featured' => true,
                'is_bundled' => true,
            ],
            [
                'slug' => 'kpr-a-aed',
                'name' => 'KPR a záchrana života s AED',
                'badge' => 'Kľúčový',
                'short_description' => 'Okamžitá reakcia pri zastavení obehu. Nácvik kvalitných kompresií hrudníka, bezpečné použitie defibrilátora AED a správny postup podľa najnovších odporúčaní Európskej resuscitačnej rady.',
                'description' => file_get_contents(database_path('seeders/content/courses/kpr-a-aed.html')),
                'seo_title' => 'Kurz KPR a AED v Bratislave – resuscitácia podľa ERC',
                'seo_description' => 'Praktický kurz KPR u vás doma podľa ERC: rozpoznanie zastavenia obehu, kompresie hrudníka na figuríne a použitie AED. Skupina 2 – 4 osoby, Bratislava a okolie.',
                'duration_label' => 'cca 2 hodiny',
                'duration_minutes' => 120,
                'equipment' => 'Resuscitačná figurína s vyhodnotením resuscitácie, cvičný AED',
                'price' => 200,
                'image' => 'workshop-cpr.webp',
                'is_featured' => false,
                'is_bundled' => true,
            ],
            [
                'slug' => 'takticka-prva-pomoc',
                'name' => 'Taktická prvá pomoc v kríze',
                'badge' => 'Špecializovaný',
                'short_description' => 'Život ohrozujúce úrazy v krízovom prostredí a prístup k zranenému podľa protokolu MARCH. Správne použitie turniketu, chest sealu či tamponáda rany. Čo nesmie chýbať v dobrom IFAKu a aký je postup pri veľkom množstve zranených.',
                'description' => file_get_contents(database_path('seeders/content/courses/takticka-prva-pomoc.html')),
                'seo_title' => 'Kurz taktickej prvej pomoci (MARCH, turniket) v Bratislave',
                'seo_description' => 'Taktická prvá pomoc u vás doma: masívne krvácanie, turniket, tamponáda rany, poranenia hrudníka, IFAK a protokol MARCH. Skupina 2 – 4 osoby, Bratislava a okolie.',
                'duration_label' => 'cca 3 hodiny',
                'duration_minutes' => 180,
                'equipment' => 'Cvičné turnikety, izraelské obväzy, trenažér na tamponádu rany, chest seal, IFAK',
                'price' => 250,
                'image' => 'workshop-tccc.webp',
                'is_featured' => false,
                'is_bundled' => false,
            ],
        ];

        foreach ($courses as $index => $data) {
            $image = $this->copyImage($data['image'], 'courses');

            Course::query()->updateOrCreate(['slug' => $data['slug']], [
                ...$data,
                'image' => $image,
                'is_active' => true,
                'sort_order' => $index + 1,
            ]);
        }
    }

    private function team(): void
    {
        TeamMember::query()->updateOrCreate(['name' => 'Boris Lacík'], [
            'role' => 'Profesionálny hasič a zdravotnícky záchranár',
            'quote' => 'V praxi vidím, že o prežití často nerozhodujú záchranári, ktorí prídu o niekoľko minút, ale ľudia, ktorí sú pri pacientovi od začiatku. Naučím vás jednoduché postupy tak, aby ste v kritickom okamihu konali bez váhania.',
            'bio' => "Pracujem v Hasičskom a záchrannom zbore ako hasič a zdravotnícky záchranár. Vyštudoval som odbor zdravotnícky záchranár na strednej zdravotníckej škole a následne urgentnú zdravotnú starostlivosť na vysokej škole. Absolvoval som taktiež medzinárodné kurzy ako PHTLS, TECC a Stop the Bleed.\n"
                ."V roku 2025 som pôsobil na Ukrajine ako evakuačný medik organizácie Frontline Medics v Doneckej a Charkovskej oblasti. Do týchto oblastí sa pravidelne vraciam s dodávkami humanitárneho a zdravotníckeho materiálu. Skúsenosti z týchto miest odovzdávam najmä na workshope taktickej prvej pomoci v krízových podmienkach.\n"
                .'Laickú prvú pomoc považujem za zásadnú zručnosť pre celú spoločnosť, preto ju učím nielen v práci, ale aj v rámci dobrovoľníckych aktivít, napríklad v projekte Veda v osade alebo pri príprave dobrovoľníkov na cestu na Ukrajinu.',
            'photo' => $this->copyImage('instructor.webp', 'team'),
            'gallery' => [$this->copyImage('instructor-field.webp', 'team'), $this->copyImage('instructor-2.webp', 'team')],
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    private function faqs(): void
    {
        $faqs = [
            ['Ako prebieha workshop?', 'Termín si vyberiete v kalendári – doobeda od 9:00 alebo poobede od 15:00. Podľa typu workshopu trvá približne 2 až 4 hodiny. Presný čas môžeme doladiť podľa potreby. Prídem k vám s predstihom a pripravím potrebné pomôcky, stačí bežná obývačka alebo zasadačka. Postupne si prejdeme všetky okruhy workshopu a každý si vyskúša praktické postupy, koľkokrát bude potrebovať. Na záver si prejdeme nezodpovedané otázky a dostanete osvedčenie o absolvovaní.'],
            ['Musíme mať doma špeciálny priestor?', 'Vôbec nie. Stačí bežná obývačka alebo zasadačka s voľným miestom na podlahe (približne 2 × 2 metre), kde položíme podložku a figurínu. Všetky potrebné pomôcky prinesiem.'],
            ['Pre koho je workshop vhodný? Môžu sa zúčastniť aj deti?', 'Workshop je určený primárne pre dospelých. Po dohode je možné, aby sa workshopu zúčastnili aj staršie deti (odporúčam od 12 rokov, keď už majú dosť sily na účinné stláčanie hrudníka). Dajte mi, prosím, vedieť v poznámke k rezervácii alebo mi napíšte správu a určite sa dohodneme.'],
            ['Koľko ľudí sa môže zúčastniť?', 'Workshop je pre 2 až 4 osoby, aby mal každý dostatok priestoru na praktický nácvik a zodpovedanie akýchkoľvek otázok. Cena je za celú skupinu. Pokiaľ máte záujem o individuálny workshop len pre jedného, napíšte mi správu a dohodneme si výhodnejšie podmienky.'],
            ['Prídete za nami aj mimo Bratislavy?', 'Áno. Pôsobím v Bratislave a okolí. Doprava do 60 km od Bratislavy je v cene, pri väčšej vzdialenosti sa dohodneme individuálne.'],
            ['Ako a kedy sa platí?', 'Platí sa až po skončení workshopu, v hotovosti alebo kartou.'],
            ['Dá sa ušetriť, ak absolvujeme viac workshopov?', 'Áno. Workshopy KPR a záchrana života s AED a Prvá pomoc doma a na cestách tvoria balík – spolu za 300 € (namiesto 400 €). Nemusíte si ich objednať naraz: prvý workshop stojí 200 € a druhý bude pre vás len za 100 € kedykoľvek neskôr. Stačí ho rezervovať s rovnakým e-mailom alebo telefónom a balíková cena sa uplatní automaticky. Na poradí ani čase medzi workshopmi nezáleží.'],
            ['Môžem termín zrušiť alebo presunúť?', 'Áno. Napíšte mi e-mail čo najskôr. Zrušenie 7 a viac dní pred termínom je bez poplatku, 3 až 6 dní pred termínom je storno poplatok 20 % a menej ako 72 hodín pred termínom 40 % z ceny workshopu. Namiesto zrušenia sa môžeme samozrejme dohodnúť aj na presune na iný termín. Podrobnosti nájdete v [storno podmienkach](/storno-podmienky).'],
            ['Sú kurzy akreditované? Dostaneme osvedčenie?', 'Kurzy nie sú akreditované MZ SR, napríklad pre potreby vodičského preukazu alebo BOZP. Po skončení dostane každý účastník osvedčenie o absolvovaní workshopu.'],
        ];

        foreach ($faqs as $index => [$question, $answer]) {
            Faq::query()->updateOrCreate(['sort_order' => $index + 1], [
                'question' => $question,
                'answer' => $answer,
                'is_active' => true,
            ]);
        }
    }

    private function testimonials(): void
    {
        $testimonials = [
            ['Martina a Juraj K.', 'Máme doma ročné dieťa a stále sme mali strach z dusenia. Boris prišiel v sobotu poobede k nám, všetko nám ukázal a trénovali sme, kým sme si neboli istí. Obrovská úľava.', 'Workshop KPR a AED • Bratislava'],
            ['Tomáš V. s partiou', 'Taktický workshop bol výborný. Žiadna nuda, odpovedal na každú otázku a priškrtenie turniketom sme si vyskúšali aj pod tlakom. Odporúčam každému motoristovi aj kutilovi.', 'Taktická prvá pomoc • Senec'],
        ];

        foreach ($testimonials as $index => [$author, $text, $context]) {
            Testimonial::query()->updateOrCreate(['author' => $author], [
                'text' => $text,
                'context' => $context,
                'rating' => 5,
                'is_active' => true,
                'sort_order' => $index + 1,
            ]);
        }
    }

    private function pages(): void
    {
        $pages = [
            'home' => ['Prvá pomoc bez váhania – workshopy u vás doma', 'Praktické workshopy prvej pomoci pre 2 – 4 osoby priamo u vás doma alebo v kancelárii. KPR a AED, prvá pomoc pre rodiny, taktická prvá pomoc. Bratislava a okolie.'],
            'booking' => ['Rezervácia termínu workshopu', 'Vyberte si voľný termín workshopu prvej pomoci v kalendári – doobeda alebo poobede, u vás doma v Bratislave a okolí.'],
            'privacy' => ['Ochrana osobných údajov a používanie cookies', 'Ako spracúvame osobné údaje pri rezervácii a v kontaktnom formulári, aké cookies používame a ako zmeníte svoj súhlas.'],
            'terms' => ['Obchodné podmienky', 'Obchodné podmienky workshopov prvej pomoci Bez váhania – rezervácia, platba a zrušenie termínu.'],
            'cancellation' => ['Storno podmienky', 'Ako a dokedy môžete zrušiť alebo presunúť rezervovaný workshop prvej pomoci Bez váhania.'],
            'withdrawal' => ['Odstúpenie od zmluvy – vzorový formulár', 'Vzorový formulár na odstúpenie od zmluvy o workshope prvej pomoci Bez váhania uzavretej na diaľku.'],
        ];

        foreach ($pages as $key => [$seoTitle, $seoDescription]) {
            $page = Page::query()->firstOrNew(['key' => $key]);
            $page->fill([
                'title' => __("site.pages.{$key}"),
                'seo_title' => $page->seo_title ?: $seoTitle,
                'seo_description' => $page->seo_description ?: $seoDescription,
            ])->save();
        }

        // Legal texts (terms, cancellation, withdrawal form, privacy incl. cookies) from database/seeders/content;
        // once filled they are only edited in the admin, never overwritten.
        foreach (['terms', 'cancellation', 'withdrawal', 'privacy'] as $key) {
            $page = Page::query()->where('key', $key)->firstOrFail();
            if (! $page->content) {
                $page->update(['content' => file_get_contents(database_path("seeders/content/{$key}.html"))]);
            }
        }
    }

    /**
     * Copies a bundled design image to the public disk so it can be replaced from the admin.
     */
    private function copyImage(string $file, string $directory): string
    {
        $path = "{$directory}/{$file}";

        if (! Storage::disk('public')->exists($path)) {
            Storage::disk('public')->put($path, (string) file_get_contents(resource_path("images/{$file}")));
        }

        return $path;
    }
}
