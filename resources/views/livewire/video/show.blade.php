@php
    $ogDescription = \Illuminate\Support\Str::limit(
        $video->description ?: __('Oglądaj wideo w serwisie :app', ['app' => config('app.name', 'myTube')]),
        200
    );
    // Discord odtwarza materiał w kafelku tylko wtedy, gdy dostanie bezpośredni
    // plik MP4 pod publicznym adresem. Dla filmów wewnętrznych i prywatnych
    // celowo nie wystawiamy odtwarzacza – zostaje sama zajawka z miniaturą.
    $canEmbedExternally = $video->isExternallyEmbeddable();
    $hasDirectFile = $canEmbedExternally && $video->hasDirectMp4();
    $dimensions = $video->embedDimensions();
@endphp

@push('head')
    {{-- Podstawowe metatagi Open Graph (Facebook, Discord, LinkedIn itp.) --}}
    <meta property="og:site_name" content="{{ config('app.name', 'myTube') }}">
    <meta property="og:type" content="video.other">
    <meta property="og:title" content="{{ $video->title }}">
    <meta property="og:description" content="{{ $ogDescription }}">
    <meta property="og:url" content="{{ route('videos.show', $video) }}">
    @if ($video->thumbnailUrl())
        <meta property="og:image" content="{{ $video->thumbnailUrl() }}">
        <meta property="og:image:alt" content="{{ $video->title }}">
    @endif

    <meta name="twitter:title" content="{{ $video->title }}">
    <meta name="twitter:description" content="{{ $ogDescription }}">
    @if ($video->thumbnailUrl())
        <meta name="twitter:image" content="{{ $video->thumbnailUrl() }}">
    @endif

    @if ($hasDirectFile)
        {{-- Ścieżka preferowana: surowy MP4. Discord odtwarza go inline. --}}
        <meta property="og:video" content="{{ $video->directMp4Url() }}">
        <meta property="og:video:url" content="{{ $video->directMp4Url() }}">
        <meta property="og:video:secure_url" content="{{ $video->directMp4Url() }}">
        <meta property="og:video:type" content="video/mp4">
        <meta property="og:video:width" content="{{ $dimensions['width'] }}">
        <meta property="og:video:height" content="{{ $dimensions['height'] }}">

        <meta name="twitter:card" content="player">
        <meta name="twitter:player" content="{{ route('videos.embed', $video) }}">
        <meta name="twitter:player:width" content="{{ $dimensions['width'] }}">
        <meta name="twitter:player:height" content="{{ $dimensions['height'] }}">
        <meta name="twitter:player:stream" content="{{ $video->directMp4Url() }}">
        <meta name="twitter:player:stream:content_type" content="video/mp4">
    @elseif ($canEmbedExternally)
        {{-- MP4 jeszcze nie powstał – zostaje odtwarzacz w iframe. --}}
        <meta property="og:video" content="{{ route('videos.embed', $video) }}">
        <meta property="og:video:url" content="{{ route('videos.embed', $video) }}">
        <meta property="og:video:secure_url" content="{{ route('videos.embed', $video) }}">
        <meta property="og:video:type" content="text/html">
        <meta property="og:video:width" content="{{ $dimensions['width'] }}">
        <meta property="og:video:height" content="{{ $dimensions['height'] }}">

        <meta name="twitter:card" content="player">
        <meta name="twitter:player" content="{{ route('videos.embed', $video) }}">
        <meta name="twitter:player:width" content="{{ $dimensions['width'] }}">
        <meta name="twitter:player:height" content="{{ $dimensions['height'] }}">
    @else
        {{-- Materiał niepubliczny lub nieprzetworzony: sama zajawka, bez odtwarzacza. --}}
        <meta name="twitter:card" content="summary_large_image">
    @endif

    <meta name="theme-color" content="#6199f6">
@endpush

