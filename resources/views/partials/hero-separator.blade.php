{{--
    Séparateur sous le bandeau de titre (carte .ti-hero-card).
    Paramètres optionnels :
      $class : marges, empilement ;
      $motif : nom d'un dessin de public/images/deco (ivoire, kente, ville, artisanat,
               savane, lagune, saveurs, monuments). Sans motif, trait invisible comme avant.
--}}
@if (! empty($motif))
    @include('partials.deco-divider', ['motif' => $motif, 'class' => $class ?? ''])
@else
<div class="max-w-6xl mx-auto px-6 {{ $class ?? '' }}" aria-hidden="true">
    <hr class="border-0 h-0.5 bg-transparent">
</div>
@endif
