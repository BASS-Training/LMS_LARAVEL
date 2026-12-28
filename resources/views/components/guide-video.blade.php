@props(['id', 'title', 'src', 'subtitles' => null])

<div
    x-data="{
        openFromMenu() {
            const dialog = this.$refs.dialog;
            if (location.hash === '#' + dialog.id && !dialog.open) dialog.showModal();
        },
        closeVideo() {
            this.$refs.player.pause();
            if (location.hash === '#' + this.$refs.dialog.id) {
                history.replaceState(history.state, '', location.pathname + location.search);
            }
        },
    }"
    x-init="$nextTick(() => openFromMenu())"
    x-on:hashchange.window="openFromMenu()"
>
    <button type="button" aria-haspopup="dialog" aria-controls="{{ $id }}"
        x-on:click="$refs.dialog.showModal()"
        {{ $attributes->class('inline-flex items-center justify-center gap-2 text-sm font-bold focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2') }}>
        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
            <circle cx="12" cy="12" r="9" stroke-width="1.5"/>
            <path d="m10 8.5 5 3.5-5 3.5z" fill="currentColor" stroke-linejoin="round"/>
        </svg>
        Tonton {{ $title }}
    </button>

    <dialog id="{{ $id }}" x-ref="dialog" aria-labelledby="{{ $id }}-title"
        x-on:close="closeVideo()"
        class="fixed inset-0 m-auto max-h-[90dvh] w-[calc(100%-2rem)] max-w-4xl overflow-auto rounded-2xl border border-gray-200 bg-white p-0 text-navy shadow-2xl backdrop:bg-navy/75">
        <div class="flex items-center justify-between gap-4 px-4 py-3 sm:px-6">
            <h2 id="{{ $id }}-title" class="text-base font-bold sm:text-lg">{{ $title }}</h2>
            <form method="dialog">
                <button type="submit" autofocus class="rounded-lg px-3 py-2 text-sm font-semibold hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2">Tutup</button>
            </form>
        </div>
        <video x-ref="player" class="block max-h-[70dvh] w-full bg-black" width="1920" height="1080"
            controls playsinline preload="none" aria-label="{{ $title }}">
            <source src="{{ $src }}" type="video/mp4">
            @if ($subtitles)
                <track src="{{ $subtitles }}" kind="subtitles" srclang="id" label="Bahasa Indonesia" default>
            @endif
            <a href="{{ $src }}">Buka {{ $title }}</a>
        </video>
    </dialog>
</div>
