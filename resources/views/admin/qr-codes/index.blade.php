@extends('layouts.app')

@section('title', 'QR codes')
@section('page-title', 'QR codes')

@section('content')
@if(session('success'))
<div class="mb-5 px-4 py-3 bg-emerald-900/30 border border-emerald-800 text-emerald-300 text-sm rounded-xl flex items-center gap-2">
    <i class="fas fa-circle-check shrink-0"></i> {{ session('success') }}
</div>
@endif

<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <p class="text-sm text-slate-400 max-w-2xl">QR codes à imprimer sur les plaques des sites, près des éléments culturels, chez les établissements ou sur les affiches. Scanné avec l'appareil photo, il ouvre la page du site ; avec l'application Trésors d'Ivoire, il ouvre directement l'écran correspondant. L'adresse du QR est courte et stable : un contenu renommé garde son QR.</p>
    <a href="{{ route('admin.qr-codes.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 font-bold text-sm"><i class="fas fa-plus"></i> Créer un QR code</a>
</div>

<div class="bg-green-900 border border-slate-800 rounded-xl overflow-hidden">
    @forelse($links as $q)
        @php $t = $targets[$q->id] ?? null; @endphp
        <div class="flex flex-wrap items-center gap-4 p-4 border-b border-slate-800 last:border-0">
            <a href="{{ route('admin.qr-codes.show', $q) }}" class="w-16 h-16 rounded-lg bg-white p-1 shrink-0">
                <img src="{{ \App\Support\Qr::dataUri($q->shortUrl(), 120) }}" alt="QR code {{ $q->code }}" class="w-full h-full">
            </a>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.qr-codes.show', $q) }}" class="font-semibold text-white truncate hover:text-orange-300">{{ $q->label }}</a>
                    <span class="px-2 py-0.5 rounded-full text-xs border border-slate-600 text-slate-300 font-mono">{{ $q->code }}</span>
                    @if(! $q->is_active)
                        <span class="px-2 py-0.5 rounded-full text-xs border bg-slate-500/20 text-slate-300 border-slate-500/30">Désactivé</span>
                    @elseif(! $t)
                        <span class="px-2 py-0.5 rounded-full text-xs border bg-red-500/20 text-red-300 border-red-500/30">Contenu retiré</span>
                    @endif
                </div>
                <p class="text-xs text-slate-400 mt-1">
                    {{ \App\Support\QrTargets::TYPES[$q->target_type] ?? $q->target_type }}
                    @if($t) · <a href="{{ $t['web_url'] }}" target="_blank" rel="noopener" class="hover:text-orange-300">{{ \Illuminate\Support\Str::limit($t['title'], 50) }}</a>@endif
                    · {{ $q->scans() }} lecture(s) <span class="text-slate-500">(site {{ $q->scans_web }}, application {{ $q->scans_app }})</span>
                    @if($q->last_scanned_at) · dernière {{ $q->last_scanned_at->diffForHumans() }}@endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.qr-codes.png', $q) }}" class="px-3 py-2 rounded-lg border border-slate-700 text-xs font-semibold text-slate-300 hover:border-orange-500/60"><i class="fas fa-download"></i> PNG</a>
                <form method="POST" action="{{ route('admin.qr-codes.toggle', $q) }}">@csrf @method('PATCH')
                    <button type="submit" class="px-3 py-2 rounded-lg border border-slate-700 text-xs font-semibold text-slate-300 hover:border-orange-500/60"><i class="fas {{ $q->is_active ? 'fa-ban' : 'fa-rotate-left' }}"></i> {{ $q->is_active ? 'Désactiver' : 'Réactiver' }}</button>
                </form>
            </div>
        </div>
    @empty
        <div class="p-10 text-center text-slate-400">
            <i class="fas fa-qrcode text-3xl mb-3"></i>
            <p>Aucun QR code pour l'instant.</p>
        </div>
    @endforelse
</div>

<div class="mt-5">{{ $links->links() }}</div>
@endsection
