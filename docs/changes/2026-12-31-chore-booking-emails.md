# chore/production-readiness (e-maily) – potvrdenie hneď, pripomienka ručne

## Požiadavka
„confirmation email should go on submit of the form, while reminder email should be sent manually from admin… he plans no
scheduled emails.“ Heslo k schránke `rezervacie@bezvahania.sk` netreba, e-maily má posielať PHP na hostingu.

## Riešenie
- Všetky e-maily sa odošlú hneď po odpovedi v tej istej webovej požiadavke (`QUEUE_CONNECTION=deferred`), bez fronty a cronu.
- Na produkcii ich posiela poštový program hostingu `/usr/apachebin/sendmail` bez hesla. Existuje iba pre web, nie pre SSH
  a cron, preto s frontou spracúvanou z cronu nefungoval.
- Admin má pri potvrdenej nadchádzajúcej rezervácii tlačidlo „Poslať pripomienku“. Odosiela sa priamo, takže admin hneď vidí
  úspech alebo chybu. Čas poslednej pripomienky je v detaile.
- Alternatíva: SMTP s heslom a fronta z cronu. Opakuje neúspešné pokusy, ale potrebuje heslo a ďalšiu bežiacu časť.

## Dotknuté časti
`SendBookingReminder`, `BookingReminderMail`, `BookingActions`, `BookingResource`, `Booking`, šablóny v `resources/views/mail`,
`lang/sk`, `routes/console.php`, `deploy/production.env`, skripty a workflow nasadenia (bez `MAIL_PASSWORD`), `compose.yaml`
(bez služby `queue`), `.env.example`.

## Testy
Odoslanie potvrdenia v tej istej požiadavke, rezervácia prežije chybu pošty, pripomienka (odoslanie, obsah, viditeľnosť,
chyba), nastavenie produkcie. Test opakovania fronty nahradil test, že e-maily nejdú z cronu.
Ručne: rezervácia na `http://bezvahania.localhost`, pripomienka v admine, e-maily v Mailpite.

## Nasadenie
- Migrácia pridáva nepovinný stĺpec `bookings.reminded_at`, funguje aj s predchádzajúcou verziou.
- Tajomstvo `MAIL_PASSWORD` netreba.
- Lokálne: v `.env` nastaviť `QUEUE_CONNECTION=deferred` a spustiť `docker compose up -d --remove-orphans`.
- Riziko: skutočné doručenie (aj mimo spamu) treba overiť testovacím e-mailom. Neúspešný e-mail sa sám nezopakuje.

## Odkazy
[booking.md](../features/booking.md), [hosting-websupport.md](../hosting-websupport.md), [ci-cd.md](../ci-cd.md)
