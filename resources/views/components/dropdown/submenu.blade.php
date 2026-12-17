{{-- x-tags: dropdown.submenu --}}
{{--
    Untermenü innerhalb von <x-dropdown.list>: öffnet bei Hover (Maus) bzw. Klick (Touch) rechts daneben.
    Der Klick auf den Eintrag wird gestoppt, damit Bootstraps auto-close das äußere Menü nicht schließt.

    <x-dropdown.submenu label="Typ ändern" icon="tag">
        <x-dropdown.click click="…">…</x-dropdown.click>
    </x-dropdown.submenu>
--}}
@props([
    'label' => '',
    'icon' => null,
    'drop' => 'end', // end = rechts daneben, start = links daneben
])

<div class="position-relative" x-data="{ open: false }"
    x-init="$el.closest('.dropdown')?.addEventListener('hidden.bs.dropdown', () => open = false)"
    @mouseenter="open = true" @mouseleave="open = false">

    <button type="button" {{ $attributes->merge(['class' => 'dropdown-item d-flex align-items-center']) }}
        :class="open && 'bg-body-secondary'" @click.stop="open = !open" :aria-expanded="open">
        @if ($icon)
            <i class="bi bi-{{ $icon }} me-1"></i>
        @endif
        <span class="flex-grow-1 text-truncate">{{ $label }}</span>
        <i class="bi bi-chevron-{{ $drop === 'start' ? 'left' : 'right' }} ms-3 small"></i>
    </button>

    <div class="dropdown-menu" :class="open && 'show'"
        style="top: calc(-1 * var(--bs-dropdown-padding-y)); {{ $drop === 'start' ? 'right' : 'left' }}: 100%;">
        {{ $slot }}
    </div>

</div>
