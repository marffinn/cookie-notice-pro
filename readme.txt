=== Cookie Notice Pro ===
Contributors: custom
Tags: cookies, gdpr, privacy, consent
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 2.1.0
License: GPLv2 or later

Professionalny, responsywny interfejs zgód cookies z osobnym widokiem preferencji, kategoriami zgód, czterema motywami i panelem administracyjnym.

== Instalacja ==
1. Dezaktywuj poprzednią wersję wtyczki (nie usuwaj jej folderu przed wykonaniem kopii zapasowej).
2. Wgraj ZIP Cookie Notice Pro 2.1.0 przez Wtyczki > Dodaj nową > Wyślij wtyczkę na serwer.
3. Aktywuj wtyczkę i przejdź do Ustawienia > Cookie Notice Pro.
4. Uzupełnij treść komunikatu, kategorie, motyw i adres polityki prywatności.

== Blokowanie skryptów ==
Skrypty wymagające zgody oznacz jako type="text/plain" i dodaj data-cookie-category="preferences", "analytics" lub "marketing". Przykład:

<script type="text/plain" data-cookie-category="analytics">
// kod narzędzia analitycznego
</script>

Wtyczka uruchamia oznaczone skrypty po udzieleniu zgody. Nie wykrywa automatycznie wszystkich plików cookies ani skryptów. Zewnętrzne integracje, piksele, iframe'y i skrypty ładowane przez inne wtyczki mogą wymagać osobnej konfiguracji. Cofnięcie zgody zapisuje nowe preferencje, ale nie może cofnąć operacji wykonanych wcześniej przez już uruchomione skrypty.

== Shortcode ==
[cookie_settings] — przycisk ponownego otwierania ustawień zgód.

== Changelog ==
= 2.1.0 =
* Przycisk ponownego otwierania ustawień wyświetla ikonę ciasteczka; tekst ustawień pojawia się jako podpowiedź po najechaniu kursorem lub ustawieniu fokusu.

== Ważne ==
Wtyczka jest technicznym narzędziem do zapisywania preferencji. Nie stanowi porady prawnej ani automatycznej gwarancji zgodności z RODO/ePrivacy. Administrator strony odpowiada za prawidłowe sklasyfikowanie cookies, zablokowanie wszystkich niekoniecznych technologii przed zgodą oraz treść polityki prywatności.
