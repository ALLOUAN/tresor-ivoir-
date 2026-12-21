{{-- Font Awesome reste chargé pour les logos de marques (fab) ; solar-icons.css redessine les autres fa-… avec les icônes Solar de <x-icon>. --}}
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="{{ asset('css/solar-icons.css') }}?v={{ @filemtime(public_path('css/solar-icons.css')) }}">