<div class="w-full" x-data="myTubeVideoView({
    embedRoute: @js(route('videos.embed', $video)),
    showRoute: @js(route('videos.show', $video)),
    videoTitle: @js($video->title)
})">
    {{-- Logika odtwarzacza i modala udostępniania --}}
    <script>
        window.myTubeVideoView = window.myTubeVideoView || function (config) {
            return {
                shareModalOpen: false,
                activeTab: 'embed',
                embedWidth: 640,
                embedHeight: 360,
                embedAutoplay: false,
                embedStartTime: '0:00',
                embedStartSeconds: 0,
                copied: false,
                notesActive: document.documentElement.dataset.notes === 'on',

                toggleNotes() {
                    this.notesActive = ! this.notesActive;
                    document.documentElement.dataset.notes = this.notesActive ? 'on' : 'off';
                    try { localStorage.setItem('mytube.notes', this.notesActive ? 'on' : 'off'); } catch(e) {}
                    setTimeout(() => window.dispatchEvent(new Event('resize')), 260);
                },

                parseStartSeconds() {
                    if (!this.embedStartTime) {
                        this.embedStartSeconds = 0;
                        return;
                    }
                    const parts = this.embedStartTime.toString().trim().split(':').map(Number);
                    if (parts.some(isNaN)) {
                        this.embedStartSeconds = 0;
                        return;
                    }
                    if (parts.length === 3) {
                        this.embedStartSeconds = parts[0] * 3600 + parts[1] * 60 + parts[2];
                    } else if (parts.length === 2) {
                        this.embedStartSeconds = parts[0] * 60 + parts[1];
                    } else if (parts.length === 1) {
                        this.embedStartSeconds = parts[0];
                    }
                },

                get embedUrl() {
                    const base = config.embedRoute;
                    const params = new URLSearchParams();
                    if (this.embedAutoplay) params.set('autoplay', '1');
                    if (this.embedStartSeconds > 0) params.set('t', this.embedStartSeconds);
                    const qs = params.toString();
                    return qs ? (base + '?' + qs) : base;
                },

                get rawEmbedCode() {
                    const safeTitle = (config.videoTitle || '').replace(/"/g, '&quot;');
                    return '<iframe width="' + this.embedWidth + '" height="' + this.embedHeight + '" src="' + this.embedUrl + '" title="' + safeTitle + '" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>';
                },

                get shareUrl() {
                    const base = config.showRoute;
                    if (this.embedStartSeconds > 0) {
                        return base + '?t=' + this.embedStartSeconds;
                    }
                    return base;
                },

                copy(text) {
                    window.myTubeCopy(text);
                    this.copied = true;
                    setTimeout(() => this.copied = false, 2500);
                }
            };
        };

        /**
         * Panel notatek/opisów (Markdown) zsynchronizowanych z osią czasu.
         */
        window.myTubeNotesPanel = window.myTubeNotesPanel || function (config) {
            return {
                notes: Array.isArray(config.notes) ? config.notes : [],
                activeIndices: [],

                init() {
                    this.hydrateSyntaxHighlighting();

                    window.addEventListener('mytube-notes-changed', (event) => {
                        const indices = Array.isArray(event.detail?.indices) ? event.detail.indices : [];
                        this.activeIndices = indices;
                        this.updateCardsVisibility();
                    });
                },

                updateCardsVisibility() {
                    const cards = this.$el.querySelectorAll('.note-card');
                    cards.forEach((card, idx) => {
                        const isVisible = this.activeIndices.includes(idx);
                        if (isVisible) {
                            card.removeAttribute('hidden');
                        } else {
                            card.setAttribute('hidden', '');
                        }
                    });
                },

                hydrateSyntaxHighlighting() {
                    if (this.$el.dataset.mytubeReady) return;
                    this.$el.dataset.mytubeReady = 'true';

                    const blocks = this.$el.querySelectorAll('pre code');
                    blocks.forEach((code) => {
                        if (window.hljs) {
                            try { window.hljs.highlightElement(code); } catch(e) {}
                        }

                        const pre = code.parentElement;
                        if (! pre || pre.querySelector('.note-code__copy')) return;

                        // Wyszukiwanie języka z klasy
                        const langClass = Array.from(code.classList).find(c => c.startsWith('language-'));
                        if (langClass) {
                            const langLabel = document.createElement('span');
                            langLabel.className = 'note-code__lang';
                            langLabel.textContent = langClass.replace('language-', '');
                            pre.appendChild(langLabel);
                        }

                        // Przycisk kopiowania
                        const copyBtn = document.createElement('button');
                        copyBtn.type = 'button';
                        copyBtn.className = 'note-code__copy';
                        copyBtn.textContent = '{{ __('Kopiuj') }}';
                        copyBtn.addEventListener('click', (e) => {
                            e.stopPropagation();
                            window.myTubeCopy(code.innerText).then(() => {
                                copyBtn.textContent = '{{ __('Skopiowano!') }}';
                                setTimeout(() => copyBtn.textContent = '{{ __('Kopiuj') }}', 2000);
                            });
                        });
                        pre.appendChild(copyBtn);
                    });
                },

                seek(start) {
                    window.dispatchEvent(new CustomEvent('mytube-seek-note', {
                        detail: { start: Number(start) },
                    }));
                },

                formatTime(seconds) {
                    seconds = Math.max(0, Math.floor(seconds));
                    const h = Math.floor(seconds / 3600);
                    const m = Math.floor((seconds % 3600) / 60);
                    const s = seconds % 60;
                    const pad = (n) => String(n).padStart(2, '0');

                    return h > 0 ? h + ':' + pad(m) + ':' + pad(s) : m + ':' + pad(s);
                },
            };
        };

        /**
         * Panel rozdziałów w bocznej kolumnie. Leży poza zakresem x-data
         * odtwarzacza, więc stan wymieniamy zdarzeniami na window.
         */
        window.myTubeChapterPanel = window.myTubeChapterPanel || function (config) {
            return {
                chapters: Array.isArray(config.chapters) ? config.chapters : [],
                activeIndex: -1,

                init() {
                    window.addEventListener('mytube-chapter-changed', (event) => {
                        this.activeIndex = Number(event.detail?.index ?? -1);
                    });
                },

                get active() {
                    return this.activeIndex >= 0 ? this.chapters[this.activeIndex] : null;
                },

                seek(start) {
                    window.dispatchEvent(new CustomEvent('mytube-seek-chapter', {
                        detail: { start: Number(start) },
                    }));
                },

                formatTime(seconds) {
                    seconds = Math.max(0, Math.floor(seconds));
                    const h = Math.floor(seconds / 3600);
                    const m = Math.floor((seconds % 3600) / 60);
                    const s = seconds % 60;
                    const pad = (n) => String(n).padStart(2, '0');

                    return h > 0 ? h + ':' + pad(m) + ':' + pad(s) : m + ':' + pad(s);
                },
            };
        };

        window.myTubePlayer = window.myTubePlayer || function (config) {
            return {
                hls: null,
                player: null,
                timer: null,
                lastSent: -1,
                userInteracting: false,
                interactionTimeout: null,
                chapters: Array.isArray(config.chapters) ? config.chapters : [],
                activeChapterIndex: -1,
                notes: Array.isArray(config.notes) ? config.notes : [],
                activeNoteIndices: [],
                activeNoteKey: '',
                autoplayState: Boolean(config.autoplay),
                loopState: config.loopMode || 'off', // 'off', 'all', 'one'
                shuffleState: Boolean(config.shuffle),

                init() {
                    const video = this.$refs.video;

                    if (window.Hls && window.Hls.isSupported()) {
                        this.setupHls(video, config.src);
                    } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
                        video.src = config.src;
                        this.player = new window.Plyr(video, this.basePlyrOptions());
                        this.bindTracking(video);
                        this.bindFullscreenAndAutoplay(video);
                        this.setupCustomControls();
                    } else {
                        this.showFallback();
                        return;
                    }

                    window.addEventListener('pagehide', () => this.flush(video));
                    window.addEventListener('beforeunload', () => {
                        if (document.fullscreenElement || (this.player && this.player.fullscreen && this.player.fullscreen.active)) {
                            sessionStorage.setItem('myTube_fullscreen', '1');
                        }
                    });
                    document.addEventListener('visibilitychange', () => {
                        if (document.visibilityState === 'hidden') {
                            this.flush(video);
                        }
                    });
                },

                triggerActivity() {
                    this.userInteracting = true;
                    if (this.interactionTimeout) clearTimeout(this.interactionTimeout);
                    this.interactionTimeout = setTimeout(() => {
                        this.userInteracting = false;
                    }, 3500);
                },

                basePlyrOptions() {
                    return {
                        captions: { active: config.captionsActive, update: true },
                        settings: ['captions', 'quality', 'speed'],
                        i18n: { qualityLabel: { 0: 'Auto' } },
                        autoplay: Boolean(config.autoplay),
                        // Kontener sceny: pozwala utrzymać boczny panel notatek widoczny w trybie pełnoekranowym
                        fullscreen: { enabled: true, container: '.mytube-stage' },
                        // Plyr dopasowuje podpowiedź do markera przez time === Math.round(seekTime),
                        // dlatego `start` musi być pełną sekundą (pilnuje tego ChapterService).
                        markers: {
                            enabled: this.chapters.length > 0,
                            points: this.chapters.map((chapter) => ({
                                time: chapter.start,
                                label: chapter.title,
                            })),
                        },
                    };
                },

                /**
                 * Aktualizuje aktywny rozdział na podstawie bieżącego czasu.
                 * Szukamy ostatniego rozdziału o starcie <= currentTime.
                 */
                syncActiveChapter(seconds) {
                    if (this.chapters.length === 0) {
                        return;
                    }

                    let index = -1;

                    for (let i = 0; i < this.chapters.length; i++) {
                        if (this.chapters[i].start <= seconds) {
                            index = i;
                        } else {
                            break;
                        }
                    }

                    if (index !== this.activeChapterIndex) {
                        this.activeChapterIndex = index;

                        window.dispatchEvent(new CustomEvent('mytube-chapter-changed', {
                            detail: { index, chapter: index >= 0 ? this.chapters[index] : null },
                        }));
                    }
                },

                get activeChapter() {
                    return this.activeChapterIndex >= 0 ? this.chapters[this.activeChapterIndex] : null;
                },

                seekToChapter(seconds) {
                    const video = this.$refs.video;

                    if (! video) {
                        return;
                    }

                    video.currentTime = seconds;

                    if (video.paused) {
                        video.play().catch(() => {});
                    }
                },

                /**
                 * Aktualizuje aktywne notatki/opisy na podstawie bieżącego czasu (start <= t < end).
                 * Dopuszcza nakładanie się notatek i wiele aktywnych kart jednocześnie.
                 */
                syncActiveNotes(seconds) {
                    if (this.notes.length === 0) {
                        return;
                    }

                    const matchingIndices = [];
                    for (let i = 0; i < this.notes.length; i++) {
                        const note = this.notes[i];
                        if (note.start <= seconds && seconds < note.end) {
                            matchingIndices.push(i);
                        }
                    }

                    const key = matchingIndices.join(',');
                    if (key !== this.activeNoteKey) {
                        this.activeNoteKey = key;
                        this.activeNoteIndices = matchingIndices;

                        window.dispatchEvent(new CustomEvent('mytube-notes-changed', {
                            detail: { indices: matchingIndices },
                        }));
                    }
                },

                seekToNote(seconds) {
                    const video = this.$refs.video;

                    if (! video) {
                        return;
                    }

                    video.currentTime = seconds;

                    if (video.paused) {
                        video.play().catch(() => {});
                    }
                },

                formatTime(seconds) {
                    seconds = Math.max(0, Math.floor(seconds));
                    const h = Math.floor(seconds / 3600);
                    const m = Math.floor((seconds % 3600) / 60);
                    const s = seconds % 60;
                    const pad = (n) => String(n).padStart(2, '0');

                    return h > 0 ? h + ':' + pad(m) + ':' + pad(s) : m + ':' + pad(s);
                },

                showFallback() {
                    if (this.$refs.fallback) {
                        this.$refs.fallback.classList.remove('hidden');
                    }
                },

                setupHls(video, src) {
                    const hls = new window.Hls({ startPosition: config.resumeAt > 0 ? config.resumeAt : -1 });
                    this.hls = hls;

                    hls.on(window.Hls.Events.MANIFEST_PARSED, () => {
                        const qualities = [0].concat(hls.levels.map((level) => level.height));

                        const options = this.basePlyrOptions();
                        options.quality = {
                            default: 0,
                            options: qualities,
                            forced: true,
                            onChange: (quality) => this.changeQuality(quality),
                        };

                        this.player = new window.Plyr(video, options);
                        this.bindTracking(video);
                        this.bindFullscreenAndAutoplay(video);
                        this.setupCustomControls();
                    });

                    hls.on(window.Hls.Events.ERROR, (event, data) => {
                        if (! data.fatal) {
                            return;
                        }

                        if (data.type === window.Hls.ErrorTypes.NETWORK_ERROR) {
                            hls.startLoad();
                        } else if (data.type === window.Hls.ErrorTypes.MEDIA_ERROR) {
                            hls.recoverMediaError();
                        } else {
                            hls.destroy();
                            this.showFallback();
                        }
                    });

                    hls.loadSource(src);
                    hls.attachMedia(video);
                },

                setupCustomControls() {
                    if (!this.player || !config.hasPlaylist) return;

                    const inject = () => {
                        const container = this.player.elements?.container;
                        if (!container) return;

                        // 1. Wstrzyknięcie przycisków Poprzedni / Następny do paska kontrolek (.plyr__controls) obok przycisku Play
                        const controls = this.player.elements.controls;
                        if (controls && !controls.querySelector('#mytube-nav-buttons')) {
                            const playBtn = controls.querySelector('[data-plyr="play"]');
                            if (playBtn) {
                                const navWrapper = document.createElement('div');
                                navWrapper.id = 'mytube-nav-buttons';
                                navWrapper.className = 'flex items-center gap-0.5';

                                // Poprzedni
                                if (config.prevVideoUrl) {
                                    const prevA = document.createElement('a');
                                    prevA.href = config.prevVideoUrl;
                                    prevA.className = 'plyr__control text-quartz hover:text-frosted-lilac';
                                    prevA.setAttribute('aria-label', '{{ __('Poprzedni film:') }} ' + (config.prevVideoTitle || ''));
                                    prevA.title = '{{ __('Poprzedni film:') }} ' + (config.prevVideoTitle || '');
                                    prevA.innerHTML = '<svg viewBox="0 0 24 24" style="width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2.2;"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>';
                                    prevA.addEventListener('click', (e) => {
                                        e.stopPropagation();
                                        if (document.fullscreenElement || (this.player && this.player.fullscreen && this.player.fullscreen.active)) {
                                            sessionStorage.setItem('myTube_fullscreen', '1');
                                        }
                                    });
                                    prevA.addEventListener('mousedown', (e) => e.stopPropagation());
                                    prevA.addEventListener('touchstart', (e) => e.stopPropagation());
                                    navWrapper.appendChild(prevA);
                                } else {
                                    const prevBtn = document.createElement('button');
                                    prevBtn.type = 'button';
                                    prevBtn.disabled = true;
                                    prevBtn.className = 'plyr__control text-ash/30 cursor-not-allowed';
                                    prevBtn.setAttribute('aria-label', '{{ __('Brak poprzedniego filmu') }}');
                                    prevBtn.innerHTML = '<svg viewBox="0 0 24 24" style="width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2.2;"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>';
                                    navWrapper.appendChild(prevBtn);
                                }

                                // Następny
                                if (config.nextVideoUrl) {
                                    const nextA = document.createElement('a');
                                    nextA.href = config.nextVideoUrl;
                                    nextA.className = 'plyr__control text-quartz hover:text-frosted-lilac';
                                    nextA.setAttribute('aria-label', '{{ __('Następny film:') }} ' + (config.nextVideoTitle || ''));
                                    nextA.title = '{{ __('Następny film:') }} ' + (config.nextVideoTitle || '');
                                    nextA.innerHTML = '<svg viewBox="0 0 24 24" style="width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2.2;"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>';
                                    nextA.addEventListener('click', (e) => {
                                        e.stopPropagation();
                                        if (document.fullscreenElement || (this.player && this.player.fullscreen && this.player.fullscreen.active)) {
                                            sessionStorage.setItem('myTube_fullscreen', '1');
                                        }
                                    });
                                    nextA.addEventListener('mousedown', (e) => e.stopPropagation());
                                    nextA.addEventListener('touchstart', (e) => e.stopPropagation());
                                    navWrapper.appendChild(nextA);
                                } else {
                                    const nextBtn = document.createElement('button');
                                    nextBtn.type = 'button';
                                    nextBtn.disabled = true;
                                    nextBtn.className = 'plyr__control text-ash/30 cursor-not-allowed';
                                    nextBtn.setAttribute('aria-label', '{{ __('Brak następnego filmu') }}');
                                    nextBtn.innerHTML = '<svg viewBox="0 0 24 24" style="width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2.2;"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>';
                                    navWrapper.appendChild(nextBtn);
                                }

                                playBtn.parentNode.insertBefore(navWrapper, playBtn.nextSibling);
                            }
                        }

                        // 2. Wstrzyknięcie opcji playlisty do menu ustawień Plyr (.plyr__menu__container [role="menu"])
                        const popup = this.player.elements?.settings?.popup;
                        const homeMenu = popup?.querySelector('[id$="-home"] [role="menu"]') || popup?.querySelector('[role="menu"]');

                        if (homeMenu && !homeMenu.querySelector('#mytube-playlist-menu-section')) {
                            const wrapper = document.createElement('div');
                            wrapper.id = 'mytube-playlist-menu-section';

                            const separator = document.createElement('div');
                            separator.className = 'my-1 border-t border-obsidian-edge/80';
                            wrapper.appendChild(separator);

                            // Element Autostart
                            const autoplayBtn = document.createElement('button');
                            autoplayBtn.type = 'button';
                            autoplayBtn.className = 'plyr__control w-full flex items-center justify-between text-body-sm text-left hover:bg-cobalt/60 rounded px-2 py-1.5 transition text-quartz';
                            autoplayBtn.innerHTML = '<span class="flex items-center gap-2"><span>▶</span> <span>{{ __('Autostart') }}</span></span><span class="plyr__menu__value text-caption text-frosted-lilac font-mono">' + (this.autoplayState ? '{{ __('Wł.') }}' : '{{ __('Wył.') }}') + '</span>';
                            autoplayBtn.addEventListener('click', (e) => {
                                e.stopPropagation();
                                e.preventDefault();
                                this.toggleAutoplay();
                                const val = autoplayBtn.querySelector('span.plyr__menu__value');
                                if (val) val.textContent = this.autoplayState ? '{{ __('Wł.') }}' : '{{ __('Wył.') }}';
                            });
                            autoplayBtn.addEventListener('mousedown', (e) => e.stopPropagation());
                            autoplayBtn.addEventListener('touchstart', (e) => e.stopPropagation());
                            wrapper.appendChild(autoplayBtn);

                            // Element Pętla
                            const loopBtn = document.createElement('button');
                            loopBtn.type = 'button';
                            loopBtn.className = 'plyr__control w-full flex items-center justify-between text-body-sm text-left hover:bg-cobalt/60 rounded px-2 py-1.5 transition text-quartz';
                            const getLoopLabel = (mode) => mode === 'one' ? '{{ __('Bieżący') }}' : (mode === 'all' ? '{{ __('Cała') }}' : '{{ __('Wył.') }}');
                            loopBtn.innerHTML = '<span class="flex items-center gap-2"><span>🔁</span> <span>{{ __('Pętla') }}</span></span><span class="plyr__menu__value text-caption text-frosted-lilac font-mono">' + getLoopLabel(this.loopState) + '</span>';
                            loopBtn.addEventListener('click', (e) => {
                                e.stopPropagation();
                                e.preventDefault();
                                this.toggleLoop();
                                const val = loopBtn.querySelector('span.plyr__menu__value');
                                if (val) val.textContent = getLoopLabel(this.loopState);
                            });
                            loopBtn.addEventListener('mousedown', (e) => e.stopPropagation());
                            loopBtn.addEventListener('touchstart', (e) => e.stopPropagation());
                            wrapper.appendChild(loopBtn);

                            // Element Losowo
                            const shuffleBtn = document.createElement('button');
                            shuffleBtn.type = 'button';
                            shuffleBtn.className = 'plyr__control w-full flex items-center justify-between text-body-sm text-left hover:bg-cobalt/60 rounded px-2 py-1.5 transition text-quartz';
                            shuffleBtn.innerHTML = '<span class="flex items-center gap-2"><span>🔀</span> <span>{{ __('Losowo') }}</span></span><span class="plyr__menu__value text-caption text-frosted-lilac font-mono">' + (this.shuffleState ? '{{ __('Wł.') }}' : '{{ __('Wył.') }}') + '</span>';
                            shuffleBtn.addEventListener('click', (e) => {
                                e.stopPropagation();
                                e.preventDefault();
                                this.toggleShuffle();
                                const val = shuffleBtn.querySelector('span.plyr__menu__value');
                                if (val) val.textContent = this.shuffleState ? '{{ __('Wł.') }}' : '{{ __('Wył.') }}';
                            });
                            shuffleBtn.addEventListener('mousedown', (e) => e.stopPropagation());
                            shuffleBtn.addEventListener('touchstart', (e) => e.stopPropagation());
                            wrapper.appendChild(shuffleBtn);

                            homeMenu.appendChild(wrapper);
                        }
                    };

                    if (this.player.ready) {
                        inject();
                    } else {
                        this.player.on('ready', inject);
                    }
                    setTimeout(inject, 200);
                    setTimeout(inject, 600);
                    setTimeout(inject, 1200);
                },

                toggleAutoplay() {
                    this.autoplayState = !this.autoplayState;
                    config.autoplay = this.autoplayState;
                    const component = this.$wire || (window.Livewire && window.Livewire.find(this.$el.closest('[wire\\:id]')?.getAttribute('wire:id')));
                    if (component) {
                        component.call('toggleAutoplay');
                    }
                },

                toggleLoop() {
                    this.loopState = this.loopState === 'all' ? 'one' : (this.loopState === 'one' ? 'off' : 'all');
                    config.loopMode = this.loopState;
                    const component = this.$wire || (window.Livewire && window.Livewire.find(this.$el.closest('[wire\\:id]')?.getAttribute('wire:id')));
                    if (component) {
                        component.call('toggleLoop');
                    }
                },

                toggleShuffle() {
                    this.shuffleState = !this.shuffleState;
                    config.shuffle = this.shuffleState;
                    const component = this.$wire || (window.Livewire && window.Livewire.find(this.$el.closest('[wire\\:id]')?.getAttribute('wire:id')));
                    if (component) {
                        component.call('toggleShuffle');
                    }
                },

                changeQuality(quality) {
                    if (! this.hls) {
                        return;
                    }

                    if (Number(quality) === 0) {
                        this.hls.currentLevel = -1;
                        return;
                    }

                    const index = this.hls.levels.findIndex((level) => level.height === Number(quality));

                    if (index !== -1) {
                        this.hls.currentLevel = index;
                    }
                },

                bindFullscreenAndAutoplay(video) {
                    const wasFullscreen = sessionStorage.getItem('myTube_fullscreen') === '1';

                    if (this.player) {
                        this.player.on('enterfullscreen', () => {
                            sessionStorage.setItem('myTube_fullscreen', '1');
                        });
                        this.player.on('exitfullscreen', () => {
                            if (!document.fullscreenElement) {
                                sessionStorage.removeItem('myTube_fullscreen');
                            }
                        });
                    }

                    const restoreFullscreen = () => {
                        if (wasFullscreen && this.player && !this.player.fullscreen.active) {
                            try {
                                this.player.fullscreen.enter();
                            } catch (e) {}
                        }
                    };

                    if (config.autoplay) {
                        const tryPlay = () => {
                            const promise = video.play();
                            if (promise !== undefined) {
                                promise.then(() => {
                                    restoreFullscreen();
                                }).catch(() => {
                                    video.muted = true;
                                    video.play().then(() => {
                                        restoreFullscreen();
                                    }).catch(() => {});
                                });
                            }
                        };

                        if (video.readyState >= 2) {
                            tryPlay();
                        } else {
                            video.addEventListener('canplay', tryPlay, { once: true });
                        }
                    } else if (wasFullscreen) {
                        video.addEventListener('play', restoreFullscreen, { once: true });
                    }
                },

                bindTracking(video) {
                    if (this.chapters.length > 0 || this.notes.length > 0) {
                        window.addEventListener('mytube-seek-chapter', (event) => {
                            this.seekToChapter(Number(event.detail?.start ?? 0));
                        });

                        window.addEventListener('mytube-seek-note', (event) => {
                            this.seekToNote(Number(event.detail?.start ?? 0));
                        });

                        const handleTimeSync = () => {
                            const current = Math.floor(video.currentTime || 0);
                            this.syncActiveChapter(current);
                            this.syncActiveNotes(current);
                        };

                        video.addEventListener('timeupdate', handleTimeSync);
                        video.addEventListener('seeked', handleTimeSync);
                    }

                    if (config.resumeAt > 0) {
                        const seek = () => {
                            if (video.duration && config.resumeAt < video.duration - 2) {
                                video.currentTime = config.resumeAt;
                            }
                        };

                        if (video.readyState >= 1) {
                            seek();
                        } else {
                            video.addEventListener('loadedmetadata', seek, { once: true });
                        }
                    }

                    video.addEventListener('ended', () => {
                        if (config.loopMode === 'one') {
                            video.currentTime = 0;
                            video.play();
                            return;
                        }

                        if (config.autoplay && config.nextVideoUrl) {
                            if (document.fullscreenElement || (this.player && this.player.fullscreen && this.player.fullscreen.active)) {
                                sessionStorage.setItem('myTube_fullscreen', '1');
                            }
                            window.location.href = config.nextVideoUrl;
                        }
                    });

                    if (! config.trackProgress) {
                        return;
                    }

                    video.addEventListener('playing', () => this.startTimer(video));
                    video.addEventListener('pause', () => {
                        this.stopTimer();
                        this.send(video, false);
                    });
                    video.addEventListener('ended', () => {
                        this.stopTimer();
                        this.send(video, false);
                    });
                },

                startTimer(video) {
                    this.stopTimer();
                    this.timer = setInterval(() => this.send(video, false), config.pingInterval * 1000);
                },

                stopTimer() {
                    if (this.timer) {
                        clearInterval(this.timer);
                        this.timer = null;
                    }
                },

                flush(video) {
                    this.stopTimer();
                    this.send(video, true);
                },

                send(video, beacon) {
                    if (! config.trackProgress) {
                        return;
                    }

                    const seconds = Math.floor(video.currentTime || 0);

                    if (seconds === this.lastSent) {
                        return;
                    }

                    this.lastSent = seconds;

                    const payload = new FormData();
                    payload.append('_token', config.csrf);
                    payload.append('progress_seconds', seconds);

                    if (beacon && navigator.sendBeacon) {
                        navigator.sendBeacon(config.progressUrl, payload);
                        return;
                    }

                    fetch(config.progressUrl, {
                        method: 'POST',
                        body: payload,
                        credentials: 'same-origin',
                        keepalive: true,
                        headers: { 'X-CSRF-TOKEN': config.csrf, 'X-Requested-With': 'XMLHttpRequest' },
                    }).catch(() => {});
                },

                destroy() {
                    this.stopTimer();

                    if (this.player) {
                        this.player.destroy();
                    }

                    if (this.hls) {
                        this.hls.destroy();
                    }
                },
            };
        };
    </script>

    @if ($video->is_blocked)
        <div class="rounded-card border border-danger/40 bg-danger/15 p-4 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 text-quartz">
            <div class="flex items-center gap-3">
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-danger/15 text-danger font-bold">!</span>
                <div>
                    <h3 class="text-body-sm font-semibold text-danger">{{ __('Ten materiał wideo został zablokowany przez administratora') }}</h3>
                    @if ($video->blocked_reason)
                        <p class="text-caption text-danger mt-0.5">{{ __('Powód:') }} {{ $video->blocked_reason }}</p>
                    @endif
                </div>
            </div>
            @if (auth()->user()?->is_admin)
                <button
                    type="button"
                    wire:click="toggleBlock"
                    class="pill-quiet !border-success/40 text-success hover:!bg-success/15 !text-caption self-start sm:self-auto"
                >
                    {{ __('Odblokuj film') }}
                </button>
            @endif
        </div>
    @endif

    @php
        // Boczna kolumna obsługuje playlistę i/lub spis rozdziałów.
        $hasSidebar = $playlist || count($chapters) > 0;
    @endphp

    {{-- Układ główny: wideo + boczny panel (rozdziały, playlista) --}}
    <div class="{{ $hasSidebar ? 'grid grid-cols-1 xl:grid-cols-12 gap-8 items-start' : 'w-full' }}">
        {{-- Lewa kolumna: Odtwarzacz, Metadane, Opis, Komentarze --}}
        <div class="{{ $hasSidebar ? 'xl:col-span-8 min-w-0 space-y-6' : 'w-full space-y-6' }}">
            {{-- Odtwarzacz z fioletowym cobalt oraz przyciskami Poprzedni/Następny w nakładce (overlay) --}}
            @if ($video->isPlayable() || (auth()->user()?->is_admin && $video->processing_status === \App\Enums\VideoProcessingStatus::COMPLETED && $video->hls_path))
                <div class="mytube-stage" data-notes-available="{{ count($notes) > 0 ? '1' : '0' }}">
                    <div
                        wire:ignore
                        x-data="myTubePlayer({
                            src: @js($video->streamUrl()),
                            resumeAt: @js($resumeAt),
                            pingInterval: @js($pingInterval),
                            trackProgress: @js(auth()->check()),
                            progressUrl: @js(route('videos.progress', $video)),
                            csrf: @js(csrf_token()),
                            captionsActive: @js(count($tracks) > 0),
                            autoplay: @js($autoplay),
                            loopMode: @js($loopMode),
                            hasPlaylist: @js((bool) $playlist),
                            shuffle: @js($shuffle),
                            prevVideoUrl: @js($prevVideo ? $this->playlistUrlForVideo($prevVideo) : null),
                            prevVideoTitle: @js($prevVideo?->title),
                            nextVideoUrl: @js($nextVideo ? $this->playlistUrlForVideo($nextVideo) : null),
                            nextVideoTitle: @js($nextVideo?->title),
                            chapters: @js($chapters),
                            notes: @js($notes),
                        })"
                        @mousemove="triggerActivity()"
                        @touchstart="triggerActivity()"
                        class="mytube-stage__video group mx-auto max-h-[calc(100vh-9rem)] max-w-[calc((100vh-9rem)*16/9)]"
                    >
                    <video
                        x-ref="video"
                        class="w-full"
                        playsinline
                        controls
                        @if ($video->thumbnailUrl()) poster="{{ $video->thumbnailUrl() }}" @endif
                    >
                        @foreach ($tracks as $track)
                            <track
                                kind="captions"
                                src="{{ $track['src'] }}"
                                srclang="{{ $track['srclang'] }}"
                                label="{{ $track['label'] }}"
                                @if ($loop->first) default @endif
                            >
                        @endforeach
                    </video>

                    {{-- Subtelna nakładka kontrolek playlisty na ekranie wideo (pojawia się po najechaniu na wideo) --}}
                    @if ($playlist)
                        {{-- Górny subtelny pasek kontrolek playlisty (Autostart, Pętla, Losowo, Poprzedni, Następny) --}}
                        <div
                            @click.stop
                            @mousedown.stop
                            @touchstart.stop
                            class="pointer-events-none absolute inset-x-0 top-0 z-20 flex items-center justify-between p-3 sm:p-4 bg-gradient-to-b from-ink/80 via-ink/40 to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100 focus-within:opacity-100"
                            :class="userInteracting ? 'opacity-100' : ''"
                        >
                            {{-- Lewa strona nakładki: Tytuł i licznik playlisty --}}
                            <div class="pointer-events-auto flex items-center gap-2 min-w-0 max-w-[50%]" @click.stop @mousedown.stop>
                                <a
                                    href="{{ route('playlists.show', $playlist) }}"
                                    class="truncate text-caption font-medium text-quartz/90 hover:text-frosted-lilac bg-ink/60 border border-sapphire/50 backdrop-blur-md px-2.5 py-1 rounded-pill transition shadow-lg"
                                    title="Przejdź do playlisty: {{ $playlist->title }}"
                                >
                                    <span class="text-frosted-lilac font-bold mr-1">☰</span> {{ $playlist->title }}
                                </a>
                                <span class="shrink-0 rounded-pill bg-ink/60 border border-sapphire/50 px-2 py-1 text-[11px] font-mono text-ash backdrop-blur-md shadow-lg">
                                    {{ $playlistIndex }} / {{ $playlistTotal }}
                                </span>
                            </div>

                            {{-- Prawa strona nakładki: Subtelne przyciski Autostart, Pętla, Losowo, Poprzedni, Następny --}}
                            <div class="pointer-events-auto flex items-center gap-1.5 bg-ink/70 border border-sapphire/60 backdrop-blur-md px-2 py-1 rounded-pill shadow-xl" @click.stop @mousedown.stop>
                                {{-- Autostart --}}
                                <button
                                    type="button"
                                    wire:click="toggleAutoplay"
                                    @click.stop
                                    @mousedown.stop
                                    class="flex items-center gap-1 px-2.5 py-1 rounded-pill text-[12px] font-medium transition {{ $autoplay ? 'bg-signal-blue/25 text-frosted-lilac border border-signal-blue/40' : 'text-ash hover:text-quartz hover:bg-cobalt/50 border border-transparent' }}"
                                    title="{{ $autoplay ? __('Autostart: WŁĄCZONY (kliknij, aby wyłączyć)') : __('Autostart: WYŁĄCZONY (kliknij, aby włączyć)') }}"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        @if ($autoplay)
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.347a1.125 1.125 0 0 1 0 1.972l-11.54 6.347a1.125 1.125 0 0 1-1.667-.986V5.653Z" />
                                        @else
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25v13.5m-7.5-13.5v13.5" />
                                        @endif
                                    </svg>
                                    <span class="hidden sm:inline">{{ __('Autostart') }}</span>
                                </button>

                                {{-- Pętla (Loop) --}}
                                <button
                                    type="button"
                                    wire:click="toggleLoop"
                                    @click.stop
                                    @mousedown.stop
                                    class="flex items-center gap-1 px-2.5 py-1 rounded-pill text-[12px] font-medium transition {{ $loopMode && $loopMode !== 'off' ? 'bg-signal-blue/25 text-frosted-lilac border border-signal-blue/40' : 'text-ash hover:text-quartz hover:bg-cobalt/50 border border-transparent' }}"
                                    title="@if($loopMode === 'all') {{ __('Pętla: CAŁA PLAYLISTA') }} @elseif($loopMode === 'one') {{ __('Pętla: BIEŻĄCY FILM') }} @else {{ __('Pętla: WYŁĄCZONA') }} @endif"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                    <span class="hidden sm:inline">
                                        @if($loopMode === 'one') 1 @elseif($loopMode === 'all') {{ __('Cała') }} @else {{ __('Pętla') }} @endif
                                    </span>
                                </button>

                                {{-- Losowo (Shuffle) --}}
                                <button
                                    type="button"
                                    wire:click="toggleShuffle"
                                    @click.stop
                                    @mousedown.stop
                                    class="flex items-center gap-1 px-2.5 py-1 rounded-pill text-[12px] font-medium transition {{ $shuffle ? 'bg-signal-blue/25 text-frosted-lilac border border-signal-blue/40' : 'text-ash hover:text-quartz hover:bg-cobalt/50 border border-transparent' }}"
                                    title="{{ $shuffle ? __('Odtwarzanie losowe: WŁĄCZONE') : __('Odtwarzanie losowe: WYŁĄCZONE') }}"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 12c0-1.232-.046-2.453-.138-3.662a4.006 4.006 0 0 0-3.7-3.7 48.678 48.678 0 0 0-7.324 0 4.006 4.006 0 0 0-3.7 3.7c-.017.22-.032.441-.046.662M4.5 12c0 1.232.046 2.453.138 3.662a4.006 4.006 0 0 0 3.7 3.7 48.656 48.656 0 0 0 7.324 0 4.006 4.006 0 0 0 3.7-3.7c.017-.22.032-.441.046-.662M16 7l3-3m0 0l-3-3m3 3H9a5 5 0 0 0-5 5M8 17l-3 3m0 0l3 3m-3-3h10a5 5 0 0 0 5-5" />
                                    </svg>
                                    <span class="hidden sm:inline">{{ __('Losowo') }}</span>
                                </button>

                                <div class="h-3.5 w-px bg-obsidian-edge mx-0.5"></div>

                                {{-- Poprzedni --}}
                                @if ($prevVideo)
                                    <a
                                        href="{{ $this->playlistUrlForVideo($prevVideo) }}"
                                        @click.stop="if (document.fullscreenElement || ($el.closest('.plyr')?.classList.contains('plyr--fullscreen-active'))) { sessionStorage.setItem('myTube_fullscreen', '1'); }"
                                        @mousedown.stop
                                        class="flex items-center justify-center h-6 w-6 rounded-full text-ash hover:text-quartz hover:bg-cobalt/60 transition"
                                        title="{{ __('Poprzedni:') }} {{ $prevVideo->title }}"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                                    </a>
                                @else
                                    <span class="flex items-center justify-center h-6 w-6 rounded-full text-ash/30 cursor-not-allowed">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                                    </span>
                                @endif

                                {{-- Następny --}}
                                @if ($nextVideo)
                                    <a
                                        href="{{ $this->playlistUrlForVideo($nextVideo) }}"
                                        @click.stop="if (document.fullscreenElement || ($el.closest('.plyr')?.classList.contains('plyr--fullscreen-active'))) { sessionStorage.setItem('myTube_fullscreen', '1'); }"
                                        @mousedown.stop
                                        class="flex items-center justify-center h-6 w-6 rounded-full text-quartz bg-signal-blue/30 hover:bg-signal-blue hover:text-ink transition"
                                        title="{{ __('Następny:') }} {{ $nextVideo->title }}"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                @else
                                    <span class="flex items-center justify-center h-6 w-6 rounded-full text-ash/30 cursor-not-allowed">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Boczne duże przyciski Poprzedni / Następny po bokach ekranu (widoczne przy hoverze) --}}
                        @if ($prevVideo)
                            <a
                                href="{{ $this->playlistUrlForVideo($prevVideo) }}"
                                @click.stop="if (document.fullscreenElement || ($el.closest('.plyr')?.classList.contains('plyr--fullscreen-active'))) { sessionStorage.setItem('myTube_fullscreen', '1'); }"
                                @mousedown.stop
                                class="absolute left-3 top-1/2 -translate-y-1/2 z-20 flex items-center justify-center h-11 w-11 rounded-full bg-ink/80 text-quartz border border-sapphire/60 shadow-xl backdrop-blur-md opacity-0 group-hover:opacity-100 transition-all duration-200 hover:scale-110 hover:bg-signal-blue hover:text-quartz hover:border-transparent focus:opacity-100"
                                :class="userInteracting ? 'opacity-100' : ''"
                                title="{{ __('Poprzedni:') }} {{ $prevVideo->title }}"
                                aria-label="{{ __('Poprzedni film w playliście:') }} {{ $prevVideo->title }}"
                            >
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
                                </svg>
                            </a>
                        @endif

                        @if ($nextVideo)
                            <a
                                href="{{ $this->playlistUrlForVideo($nextVideo) }}"
                                @click.stop="if (document.fullscreenElement || ($el.closest('.plyr')?.classList.contains('plyr--fullscreen-active'))) { sessionStorage.setItem('myTube_fullscreen', '1'); }"
                                @mousedown.stop
                                class="absolute right-3 top-1/2 -translate-y-1/2 z-20 flex items-center justify-center h-11 w-11 rounded-full bg-ink/80 text-quartz border border-sapphire/60 shadow-xl backdrop-blur-md opacity-0 group-hover:opacity-100 transition-all duration-200 hover:scale-110 hover:bg-signal-blue hover:text-quartz hover:border-transparent focus:opacity-100"
                                :class="userInteracting ? 'opacity-100' : ''"
                                title="{{ __('Następny:') }} {{ $nextVideo->title }}"
                                aria-label="{{ __('Następny film w playliście:') }} {{ $nextVideo->title }}"
                            >
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                                </svg>
                            </a>
                        @endif
                    @endif

                    <p x-ref="fallback" class="hidden p-6 text-center text-body-sm text-ash">
                        {{ __('Twoja przeglądarka nie obsługuje odtwarzania tego materiału.') }}
                    </p>
                </div>

                {{-- Boczny panel notatek/opisów (Markdown) zsynchronizowanych z osią czasu --}}
                @if (count($notes) > 0)
                    <aside
                        class="mytube-stage__notes"
                        wire:ignore
                        x-data="myTubeNotesPanel({ notes: @js($notes) })"
                    >
                        <div class="flex items-center justify-between border-b border-obsidian-edge pb-3 mb-4">
                            <div class="flex items-center gap-2">
                                <span class="eyebrow">{{ __('Opisy') }}</span>
                                @if ($noteTrack && $noteTrack->lang_name)
                                    <span class="text-[11px] font-mono text-ash">({{ $noteTrack->lang_name }})</span>
                                @endif
                            </div>
                            <span class="text-caption text-ash font-mono" x-text="activeIndices.length + ' z ' + notes.length + ' akt.'"></span>
                        </div>

                        <div class="space-y-4">
                            @foreach ($notes as $index => $note)
                                <article
                                    class="note-card border border-obsidian-edge/80 rounded-card bg-void/90 p-4 transition-all duration-200 shadow-sm"
                                    data-note-index="{{ $index }}"
                                    hidden
                                >
                                    @if (!empty($note['title']))
                                        <div class="flex items-center justify-between gap-2 border-b border-obsidian-edge/50 pb-2 mb-2.5">
                                            <h3 class="text-body font-medium text-quartz leading-snug">{{ $note['title'] }}</h3>
                                            <button
                                                type="button"
                                                @click="seek({{ $note['start'] }})"
                                                class="shrink-0 font-mono text-[11px] text-frosted-lilac hover:underline"
                                                title="{{ __('Przewiń do:') }} {{ \App\Support\Timecode::toLabel($note['start']) }}"
                                            >
                                                {{ \App\Support\Timecode::toLabel($note['start']) }}
                                            </button>
                                        </div>
                                    @else
                                        <div class="flex justify-end mb-2">
                                            <button
                                                type="button"
                                                @click="seek({{ $note['start'] }})"
                                                class="font-mono text-[11px] text-frosted-lilac hover:underline"
                                                title="{{ __('Przewiń do:') }} {{ \App\Support\Timecode::toLabel($note['start']) }}"
                                            >
                                                {{ \App\Support\Timecode::toLabel($note['start']) }} - {{ \App\Support\Timecode::toLabel($note['end']) }}
                                            </button>
                                        </div>
                                    @endif

                                    {{-- Wyrenderowany HTML notatki (zabezpieczony w NoteService::renderMarkdown() przez html_input => escape) --}}
                                    <div class="note-body">
                                        {!! $note['html'] !!}
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </aside>
                @endif
            </div>
            @elseif ($video->is_blocked && ! auth()->user()?->is_admin)
                <div class="grid aspect-video place-items-center rounded-card border border-danger/40 bg-ink text-center">
                    <div class="px-6">
                        <p class="eyebrow mb-2 text-danger">{{ __('Blokada materiału') }}</p>
                        <h2 class="text-heading-sm font-medium text-quartz">{{ __('Odtwarzanie jest zablokowane') }}</h2>
                        <p class="mt-2 text-body-sm text-ash">
                            {{ __('Film narusza zasady serwisu lub został wstrzymany przez moderatora.') }}
                        </p>
                    </div>
                </div>
            @else
                <div class="grid aspect-video place-items-center rounded-card border border-sapphire/50 bg-deep-sea text-center">
                    <div class="px-6">
                        <p class="eyebrow mb-2">{{ __('Przetwarzanie w toku') }}</p>
                        <h2 class="text-heading-sm font-medium text-quartz">{{ __('Film jest przygotowywany') }}</h2>
                        <p class="mt-2 text-body-sm text-ash">
                            {{ __('Trwa fragmentacja HLS i generowanie wariantów jakości. Odśwież stronę za chwilę.') }}
                        </p>
                    </div>
                </div>
            @endif

            {{-- Nagłówek wideo: Display Headline --}}
            <div>
                <h1 class="text-heading font-medium tracking-tight text-quartz">{{ $video->title }}</h1>

                <div class="mt-4 flex flex-col gap-4 border-b border-obsidian-edge pb-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-pill border border-sapphire/40 bg-cobalt text-body-sm font-medium uppercase text-quartz">
                            {{ mb_substr($video->user?->name ?? '?', 0, 1) }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-body-sm font-medium text-quartz">{{ $video->user?->name ?? __('Nieznany autor') }}</p>
                            <p class="text-caption text-ash">
                                {{ trans_choice('{1} :count wyświetlenie|[2,4] :count wyświetlenia|:count wyświetleń', $video->views_count, ['count' => number_format($video->views_count, 0, ',', ' ')]) }}
                                &middot; {{ $video->created_at?->diffForHumans() }}
                                @if ($video->duration_seconds)
                                    &middot; {{ $video->durationForHumans() }}
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        {{-- Przycisk Zapisz do playlisty --}}
                        <button
                            type="button"
                            wire:click="openPlaylistModal"
                            class="pill-quiet !px-3.5 !py-2 !text-caption inline-flex items-center gap-1.5"
                        >
                            <svg class="h-4 w-4 text-frosted-lilac" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>{{ __('Zapisz') }}</span>
                        </button>

                        {{-- Przycisk Udostępnij / Osadź --}}
                        <button
                            type="button"
                            @click="shareModalOpen = true"
                            class="pill-quiet !px-3.5 !py-2 !text-caption inline-flex items-center gap-1.5"
                        >
                            <svg class="h-4 w-4 text-frosted-lilac" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 1 0 0 2.186m0-2.186c.18.324.283.696.283 1.093s-.103.77-.283 1.093m0-2.186 9.566-5.314m-9.566 7.5 9.566 5.314m0 0a2.25 2.25 0 1 0 3.935 2.186 2.25 2.25 0 0 0-3.935-2.186Zm0-12.814a2.25 2.25 0 1 0 3.933-2.185 2.25 2.25 0 0 0-3.933 2.185Z" />
                            </svg>
                            <span>{{ __('Udostępnij') }}</span>
                        </button>

                        {{-- Przełącznik notatek/opisów wideo (układ 2/3 obraz, 1/3 kod) --}}
                        @if (count($notes) > 0)
                            <button
                                type="button"
                                role="switch"
                                :aria-checked="notesActive ? 'true' : 'false'"
                                @click="toggleNotes()"
                                class="pill-quiet !px-3.5 !py-1.5 !text-caption inline-flex items-center gap-2.5 transition-all duration-200"
                                :class="notesActive ? '!border-signal-blue/60 bg-signal-blue/15 text-quartz' : 'text-ash hover:text-quartz'"
                                title="{{ __('Włącz lub wyłącz boczny panel kodu i opisów (układ 2/3 obraz : 1/3 kod)') }}"
                            >
                                <svg class="h-4 w-4 transition-colors" :class="notesActive ? 'text-frosted-lilac' : 'text-ash'" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75 22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3-4.5 16.5" />
                                </svg>
                                <span class="font-medium">{{ __('Opisy / Kod') }}</span>

                                {{-- Przełącznik suwakowy (toggle switch) --}}
                                <span
                                    class="relative inline-flex h-4 w-7 shrink-0 cursor-pointer rounded-full border transition-colors duration-200 ease-in-out focus:outline-none"
                                    :class="notesActive ? 'bg-signal-blue border-signal-blue' : 'bg-obsidian-edge border-obsidian-edge/80'"
                                    aria-hidden="true"
                                >
                                    <span
                                        class="pointer-events-none inline-block h-3 w-3 transform rounded-full bg-quartz shadow-sm ring-0 transition duration-200 ease-in-out mt-[1px]"
                                        :class="notesActive ? 'translate-x-3 bg-abyss' : 'translate-x-0.5 bg-mist'"
                                    ></span>
                                </span>
                            </button>
                        @endif

                        @can('update', $video)
                            <a href="{{ route('videos.edit', $video) }}" class="pill-quiet !px-3.5 !py-2 !text-caption">
                                {{ __('Edytuj') }}
                            </a>
                        @endcan

                        @if (auth()->user()?->is_admin)
                            <button
                                type="button"
                                wire:click="toggleBlock"
                                class="pill-quiet !px-3.5 !py-2 !text-caption {{ $video->is_blocked ? '!border-success/40 text-success hover:!bg-success/15' : '!border-warning/40 text-warning hover:!bg-warning/15' }}"
                            >
                                {{ $video->is_blocked ? __('Odblokuj') : __('Zablokuj') }}
                            </button>
                            <button
                                type="button"
                                wire:click="deleteVideo"
                                wire:confirm="{{ __('Czy na pewno chcesz TRWALE usunąć ten film jako administrator?') }}"
                                class="pill-quiet !px-3.5 !py-2 !text-caption !border-danger/40 text-danger hover:!bg-danger/15"
                            >
                                {{ __('Usuń trwale') }}
                            </button>
                        @endif

                        <livewire:video.votes :video="$video" :key="'votes-'.$video->id" />
                    </div>
                </div>
            </div>

            {{-- Opis wideo w panelu Graphite --}}
            <div x-data="{ rozwiniety: false }" class="surface-card p-5">
                @if ($video->category)
                    <a href="{{ route('categories.show', $video->category) }}"
                       class="pill-quiet !px-3 !py-1 !text-caption">
                        {{ $video->category->name }}
                    </a>
                @endif

                @if (filled($video->description))
                    <p class="mt-3 max-w-prose whitespace-pre-line text-body-sm text-mist leading-relaxed" :class="rozwiniety ? '' : 'line-clamp-3'">{{ $video->description }}</p>

                    <button
                        type="button"
                        @click="rozwiniety = ! rozwiniety"
                        class="mt-2 text-caption font-medium text-frosted-lilac hover:underline"
                        x-text="rozwiniety ? '{{ __('Pokaż mniej') }}' : '{{ __('Pokaż więcej') }}'"
                    ></button>
                @else
                    <p class="mt-3 text-body-sm text-ash">{{ __('Autor nie dodał opisu.') }}</p>
                @endif
            </div>

            <div>
                <livewire:video.comments :video="$video" :key="'comments-'.$video->id" />
            </div>
        </div>

        {{-- Prawa kolumna: rozdziały (nad playlistą) i lista odtwarzania --}}
        @if ($hasSidebar)
            <div class="xl:col-span-4 min-w-0 space-y-6">
                @if (count($chapters) > 0)
                    <div
                        class="surface-card overflow-hidden shadow-card"
                        x-data="myTubeChapterPanel({ chapters: @js($chapters) })"
                    >
                        {{-- Okienko z opisem aktualnie odtwarzanego rozdziału --}}
                        <div class="border-b border-obsidian-edge bg-void/80 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <span class="eyebrow mb-1 block">{{ __('Rozdziały') }}</span>
                                    <h2 class="truncate text-subheading font-medium text-quartz"
                                        x-text="active ? active.title : '{{ __('Spis rozdziałów') }}'">{{ __('Spis rozdziałów') }}</h2>
                                    <p class="mt-0.5 text-caption text-ash">
                                        <span x-show="active" class="font-mono text-frosted-lilac" x-text="active ? formatTime(active.start) : ''"></span>
                                        <span x-show="active">&middot;</span>
                                        <span x-text="(activeIndex >= 0 ? (activeIndex + 1) + ' z ' : '') + chapters.length + ' {{ __('rozdz.') }}'"></span>
                                    </p>
                                </div>

                                @if ($chapterTracks->count() > 1)
                                    {{-- Wybór wersji językowej rozdziałów --}}
                                    <select
                                        wire:model.live="chapterLang"
                                        class="field !w-auto shrink-0 !px-2 !py-1 !text-caption"
                                        title="{{ __('Język rozdziałów') }}"
                                    >
                                        @foreach ($chapterTracks as $track)
                                            <option value="{{ $track->lang_code }}">{{ $track->lang_name }}</option>
                                        @endforeach
                                    </select>
                                @endif
                            </div>

                            {{-- Opis przypisany do bieżącego momentu filmu --}}
                            <p
                                x-show="active && active.description"
                                x-transition.opacity
                                class="mt-3 border-l-2 border-signal-blue/60 pl-3 text-body-sm leading-relaxed text-mist"
                                x-text="active ? active.description : ''"
                            ></p>
                        </div>

                        {{-- Klikalny spis treści --}}
                        <div class="max-h-[22rem] divide-y divide-obsidian-edge/40 overflow-y-auto">
                            <template x-for="(chapter, index) in chapters" :key="chapter.start">
                                <button
                                    type="button"
                                    @click="seek(chapter.start)"
                                    class="flex w-full items-start gap-3 p-3 text-left transition"
                                    :class="index === activeIndex ? 'bg-cobalt border-l-2 border-signal-blue' : 'hover:bg-cobalt/40 border-l-2 border-transparent'"
                                >
                                    <span
                                        class="shrink-0 font-mono text-[11px] pt-0.5"
                                        :class="index === activeIndex ? 'text-frosted-lilac font-bold' : 'text-ash'"
                                        x-text="formatTime(chapter.start)"
                                    ></span>
                                    <span class="min-w-0 flex-1">
                                        <span
                                            class="block truncate text-body-sm"
                                            :class="index === activeIndex ? 'text-quartz font-medium' : 'text-mist'"
                                            x-text="chapter.title"
                                        ></span>
                                        <span
                                            x-show="chapter.description"
                                            class="mt-0.5 block line-clamp-2 text-caption text-ash"
                                            x-text="chapter.description"
                                        ></span>
                                    </span>
                                </button>
                            </template>
                        </div>

                        @can('update', $video)
                            <a href="{{ route('videos.chapters', $video) }}"
                                class="block border-t border-obsidian-edge bg-void/60 p-3 text-center text-caption text-ash transition hover:text-frosted-lilac">
                                {{ __('Edytuj rozdziały') }}
                            </a>
                        @endcan
                    </div>
                @endif

                @if ($playlist)
                <div class="surface-card sticky top-20 overflow-hidden shadow-card">
                    <div class="border-b border-obsidian-edge bg-void/80 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <span class="eyebrow block mb-1">{{ __('Playlista') }}</span>
                                <h2 class="text-subheading font-medium text-quartz truncate">{{ $playlist->title }}</h2>
                                <p class="text-caption text-ash mt-0.5">{{ $playlist->user->name }} &middot; {{ __('film :current z :total', ['current' => $playlistIndex, 'total' => $playlistTotal]) }}</p>
                            </div>
                            <a href="{{ route('playlists.show', $playlist) }}" class="pill-quiet !px-3 !py-1 !text-caption shrink-0">
                                {{ __('Zobacz całą') }}
                            </a>
                        </div>
                    </div>

                    <div class="max-h-[calc(100vh-14rem)] divide-y divide-obsidian-edge/40 overflow-y-auto">
                        @foreach ($playlist->videos as $index => $itemVideo)
                            @php
                                $isCurrent = $itemVideo->id === $video->id;
                            @endphp
                            <a
                                href="{{ $this->playlistUrlForVideo($itemVideo) }}"
                                class="flex items-center gap-3 p-3 transition {{ $isCurrent ? 'bg-cobalt border-l-2 border-signal-blue' : 'hover:bg-cobalt/40' }}"
                            >
                                <span class="w-5 text-center font-mono text-[11px] shrink-0 {{ $isCurrent ? 'text-frosted-lilac font-bold' : 'text-ash' }}">
                                    @if ($isCurrent)
                                        ▶
                                    @else
                                        {{ $index + 1 }}
                                    @endif
                                </span>

                                <div class="relative aspect-video w-24 shrink-0 overflow-hidden rounded bg-ink border border-obsidian-edge/40">
                                    @if ($itemVideo->thumbnail_path)
                                        <img src="{{ $itemVideo->thumbnailUrl() }}" alt="{{ $itemVideo->title }}" class="h-full w-full object-cover">
                                    @else
                                        <div class="h-full w-full flex items-center justify-center text-ash/50 text-[10px]">myTube</div>
                                    @endif
                                </div>

                                <div class="min-w-0 flex-1">
                                    <p class="line-clamp-2 text-caption font-medium {{ $isCurrent ? 'text-frosted-lilac' : 'text-quartz' }}">
                                        {{ $itemVideo->title }}
                                    </p>
                                    <p class="text-[11px] text-ash mt-0.5">{{ $itemVideo->durationForHumans() }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        @endif
    </div>

    {{-- Modal Zapisywania do Playlisty --}}
    @if ($showPlaylistModal)
        <div
            x-data
            @keydown.escape.window="$wire.set('showPlaylistModal', false)"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
        >
            <div
                @click="$wire.set('showPlaylistModal', false)"
                class="fixed inset-0 bg-ink/80 backdrop-blur-sm"
            ></div>

            <div class="relative w-full max-w-md overflow-hidden rounded-card border border-sapphire/50 bg-deep-sea p-6 shadow-2xl">
                <div class="flex items-center justify-between border-b border-obsidian-edge pb-3">
                    <h3 class="text-heading-sm font-medium text-quartz">{{ __('Zapisz film do playlisty') }}</h3>
                    <button
                        type="button"
                        wire:click="$set('showPlaylistModal', false)"
                        class="rounded-pill p-1.5 text-ash hover:bg-cobalt hover:text-quartz transition"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                @if (session('playlist_status'))
                    <div class="mt-3 rounded border border-signal-blue/40 bg-cobalt p-2.5 text-caption text-quartz">
                        {{ session('playlist_status') }}
                    </div>
                @endif

                {{-- Lista playlist użytkownika z checkboxami --}}
                <div class="mt-4 max-h-60 space-y-2 overflow-y-auto">
                    @forelse ($userPlaylists as $pl)
                        @php
                            $hasVideo = $pl->items->contains('video_id', $video->id);
                        @endphp
                        <label class="flex items-center justify-between gap-3 rounded-card border border-obsidian-edge/50 bg-void/50 p-3 transition hover:bg-cobalt cursor-pointer">
                            <span class="truncate text-body-sm text-quartz">{{ $pl->title }}</span>
                            <input
                                type="checkbox"
                                wire:click="toggleVideoInPlaylist({{ $pl->id }})"
                                @checked($hasVideo)
                                class="h-4 w-4 rounded border-obsidian-edge bg-ink text-frosted-lilac focus:ring-signal-blue"
                            >
                        </label>
                    @empty
                        <p class="py-3 text-center text-caption text-ash">{{ __('Nie posiadasz jeszcze żadnej playlisty.') }}</p>
                    @endforelse
                </div>

                {{-- Formularz szybkiego utworzenia nowej playlisty --}}
                <div class="mt-5 border-t border-obsidian-edge pt-4">
                    <p class="mb-2 text-caption font-medium text-mist">{{ __('Utwórz nową playlistę:') }}</p>
                    <form wire:submit="createPlaylistAndAdd" class="space-y-3">
                        <div>
                            <input
                                type="text"
                                wire:model="newPlaylistTitle"
                                placeholder="{{ __('Nazwa playlisty...') }}"
                                class="field !py-2 !text-body-sm @error('newPlaylistTitle') border-danger/40 @enderror"
                            >
                            @error('newPlaylistTitle')
                                <p class="mt-1 text-[11px] text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex items-center gap-2">
                            <select
                                wire:model="newPlaylistVisibility"
                                class="field !py-1.5 !text-caption bg-ink"
                            >
                                <option value="public">{{ __('Publiczna') }}</option>
                                <option value="unlisted">{{ __('Niepubliczna') }}</option>
                                <option value="private">{{ __('Prywatna') }}</option>
                            </select>

                            <button type="submit" class="pill-solid !px-4 !py-1.5 !text-caption shrink-0">
                                {{ __('Utwórz i dodaj') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Udostępniania i Kodu Osadzania (Embed) --}}
    <div
        x-show="shareModalOpen"
        x-cloak
        @keydown.escape.window="shareModalOpen = false"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        aria-labelledby="modal-title"
        role="dialog"
        aria-modal="true"
    >
        {{-- Tło przyciemniające --}}
        <div
            x-show="shareModalOpen"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="shareModalOpen = false"
            class="fixed inset-0 bg-ink/80 backdrop-blur-sm"
        ></div>

        {{-- Karta modala – powierzchnia Deep Sea z obrysem Obsidian Edge --}}
        <div
            x-show="shareModalOpen"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:scale-95"
            class="relative w-full max-w-xl overflow-hidden rounded-card border border-sapphire/50 bg-deep-sea p-6 shadow-[0_24px_48px_rgba(0,0,0,0.6)]"
        >
            <div class="flex items-center justify-between border-b border-obsidian-edge pb-4">
                <div>
                    <p class="eyebrow mb-1">{{ __('Udostępnianie') }}</p>
                    <h3 class="text-heading-sm font-medium text-quartz" id="modal-title">{{ __('Udostępnij lub osadź film') }}</h3>
                </div>
                <button
                    type="button"
                    @click="shareModalOpen = false"
                    class="rounded-pill p-1.5 text-ash hover:bg-cobalt hover:text-quartz transition"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Zakładki: Link vs Kod iframe (Embed) --}}
            <div class="mt-5 flex border-b border-obsidian-edge">
                <button
                    type="button"
                    @click="activeTab = 'embed'"
                    :class="activeTab === 'embed' ? 'border-signal-blue text-quartz' : 'border-transparent text-ash hover:text-mist'"
                    class="-mb-px border-b-2 px-4 py-2.5 text-body-sm font-medium transition"
                >
                    {{ __('Osadź (iFrame)') }}
                </button>
                <button
                    type="button"
                    @click="activeTab = 'link'"
                    :class="activeTab === 'link' ? 'border-signal-blue text-quartz' : 'border-transparent text-ash hover:text-mist'"
                    class="-mb-px border-b-2 px-4 py-2.5 text-body-sm font-medium transition"
                >
                    {{ __('Link bezpośredni') }}
                </button>
            </div>

            {{-- Zawartość zakładki Embed --}}
            <div x-show="activeTab === 'embed'" class="mt-5 space-y-4">
                @if ($video->visibility === \App\Enums\VideoVisibility::PRIVATE)
                    <div class="rounded-card border border-warning/40 bg-warning/15 p-3.5 text-caption text-warning">
                        <span class="font-semibold">{{ __('Uwaga:') }}</span> {{ __('Ten film jest oznaczony jako :status. Odtwarzanie w ramce iframe będzie działać tylko dla Ciebie (jako zalogowanego autora).', ['status' => __('Prywatny')]) }}
                    </div>
                @elseif ($video->visibility === \App\Enums\VideoVisibility::INTERNAL)
                    <div class="rounded-card border border-signal-blue/30 bg-cobalt p-3.5 text-caption text-mist">
                        <span class="font-semibold text-frosted-lilac">{{ __('Sieć wewnętrzna:') }}</span> {{ __('Film jest dostępny wyłącznie z autoryzowanych adresów IP.') }}
                    </div>
                @endif

                {{-- Pole z kodem HTML --}}
                <div>
                    <label class="mb-1.5 block text-caption font-medium text-mist">{{ __('Kod HTML do wklejenia na obcej stronie:') }}</label>
                    <div class="relative">
                        <textarea
                            readonly
                            rows="3"
                            class="field font-mono !text-caption text-mist select-all resize-none"
                            :value="rawEmbedCode"
                            @click="$el.select()"
                        ></textarea>
                    </div>
                </div>

                {{-- Opcje osadzania --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                    <div>
                        <label class="mb-1 block text-caption text-ash">{{ __('Rozmiar odtwarzacza') }}</label>
                        <select
                            x-model.number="embedWidth"
                            @change="embedHeight = Math.round(embedWidth * 9 / 16)"
                            class="field !py-1.5 !text-caption"
                        >
                            <option value="560">560 &times; 315 ({{ __('Standard') }})</option>
                            <option value="640">640 &times; 360 ({{ __('Zalecany') }})</option>
                            <option value="854">854 &times; 480 ({{ __('Duży') }})</option>
                            <option value="1280">1280 &times; 720 (HD)</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-caption text-ash">{{ __('Rozpocznij od czasu') }}</label>
                        <div class="flex items-center gap-2">
                            <input
                                type="text"
                                x-model="embedStartTime"
                                @input="parseStartSeconds()"
                                placeholder="0:00"
                                class="field !py-1.5 !text-caption font-mono"
                            >
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <input
                        type="checkbox"
                        id="embed-autoplay"
                        x-model="embedAutoplay"
                        class="h-4 w-4 rounded border-obsidian-edge bg-void text-frosted-lilac focus:ring-signal-blue"
                    >
                    <label for="embed-autoplay" class="text-caption text-mist cursor-pointer select-none">
                        {{ __('Autoodtwarzanie (z wyciszonym dźwiękiem)') }}
                    </label>
                </div>

                {{-- Podgląd ramki --}}
                <div class="pt-2">
                    <label class="mb-1.5 block text-caption font-medium text-ash">{{ __('Podgląd ramki:') }}</label>
                    <div class="relative w-full aspect-video rounded-card border border-sapphire/40 overflow-hidden bg-ink">
                        <iframe
                            :src="embedUrl"
                            class="w-full h-full"
                            frameborder="0"
                            allowfullscreen
                        ></iframe>
                    </div>
                </div>

                {{-- Przycisk Kopiuj --}}
                <div class="flex items-center justify-end gap-3 pt-3 border-t border-obsidian-edge">
                    <button
                        type="button"
                        @click="copy(rawEmbedCode)"
                        class="pill-solid !px-5 !py-2 !text-caption inline-flex items-center gap-2"
                    >
                        <svg x-show="!copied" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"/></svg>
                        <svg x-show="copied" class="h-4 w-4 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span x-text="copied ? '{{ __('Skopiowano kod do schowka!') }}' : '{{ __('Kopiuj kod HTML') }}'"></span>
                    </button>
                </div>
            </div>

            {{-- Zawartość zakładki Link --}}
            <div x-show="activeTab === 'link'" class="mt-5 space-y-4">
                <div>
                    <label class="mb-1.5 block text-caption font-medium text-mist">{{ __('Bezpośredni adres URL do filmu:') }}</label>
                    <div class="flex gap-2">
                        <input
                            type="text"
                            readonly
                            class="field font-mono !text-caption text-mist select-all"
                            :value="shareUrl"
                            @click="$el.select()"
                        >
                        <button
                            type="button"
                            @click="copy(shareUrl)"
                            class="pill-solid !px-4 !py-2 !text-caption shrink-0"
                        >
                            <span x-text="copied ? '{{ __('Skopiowano!') }}' : '{{ __('Kopiuj') }}'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
