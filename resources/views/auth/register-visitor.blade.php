{{-- Inscription client : deux présentations à comparer, mêmes champs et même traitement.
     Version actuelle par défaut ; ?design=b affiche la proposition « formulaire guidé ». --}}
@include(request()->query('design') === 'b' ? 'auth.register-visitor-b' : 'auth.register-visitor-a')
