{{--
    Bandeau de section de l'accueil (maquette « Cultures ivoiriennes ») : photo pleine, bas crème ondulé,
    vague kente à droite, pagne à gauche, carte centrale (badge, titre bicolore, trait de pinceau, texte,
    filigrane Côte d'Ivoire) et rangée de repères terminée par un bouton.

    Paramètres :
      $uid        identifiant court, unique sur la page (ids des motifs SVG)
      $photo      URL de la photo
      $photoPos   cadrage CSS de la photo (défaut « 15% 0 »)
      $badgeIcon  SVG du badge (HTML)          $badge   texte du badge
      $titleA     début du titre (vert)        $titleB  fin du titre (orange)
      $titleSize  taille du titre en cqw, pour les titres longs (défaut 4.2)
      $lead1, $lead2  les deux lignes du texte
      $stats      liste de ['icon' => SVG, 'value' => nombre|null, 'label' => texte, 'url' => lien]
      $btnLabel, $btnUrl, $arrow   bouton final (flèche en SVG)
      $bannerKey  clé de la section (HomeSectionBanner) : textes et filigrane modifiables dans l'administration
--}}
@php
    // $bannerKey (facultatif) : clé de HomeSectionBanner. Les textes et le filigrane saisis dans
    // l'administration (Bannières des sections) remplacent alors ceux passés en paramètre.
    $bannerKey = $bannerKey ?? null;
    if ($bannerKey) {
        $hsbT = fn (string $field, ?string $default) => \App\Models\HomeSectionBanner::text($bannerKey, $field, $default);
        $badge = $hsbT('badge', $badge);
        $titleA = $hsbT('title_a', $titleA);
        $titleB = $hsbT('title_b', $titleB);
        $lead1 = $hsbT('lead_1', $lead1);
        $lead2 = $hsbT('lead_2', $lead2);
        $btnLabel = $hsbT('button', $btnLabel);
    }
    $hsbMark = \App\Models\HomeSectionBanner::watermarkFor($bannerKey);
    $hsbPattern = 'hsbKente-'.$uid;
    $hsbPagne = 'hsbPagne-'.$uid;
@endphp
<div class="hsb">
    <div class="hsb-photo" aria-hidden="true" style="background-image:url('{{ $photo }}'); background-position: {{ $photoPos ?? '15% 0' }}"></div>
    <svg class="hsb-deco" viewBox="0 0 1774 887" preserveAspectRatio="none" aria-hidden="true" focusable="false">
        <defs>
            <pattern id="{{ $hsbPattern }}" width="64" height="40" patternUnits="userSpaceOnUse">
                <rect width="64" height="40" fill="#0E7A40"/>
                <path d="M0 20 16 4l16 16 16-16 16 16M0 20l16 16 16-16 16 16 16-16" fill="none" stroke="#F08A1C" stroke-width="4.5"/>
                <path d="M32 12l8 8-8 8-8-8z" fill="#F6B23A"/><path d="M32 16l4 4-4 4-4-4z" fill="#0E7A40"/>
            </pattern>
            <pattern id="{{ $hsbPagne }}" width="22" height="22" patternUnits="userSpaceOnUse" patternTransform="rotate(-28)">
                <rect width="22" height="22" fill="#EE7418"/>
                <path d="M0 6h9V0M13 22v-6h9M4 15h6v-5M12 6h6v6" fill="none" stroke="#FFB774" stroke-width="2"/>
            </pattern>
        </defs>
        <path d="M0 735 C 420 712 880 700 1235 668 C 1460 646 1610 598 1774 566 L1774 887 L0 887 Z" fill="#FFFFFF"/>
        <path d="M1200 664 C 1430 650 1600 590 1774 536 L1774 548 C 1600 600 1430 660 1206 672 Z" fill="#F6B23A"/>
        <path d="M1206 672 C 1430 660 1600 600 1774 548 L1774 618 C 1610 640 1460 670 1236 680 Z" fill="url(#{{ $hsbPattern }})"/>
        <path d="M1236 680 C 1460 670 1610 640 1774 618 L1774 640 C 1610 662 1460 686 1270 690 Z" fill="#006B3F"/>
    </svg>

    <div class="hsb-card reveal">
        <p class="hsb-badge">{!! $badgeIcon !!}{{ $badge }}</p>
        <h2 class="hsb-h" @isset($titleSize) style="--hsb-title: {{ $titleSize }}cqw" @endisset><span>{{ $titleA }}</span> <em>{{ $titleB }}</em></h2>
        <p class="hsb-lead">{{ $lead1 }}@if($lead1 && $lead2)<br>@endif{{ $lead2 }}</p>
        {{-- Filigrane : par défaut, carte de la Côte d'Ivoire avec éléphant, baobab et case (images/brand/filigrane-ci.webp). --}}
        <img class="hsb-map" src="{{ $hsbMark }}" alt="" width="640" height="614" loading="lazy" decoding="async">
    </div>

    {{-- Pagne orange et coin vert : devant le bord gauche de la carte. --}}
    <svg class="hsb-deco hsb-deco--front" viewBox="0 0 1774 887" preserveAspectRatio="none" aria-hidden="true" focusable="false">
        <path d="M300 405 C 175 455 100 560 92 700 L 175 700 C 170 585 215 480 330 412 Z" fill="url(#{{ $hsbPagne }})"/>
        <path d="M0 514 C 48 516 90 528 118 548 L 112 588 C 82 574 44 566 0 562 Z" fill="#F2B21B"/>
        <path d="M0 560 C 70 585 110 640 128 736 L0 744 Z" fill="#006B3F"/>
    </svg>

    <div class="hsb-stats">
        @foreach($stats as $st)
            <a href="{{ $st['url'] }}" class="hsb-stat">{!! $st['icon'] !!}<span>@if(isset($st['value']))<b>{{ $st['value'] }}</b>@endif{{ $st['label'] }}</span></a>
        @endforeach
        <a href="{{ $btnUrl }}" class="hsb-btn">{{ $btnLabel }}{!! $arrow !!}</a>
    </div>
</div>
