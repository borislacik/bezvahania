# feat/google-calendar – rezervácie v Google Kalendári

## Požiadavka
„vies spravit funkciu, ktora mi umozni implementovat nove rezervacie do mojho google kalendaru?“ Okamžitý zápis, iba základný
blok bez mena, telefónu a adresy, aby sa nemusel meniť text o ochrane osobných údajov.

## Riešenie
Po vytvorení rezervácie web zapíše cez Google Calendar API blok s názvom workshopu a časom, po zrušení ho odstráni. Udalosť má
pevné ID, takže opakovanie nevytvorí duplikát. Bez nového balíka. Alternatíva (odkaz `.ics` na odber) má oneskorenie
niekoľko hodín.

## Dotknuté časti
`GoogleCalendar`, `SyncBookingToCalendar`, `UpdateGoogleCalendar`, príkaz `app:sync-calendar`, `CreateBooking`, `CancelBooking`,
admin rezervácií, migrácia `bookings.calendar_synced_at`, `GOOGLE_CALENDAR_ID`, `GOOGLE_CALENDAR_CREDENTIALS`, skript a workflow
nasadenia.

## Testy
`tests/Feature/GoogleCalendarTest.php`: obsah bez osobných údajov, zrušenie, opakovanie, chyba Google, vypnutá funkcia, príkaz.

## Nasadenie
Migrácia pridáva nepovinný stĺpec. Tajomstvá `GOOGLE_CALENDAR_ID` a `GOOGLE_CALENDAR_KEY` sú nepovinné, bez nich je funkcia
vypnutá. Po ich vložení treba nové nasadenie a `app:sync-calendar`. Skutočný zápis do Google sa overí až s nimi.

## Odkazy
[google-calendar.md](../features/google-calendar.md)
