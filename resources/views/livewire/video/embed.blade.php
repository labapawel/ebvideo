<div
    class="relative w-full h-full flex items-center justify-center bg-ink overflow-hidden"
    x-data="myTubeEmbedPlayer({
        src: @js($video->streamUrl()),
        start: @js($start),
        autoplay: @js($autoplay),
    })"
>
    @if ($video->isPlayable())
        <div wire:ignore class="w-full h-full flex items-center justify-center">
            <video
                x-ref="video"
                class="w-full h-full object-contain"
                playsinline
                controls
                crossorigin="anonymous"
                @if ($autoplay) autoplay muted @endif
                @if ($video->thumbnailUrl()) poster="{{ $video->thumbnailUrl() }}" @endif
            >
                @foreach ($subtitles as $subtitle)
                    <track
                        kind="captions"
                        label="{{ $subtitle->lang_name ?: $subtitle->lang_code }}"
                        srclang="{{ $subtitle->lang_code }}"
                        src="{{ route('videos.stream.subtitle', [$video, $subtitle]) }}"
                        @if ($loop->first) default @endif
                    >
                @endforeach
            </video>
        </div>
    @else
        <div class="flex flex-col items-center justify-center p-6 text-center text-ash">
            <p class="text-body-sm font-medium text-quartz">{{ __('Ten materiał wideo jest niedostępny lub trwa jego przetwarzanie.') }}</p>
        </div>
    @endif
</div>

@push('scripts')
<script>
    window.myTubeEmbedPlayer = window.myTubeEmbedPlayer || function (config) {
        return {
            hls: null,
            player: null,

            init() {
                const video = this.$refs.video;
                if (!video) return;

                if (window.Hls && window.Hls.isSupported()) {
                    this.setupHls(video, config.src);
                } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
                    video.src = config.src;
                    this.player = new window.Plyr(video, this.basePlyrOptions());
                    this.applyStartAndAutoplay(video);
                }
            },

            basePlyrOptions() {
                return {
                    captions: { active: true, update: true },
                    settings: ['captions', 'quality', 'speed'],
                    i18n: { qualityLabel: { 0: 'Auto' } },
                    autoplay: Boolean(config.autoplay),
                    controls: [
                        'play-large',
                        'play',
                        'progress',
                        'current-time',
                        'duration',
                        'mute',
                        'volume',
                        'captions',
                        'settings',
                        'pip',
                        'airplay',
                        'fullscreen'
                    ]
                };
            },

            applyStartAndAutoplay(video) {
                if (config.start > 0) {
                    const seek = () => {
                        if (video.duration && config.start < video.duration - 1) {
                            video.currentTime = config.start;
                        }
                    };
                    if (video.readyState >= 1) {
                        seek();
                    } else {
                        video.addEventListener('loadedmetadata', seek, { once: true });
                    }
                }

                if (config.autoplay) {
                    video.muted = true;
                    video.play().catch(() => {});
                }
            },

            setupHls(video, src) {
                const hls = new window.Hls({
                    startPosition: config.start > 0 ? config.start : -1
                });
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
                    this.applyStartAndAutoplay(video);
                });

                hls.on(window.Hls.Events.ERROR, (event, data) => {
                    if (!data.fatal) return;

                    if (data.type === window.Hls.ErrorTypes.NETWORK_ERROR) {
                        hls.startLoad();
                    } else if (data.type === window.Hls.ErrorTypes.MEDIA_ERROR) {
                        hls.recoverMediaError();
                    } else {
                        hls.destroy();
                    }
                });

                hls.loadSource(src);
                hls.attachMedia(video);
            },

            changeQuality(quality) {
                if (!this.hls) return;

                if (Number(quality) === 0) {
                    this.hls.currentLevel = -1;
                    return;
                }

                const index = this.hls.levels.findIndex((level) => level.height === Number(quality));
                if (index !== -1) {
                    this.hls.currentLevel = index;
                }
            },

            destroy() {
                if (this.player) this.player.destroy();
                if (this.hls) this.hls.destroy();
            }
        };
    };
</script>
@endpush
