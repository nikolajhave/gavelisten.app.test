@props([
    'size' => 'lg',
    'href' => null,
    'linked' => true,
    'name' => 'Gavelisten',
])

@php
    $logoSizes = [
        'sm' => 'h-9 sm:h-10',
        'md' => 'h-11 sm:h-12',
        'lg' => 'h-14 sm:h-16',
    ];

    $targetUrl = $href ?? route('home');

    try {
        $lightLogoUrl = \Illuminate\Support\Facades\Vite::asset('resources/images/gavelisten_logo.png');
        $darkLogoUrl = \Illuminate\Support\Facades\Vite::asset('resources/images/gavelisten_logo_dark.png');
    } catch (\Illuminate\Foundation\ViteException) {
        $lightLogoUrl = '';
        $darkLogoUrl = '';
    }

    $imageClasses = ($logoSizes[$size] ?? $logoSizes['lg']).' w-auto object-contain';
@endphp

@if ($linked)
    <a href="{{ $targetUrl }}" {{ $attributes->merge(['class' => 'inline-flex items-center shrink-0 group']) }}>
        <picture class="inline-flex items-center">
            @if ($darkLogoUrl)
                <source srcset="{{ $darkLogoUrl }}" media="(prefers-color-scheme: dark)">
            @endif
            <img
                src="{{ $lightLogoUrl }}"
                alt="{{ $name }}"
                width="512"
                height="153"
                class="{{ $imageClasses }} transition group-hover:opacity-85"
            >
        </picture>
    </a>
@else
    <div {{ $attributes->merge(['class' => 'inline-flex items-center shrink-0']) }}>
        <picture class="inline-flex items-center">
            @if ($darkLogoUrl)
                <source srcset="{{ $darkLogoUrl }}" media="(prefers-color-scheme: dark)">
            @endif
            <img
                src="{{ $lightLogoUrl }}"
                alt="{{ $name }}"
                width="512"
                height="153"
                class="{{ $imageClasses }}"
            >
        </picture>
    </div>
@endif
