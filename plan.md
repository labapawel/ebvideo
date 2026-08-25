# Plan Realizacji Projektu myTube

Kompleksowy plan wdrożenia aplikacji do prywatnego przeglądania, streamingu i publikacji wideo.

---

## Faza 1: Inicjalizacja projektu i środowisko bazowe
- agent @gemini-laravel
1. **Instalacja i konfiguracja Laravela:**
   - Inicjalizacja projektu Laravel (najnowsza wersja).
   - Konfiguracja połączenia z bazą **MySQL** (`.env`).
   - Konfiguracja drivera kolejek: `QUEUE_CONNECTION=database`.
2. **Pakiet uwierzytelniania i frontend:**
   - Instalacja **Laravel Breeze** (stack: *Blade + Alpine.js / Tailwind CSS*).
   - Instalacja i konfiguracja **Livewire 3**.
   - Przygotowanie bazowego layoutu aplikacji (górna belka, responsywny sidebar, motyw).

---

- agent @gemini-laravel
## Faza 2: Architektura bazy danych i modele Eloquent
1. **Modele i migracje:**
   - `User` – rozszerzenie o relacje z filmami, historią, preferencjami i głosami.
   - `Category` – nazwa, slug, opis/ikona, domyślna kolejność.
   - `UserCategoryPreference` – kolejność i widoczność kategorii per użytkownik (`user_id`, `category_id`, `order`, `is_hidden`).
   - `Video` – tytuł, opis, unikalny identyfikator (`uuid`), ścieżka źródłowa, ścieżka HLS (`.m3u8`), miniatura, czas trwania, status widoczności (`public`, `internal`, `private`), status przetwarzania (`pending`, `processing`, `completed`, `failed`), licznik wyświetleń (`views_count`), autor (`user_id`), kategoria (`category_id`).
   - `VideoSubtitle` – napisy do filmu (`video_id`, `lang_code`, `lang_name`, ścieżka do pliku `.vtt`).
   - `Comment` – komentarze (`user_id`, `video_id`, `parent_id`, treść).
   - `VideoVote` – system ocen (`user_id`, `video_id`, typ: `like` / `dislike`).
   - `WatchHistory` – historia odtwarzania (`user_id`, `video_id`, postęp `progress_seconds`, flaga `completed`, data ostatniego odtworzenia).
   - `IpWhitelist` / Ustawienia sieci wewnętrznej – lista adresów/podsieci IP z dostępem do filmów o statusie `internal`.

---

## Faza 3: Upload i asynchroniczne przetwarzanie wideo (FFmpeg + Queue)
- agent @cline-ffmpeg
1. **Upload wideo i napisów:**
   - Komponent Livewire do wgrywania plików z paskiem postępu (wideo, opcjonalna miniatura, pliki napisów `.vtt`/`.srt`).
   - Walidacja rozmiarów, formatów i uprawnień użytkownika.
2. **Kolejka transkodowania w tle (Job):**
   - Utworzenie zadania `ProcessVideoJob` w kolejce MySQL.
   - Integracja z **FFmpeg**:
     - Automatyczne wygenerowanie miniatury (snapshot z wybranej klatki).
     - Fragmentacja wideo do standardu **HLS** (utworzenie playlisty `.m3u8` i segmentów `.ts`).
     - Konwersja napisów `.srt` do formatu `.vtt` (w razie potrzeby).
     - Aktualizacja metadanych (czas trwania, rozdzielczość) oraz zmiana statusu na `completed`.

---

## Faza 4: Bezpieczeństwo i kontrola dostępu (Statusy widoczności)
- agent @opus
1. **Polityki dostępu (Policies) & Middleware:**
   - **Publiczny (`public`):** Dostępny dla każdego (goście, zalogowani, z zewnątrz, iframe/embed).
   - **Wewnętrzny (`internal`):** Dostępny wyłącznie z autoryzowanych adresów / pul IP (sieć lokalna/firmowa).
   - **Prywatny (`private`):** Widoczny tylko dla zalogowanych użytkowników (lub wyłącznie autora filmu).
2. **Zabezpieczenie strumieniowania:**
   - Ochrona endpointów serwujących playlisty `.m3u8` i segmenty `.ts` – weryfikacja uprawnień przed wysłaniem fragmentów wideo.

---

## Faza 5: Odtwarzacz wideo i interakcje (Livewire)
- agent @cline

1. **Odtwarzacz HLS:**
   - Integracja odtwarzacza (np. **Video.js** lub **Plyr** z obsługą HLS, przełączaniem jakości i wyborem napisów).
   - Śledzenie postępu oglądania (asynchroniczny zapis do `WatchHistory` co określony interwał oraz przy pauzie/zakończeniu).
2. **Komponenty Livewire strony filmu:**
   - **Głosowanie:** Przyciski Like / Dislike z aktualizacją licznika w czasie rzeczywistym.
   - **Komentarze:** Formularz dodawania komentarzy (dla zalogowanych), lista z paginacją, możliwość usuwania/edycji.
   - **Informacje:** Sekcja opisu z opcją rozwijania, informacja o autorze, dacie publikacji i wyświetleniach.

---

## Faza 6: Strona główna, kategorie i personalizacja
- agent @opus
1. **Strona główna:**
   - Globalna wyszukiwarka filmów z podpowiedziami (Livewire).
   - Sekcje kategorii – kafelki prezentujące ostatnio dodany, przetworzony film w danej kategorii.
   - Sekcja „Kontynuuj oglądanie” / „Ostatnio oglądane” dla zalogowanego usera.
2. **Personalizacja układu kategorii (Livewire + Alpine Drag&Drop):**
   - Możliwość zmiany kolejności wyświetlania kategorii na stronie głównej.
   - Opcja ukrywania/pokazywania wybranych kategorii per użytkownik.
3. **Podstrona kategorii:**
   - Lista filmów w danej kategorii (sortowanie: najnowsze, najpopularniejsze).
   - Wyszukiwarka z przełącznikiem: *Szukaj w tej kategorii* vs *Szukaj w całym serwisie*.

---

## Faza 7: Udostępnianie zewnętrzne i Embed (iFrame)
- agent @cline
1. **Widok Embed (`/embed/{uuid}`):**
   - Minimalistyczny szablon zawierający wyłącznie odtwarzacz wideo.
   - Przycisk „Udostępnij / Osadź” na stronie filmu generujący gotowy kod `<iframe>`.
   - Zabezpieczenie embeda zgodne ze statusem filmu (odmowa dostępu dla filmów prywatnych / spoza dozwolonego IP).

---


## Faza 8: Testy, Seedery i optymalizacja
- agent @cline
1. **Automatyzacja i testy:**
   - Testy uprawnień (sprawdzanie reguł IP dla `internal`, dostęp do `private`).
   - Testy komponentów Livewire (reakcje, komentarze, zapis historii).
   - Mockowanie kolejki FFmpeg w testach.
2. **Seedery:**
   - Przygotowanie danych początkowych (kategorie, użytkownicy testowi, przykładowe wpisy).
