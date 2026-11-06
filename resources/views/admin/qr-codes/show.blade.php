@extends('layouts.app')

@section('title', 'QR code — '.$qr->label)
@section('page-title', 'QR code')

@section('content')
@if(session('success'))
<div class="mb-5 px-4 py-3 bg-emerald-900/30 border border-emerald-800 text-emerald-300 text-sm rounded-xl flex items-center gap-2 print:hidden">
    <i class="fas fa-circle-check shrink-0"></i> {{ session('success') }}
</div>
@endif

<div class="flex flex-wrap gap-6 items-start">
    {{-- Fiche à imprimer : QR, nom, invitation à scanner. --}}
    <div class="bg-white text-slate-900 rounded-2xl p-8 w-full max-w-sm text-center shadow-xl" id="qr-print">
        <p class="text-xs font-bold tracking-widest text-orange-600 uppercase">Trésors d'Ivoire</p>
        <img src="{{ $image }}" alt="QR code {{ $qr->code }}" class="w-64 h-64 mx-auto my-4">
        <p class="text-lg font-extrabold leading-snug">{{ $qr->label }}</p>
        <p class="text-sm text-slate-600 mt-2">Scannez avec l'appareil photo ou l'application Trésors d'Ivoire</p>
        <p class="text-xs text-slate-400 mt-3 font-mono">{{ $qr->shortUrl() }}</p>
    </div>

    <div class="flex-1 min-w-64 space-y-4 print:hidden">
        <div class="bg-green-900 border border-slate-800 rounded-xl p-5 space-y-2 text-sm text-slate-300">
            <p><span class="text-slate-500">Mène à :</span> {{ \App\Support\QrTargets::TYPES[$qr->target_type] ?? $qr->target_type }}
                @if($target) — <a href="{{ $target['web_url'] }}" target="_blank" rel="noopener" class="text-orange-300 hover:underline">{{ $target['title'] }}</a>
                @else — <span class="text-red-300">contenu retiré du site : le QR code ne mène plus nulle part</span>@endif</p>
            <p><span class="text-slate-500">Lectures :</span> {{ $qr->scans() }} (site {{ $qr->scans_web }}, application {{ $qr->scans_app }})@if($qr->last_scanned_at), dernière {{ $qr->last_scanned_at->diffForHumans() }}@endif</p>
            <p><span class="text-slate-500">État :</span> {{ $qr->is_active ? 'actif' : 'désactivé' }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 font-bold text-sm"><i class="fas fa-print"></i> Imprimer</button>
            <a href="{{ route('admin.qr-codes.png', $qr) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-700 text-sm font-semibold text-slate-200 hover:border-orange-500/60"><i class="fas fa-download"></i> Image PNG (1200 px)</a>
            <form method="POST" action="{{ route('admin.qr-codes.toggle', $qr) }}">@csrf @method('PATCH')
                <button type="submit" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-700 text-sm font-semibold text-slate-200 hover:border-orange-500/60"><i class="fas {{ $qr->is_active ? 'fa-ban' : 'fa-rotate-left' }}"></i> {{ $qr->is_active ? 'Désactiver' : 'Réactiver' }}</button>
            </form>
            <form method="POST" action="{{ route('admin.qr-codes.destroy', $qr) }}" onsubmit="return confirm('Supprimer ce QR code ? Les QR déjà imprimés ne mèneront plus nulle part.')">@csrf @method('DELETE')
                <button type="submit" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-red-800 text-sm font-semibold text-red-300 hover:bg-red-900/30"><i class="fas fa-trash"></i> Supprimer</button>
            </form>
        </div>
        <a href="{{ route('admin.qr-codes.index') }}" class="inline-block text-sm text-slate-400 hover:text-white"><i class="fas fa-arrow-left"></i> Tous les QR codes</a>
    </div>
</div>
@endsection
