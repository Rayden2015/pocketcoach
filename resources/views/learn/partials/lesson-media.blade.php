@php
    $mediaUrl = $lesson->learnerPlaybackUrl($tenant ?? $lesson->tenant);
    $playbackKind = $lesson->playbackKind();
    $studioMode = $studioMode ?? false;
    $inlinePlayable = \App\Models\Lesson::urlIsInlinePlayable($lesson->media_url ?: $mediaUrl);
@endphp
@if ($mediaUrl)
    <div class="lesson-media {{ $studioMode ? 'lesson-media--studio flex h-full w-full min-h-0' : '' }}" data-lesson-media data-media-type="{{ $playbackKind }}">
        @if (! $inlinePlayable)
            <div class="{{ $studioMode ? 'flex h-full w-full items-center justify-center bg-stone-950 p-6' : 'rounded-xl border border-amber-200 bg-amber-50 p-5' }}">
                <div class="max-w-lg text-center">
                    <p class="text-sm font-medium {{ $studioMode ? 'text-stone-100' : 'text-amber-950' }}">This file is hosted on a share page (Drive, Dropbox, Canva, etc.) and cannot play inside PocketCoach.</p>
                    <a href="{{ $lesson->media_url }}" target="_blank" rel="noopener noreferrer"
                        class="mt-3 inline-flex rounded-full bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700">Open media</a>
                </div>
            </div>
        @else
        @switch($playbackKind)
            @case(\App\Models\Lesson::TYPE_VIDEO)
                @if ($embed = \App\Models\Lesson::youtubeEmbedUrl($mediaUrl))
                    <div class="{{ $studioMode ? 'h-full w-full' : 'aspect-video w-full' }} overflow-hidden {{ $studioMode ? '' : 'rounded-xl shadow-inner' }} bg-stone-900">
                        <iframe src="{{ $embed }}" class="h-full w-full" title="{{ $lesson->title }}" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen loading="lazy"></iframe>
                    </div>
                @else
                    <div data-pc-media-host class="{{ $studioMode ? 'flex h-full w-full items-center justify-center bg-black' : '' }}">
                        <video
                            src="{{ $mediaUrl }}"
                            controls
                            class="{{ $studioMode ? 'h-full max-h-full w-full object-contain' : 'w-full max-h-[min(70vh,520px)] rounded-xl shadow-lg' }} bg-black"
                            preload="metadata"
                            playsinline
                            controlsList="nodownload"
                            data-pc-video
                        ></video>
                        <div data-pc-audio-fallback class="hidden {{ $studioMode ? 'w-full max-w-xl rounded-2xl border border-white/10 bg-stone-900 p-6' : 'rounded-xl border border-stone-200 bg-stone-50 p-4' }}">
                            <p class="mb-3 text-sm {{ $studioMode ? 'text-stone-300' : 'text-stone-600' }}">This lesson is audio — playing with the audio player.</p>
                            <audio src="{{ $mediaUrl }}" controls class="w-full" preload="metadata" data-pc-audio></audio>
                        </div>
                    </div>
                @endif
                @break
            @case(\App\Models\Lesson::TYPE_IMAGE)
                <figure class="{{ $studioMode ? 'flex h-full w-full cursor-grab items-center justify-center overflow-auto bg-stone-950 active:cursor-grabbing' : '' }}" @if ($studioMode) data-studio-image-stage @endif>
                    <img
                        src="{{ $mediaUrl }}"
                        alt="{{ $lesson->title }}"
                        class="{{ $studioMode ? 'max-h-full max-w-full origin-center object-contain transition-transform duration-150 will-change-transform' : 'max-h-[min(70vh,560px)] w-full rounded-xl bg-stone-100 object-contain shadow-sm' }}"
                        data-studio-image
                        draggable="false"
                    >
                </figure>
                @break
            @case(\App\Models\Lesson::TYPE_AUDIO)
                <div class="{{ $studioMode ? 'flex h-full w-full items-center justify-center bg-stone-950 px-6' : 'rounded-xl border border-stone-200 bg-stone-50 p-4' }}">
                    <div class="{{ $studioMode ? 'w-full max-w-xl rounded-2xl border border-white/10 bg-stone-900 p-6 shadow-xl' : 'w-full' }}">
                        @if ($studioMode)
                            <p class="mb-4 text-center text-sm font-medium text-stone-300">{{ $lesson->title }}</p>
                        @endif
                        <audio src="{{ $mediaUrl }}" controls class="w-full" preload="metadata"></audio>
                    </div>
                </div>
                @break
            @case(\App\Models\Lesson::TYPE_PDF)
                <div class="{{ $studioMode ? 'h-full w-full' : 'min-h-[28rem] w-full overflow-hidden rounded-xl border border-stone-200 bg-stone-50 shadow-inner sm:min-h-[32rem]' }}">
                    <iframe src="{{ $mediaUrl }}" class="{{ $studioMode ? 'h-full w-full' : 'h-[28rem] w-full sm:h-[32rem]' }}" title="PDF"></iframe>
                </div>
                @break
            @default
                <div class="{{ $studioMode ? 'h-full w-full' : 'min-h-[20rem] w-full overflow-hidden rounded-xl border border-stone-200 bg-stone-50' }}">
                    <iframe src="{{ $mediaUrl }}" class="{{ $studioMode ? 'h-full w-full' : 'h-[20rem] w-full' }}" title="Lesson material" allowfullscreen loading="lazy"></iframe>
                </div>
        @endswitch
        @endif
    </div>
    @if ($inlinePlayable && $playbackKind === \App\Models\Lesson::TYPE_VIDEO)
        <script>
        (function () {
            const root = document.currentScript && document.currentScript.previousElementSibling;
            if (!root) return;
            const video = root.querySelector('[data-pc-video]');
            const fallback = root.querySelector('[data-pc-audio-fallback]');
            if (!video || !fallback) return;
            const showAudio = function () {
                video.classList.add('hidden');
                fallback.classList.remove('hidden');
            };
            video.addEventListener('error', showAudio);
            video.addEventListener('loadedmetadata', function () {
                if (video.videoWidth === 0 && video.duration > 0) {
                    showAudio();
                }
            });
        })();
        </script>
    @endif
@endif
