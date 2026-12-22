{{--
    Séparateur décoratif dessiné (SVG de public/images/deco).
    $motif : ivoire, kente, ville, artisanat, savane, lagune, saveurs, monuments.
    $class : classes de marge facultatives.
    Certains motifs ont une illustration posée au centre ($decoEmblems), en WebP avec PNG de secours.
--}}
@php
    $decoName = preg_replace('/[^a-z-]/', '', (string) $motif);
    $decoFile = 'images/deco/' . $decoName . '.svg';
    $decoEmblem = (['ivoire' => 'images/deco/ivoire-embleme'])[$decoName] ?? null;
    if ($decoEmblem && ! is_file(public_path($decoEmblem . '.png'))) { $decoEmblem = null; }
@endphp
@if (is_file(public_path($decoFile)))
    @once
        <style>
            .deco-divider { max-width: 72rem; margin-left: auto; margin-right: auto; padding: 0 1.5rem; line-height: 0; pointer-events: none; user-select: none; }
            .deco-divider__in { position: relative; }
            .deco-divider.has-emblem .deco-divider__in { padding-top: 5.5%; }
            .deco-divider__emblem { position: absolute; left: 50%; bottom: 4%; width: 25%; max-width: 290px; transform: translateX(-50%); }
            .deco-divider .deco-divider__emblem img { width: 100%; height: auto; max-height: none; min-height: 0; object-fit: contain; }
            .deco-divider img { display: block; width: 100%; height: auto; max-height: 120px; object-fit: contain; }
            @media (max-width: 640px) {
                .deco-divider { padding: 0 .5rem; }
                .deco-divider img { min-height: 64px; object-fit: cover; object-position: center; }
                .deco-divider.has-emblem .deco-divider__in { padding-top: 26%; }
                .deco-divider__emblem { width: 46%; bottom: 2px; }
            }
        </style>
    @endonce
    <div class="deco-divider {{ $decoEmblem ? 'has-emblem' : '' }} {{ $class ?? '' }}" aria-hidden="true">
        <div class="deco-divider__in">
            <img src="{{ asset($decoFile) }}?v={{ @filemtime(public_path($decoFile)) }}" alt="" width="1200" height="130" loading="lazy" decoding="async">
            @if ($decoEmblem)
                <picture class="deco-divider__emblem">
                    <source type="image/webp" srcset="{{ asset($decoEmblem . '.webp') }}?v={{ @filemtime(public_path($decoEmblem . '.webp')) }}">
                    <img src="{{ asset($decoEmblem . '.png') }}?v={{ @filemtime(public_path($decoEmblem . '.png')) }}" alt="" width="760" height="477" loading="lazy" decoding="async">
                </picture>
            @endif
        </div>
    </div>
@endif
