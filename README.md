# myTube 🎬

Aplikacja do przeglądania i hostingu prywatnego wideo z możliwością publikacji na zewnątrz (na wzór serwisu YouTube). Zalogowany użytkownik może przesyłać filmy, które po automatycznym przetworzeniu przez **FFmpeg** do formatu **HLS (.m3u8 / .ts)** są strumieniowane w adaptacyjnej jakości.

---

## 📋 Spis treści
- [Główne funkcjonalności](#główne-funkcjonalności)
- [Stos technologiczny](#stos-technologiczny)
- [Wymagania systemowe](#wymagania-systemowe)
- [Instalacja FFmpeg](#instalacja-ffmpeg)
  - [Windows](#windows)
  - [Linux (Ubuntu / Debian)](#linux-ubuntu--debian)
  - [Linux (CentOS / RHEL / Fedora)](#linux-centos--rhel--fedora)
  - [macOS](#macos)
- [Instalacja i konfiguracja projektu](#instalacja-i-konfiguracja-projektu)
- [Domyślne konta użytkowników](#domyślne-konta-użytkowników)
- [Uruchomienie aplikacji](#uruchomienie-aplikacji)
- [Konfiguracja środowiska i uploadu dużych plików](#konfiguracja-środowiska-i-uploadu-dużych-plików)
- [Testy](#testy)

---

## 🚀 Główne funkcjonalności

- **Przetwarzanie wideo HLS:** Fragmentacja materiałów w tle (FFmpeg) do formatu HLS (`master.m3u8` + warianty rozdzielczości od 360p do 4K).
- **Poziomy widoczności wideo:**
  - **Publiczny (`public`):** Dostępny dla każdego (wyszukiwarka, strona główna, link bezpośredni, odtwarzacz embed).
  - **Wewnętrzny (`internal`):** Dostępny wyłącznie z autoryzowanych adresów lub podsieci IP (konfigurowalna biała lista IP / CIDR).
  - **Prywatny (`private`):** Dostępny wyłącznie dla zalogowanego autora lub uprawnionych użytkowników.
- **Odtwarzacz wideo & Embed:** Responsywny player wspierający HLS, wybór jakości, napisy oraz widok osadzania `/embed/{uuid}`.
- **Napisy do filmów:** Obsługa plików napisów w formatach `.vtt` oraz automatyczna konwersja z formatu `.srt`.
- **Interakcje i zaangażowanie:**
  - Komentarze pod filmami (dla zalogowanych użytkowników).
  - Oceny wideo (system łapek: Like / Dislike).
  - Historia oglądania ze wznawianiem odtwarzania od zapamiętanego momentu.
- **Strona główna i personalizacja:**
  - Globalna wyszukiwarka filmów oraz filtrowanie po kategoriach.
  - Personalizacja kolejności kategorii oraz ukrywanie niechcianych sekcji.

---

## 🛠 Stos technologiczny

- **Backend:** PHP 8.2+ / Laravel 12
- **Frontend:** Blade + Livewire 3 + Tailwind CSS + Alpine.js
- **Baza danych:** MySQL / MariaDB
- **Kolejki zadań:** Laravel Queue Worker (`database` driver)
- **Silnik wideo:** FFmpeg & FFprobe

---

## 💻 Wymagania systemowe

- **PHP** >= 8.2 (wymagane rozszerzenia: `pdo`, `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `bcmath`, `curl`, `xml`)
- **Composer** >= 2.x
- **Node.js** >= 18.x & **npm**
- **Baza danych MySQL** >= 8.0 lub **MariaDB** >= 10.4
- **FFmpeg & FFprobe** zainstalowane i dostępne w zmiennej środowiskowej `PATH` (lub skonfigurowane w `.env`)

---

## 🎥 Instalacja FFmpeg

FFmpeg jest **niezbędny** do generowania miniatur, odczytu metadanych wideo oraz transkodowania plików do strumienia HLS.

### Windows

#### Opcja 1: Za pomocą menedżera pakietów (Zalecane)

Uruchom terminal PowerShell jako Administrator i wykonaj jedno z poniższych poleceń:

- **winget** (wbudowany w Windows 10/11):
  ```powershell
  winget install Gyan.FFmpeg
  ```
- **Chocolatey:**
  ```powershell
  choco install ffmpeg
  ```
- **Scoop:**
  ```powershell
  scoop install ffmpeg
  ```

#### Opcja 2: Instalacja ręczna

1. Pobierz archiwum (wersja *release-full*) ze strony [gyan.dev/ffmpeg/builds](https://www.gyan.dev/ffmpeg/builds/) lub [ffmpeg.org](https://ffmpeg.org/download.html).
2. Wypakuj archiwum do wybranego folderu, np. `C:\ffmpeg`.
3. Dodaj ścieżkę do katalogu `C:\ffmpeg\bin` do zmiennej środowiskowej systemowej `PATH`:
   - Wyszukaj w systemie: *Edytuj zmienne środowiskowe systemu*.
   - Kliknij *Zmienne środowiskowe...* -> W *Zmienne systemowe* wybierz `Path` -> *Edytuj* -> *Nowy* -> Wpisz `C:\ffmpeg\bin`.
4. Zrestartuj terminal / IDE.

#### Weryfikacja (Windows):
```powershell
ffmpeg -version
ffprobe -version
```

---

### Linux (Ubuntu / Debian)

```bash
sudo apt update
sudo apt install -y ffmpeg
```

#### Weryfikacja:
```bash
ffmpeg -version
ffprobe -version
```

---

### Linux (CentOS / RHEL / Fedora)

- **Fedora:**
  ```bash
  sudo dnf install -y ffmpeg ffmpeg-free-devel
  ```
- **RHEL / Rocky / AlmaLinux (z repozytorium RPM Fusion):**
  ```bash
  sudo dnf install -y epel-release
  sudo dnf install -y --nogpgcheck https://mirrors.rpmfusion.org/free/el/rpmfusion-free-release-$(rpm -E %rhel).noarch.rpm
  sudo dnf install -y ffmpeg
  ```

---

### macOS

Z użyciem [Homebrew](https://brew.sh/):

```bash
brew install ffmpeg
```

#### Weryfikacja:
```bash
ffmpeg -version
ffprobe -version
```

---

## 📦 Instalacja i konfiguracja projektu

### 1. Pobranie repozytorium i instalacja zależności PHP

```bash
composer install
```

### 2. Konfiguracja pliku środowiskowego `.env`

Skopiuj przykładowy plik `.env`:

```bash
cp .env.example .env
```
*(W systemie Windows PowerShell: `Copy-Item .env.example .env`)*

Wygeneruj klucz aplikacji:

```bash
php artisan key:generate
```

### 3. Konfiguracja bazy danych

Otwórz plik `.env` i uzupełnij dane dostępowe do bazy MySQL:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=mytube
DB_USERNAME=root
DB_PASSWORD=twoje_haslo
```

Upewnij się, że sterownik kolejki to baza danych:
```env
QUEUE_CONNECTION=database
```

*(Opcjonalnie)* Jeśli FFmpeg nie znajduje się w zmiennej `PATH`, podaj bezpośrednie ścieżki w `.env`:
```env
FFMPEG_PATH="C:\ffmpeg\bin\ffmpeg.exe"
FFPROBE_PATH="C:\ffmpeg\bin\ffprobe.exe"
```

### 4. Migracje bazy danych oraz Seedery

Uruchom migracje wraz z seedowaniem początkowych danych (kategorie, reguły IP, przykładowe wpisy i domyślny administrator):

```bash
php artisan migrate --seed
```

### 5. Utworzenie dowiązania symbolicznego (Storage Link)

```bash
php artisan storage:link
```

### 6. Instalacja i budowa zasobów frontendowych

```bash
npm install
npm run build
```

---

## 👤 Domyślne konta użytkowników

Po wykonaniu polecenia `php artisan migrate --seed`, w systemie utworzone zostaną następujące konta:

| Rola | Adres E-mail | Hasło |
| :--- | :--- | :--- |
| **Administrator** | `admin@ebtech.pl` | `Haslo123!` |
| **Twórca wideo** | `creator@mytube.local` | `password` |
| **Widz** | `viewer@mytube.local` | `password` |

---

## ▶️ Uruchomienie aplikacji

Aplikacja do poprawnego działania wymaga działającego **serwera WWW**, **workera kolejek** (do przetwarzania wideo przez FFmpeg) oraz opcjonalnie serwera deweloperskiego **Vite**.

### Sposób 1: Jeden proces deweloperski (Zalecany)

Laravel udostępnia przygotowaną komendę uruchamiającą równocześnie serwer, proces kolejki, logi oraz Vite:

```bash
composer run dev
```

---

### Sposób 2: Osobne terminale

Uruchom poszczególne procesy w osobnych oknach terminala:

1. **Serwer aplikacji:**
   ```bash
   php artisan serve
   ```
   Aplikacja będzie dostępna pod adresem: `http://localhost:8000`

2. **Proces kolejki (Worker do transkodowania wideo):**
   > ⚠️ **Ważne:** Bez uruchomionego workera wgrane filmy pozostaną w statusie oczekiwania i nie zostaną przekonwertowane do HLS!
   ```bash
   php artisan queue:work --timeout=7200 --tries=1
   ```
   *(W środowisku deweloperskim można użyć `php artisan queue:listen`)*

3. **Kompilator frontendu (Hot Reloading Vite):**
   ```bash
   npm run dev
   ```

---

## ⚙️ Konfiguracja środowiska i uploadu dużych plików

Przy przetwarzaniu wideo wysokiej rozdzielczości (1080p, 2K, 4K) zaleca się dostosowanie parametrów w pliku `php.ini`:

```ini
upload_max_filesize = 10G
post_max_size = 10G
memory_limit = 1024M
max_execution_time = 3600
max_input_time = 3600
```

W pliku [config/media.php](config/media.php) oraz `.env` można dostosować parametry transkodowania HLS:
- `HLS_SEGMENT_SECONDS` (domyślnie: `6` s)
- `HLS_PRESET` (domyślnie: `veryfast`)
- `HLS_CRF` (domyślnie: `23`)

---

## 🧪 Testy

Aby uruchomić zestaw testów jednostkowych i funkcjonalnych:

```bash
php artisan test
```
