@extends('layouts.app')

@section('title', 'Créer un QR code')
@section('page-title', 'Créer un QR code')

@section('content')
<form method="POST" action="{{ route('admin.qr-codes.store') }}" id="qr-form" data-search="{{ route('admin.qr-codes.search') }}"
      class="max-w-2xl space-y-5 bg-green-900 border border-slate-800 rounded-xl p-6">
    @csrf

    @if($errors->any())
        <div class="px-4 py-3 bg-red-900/30 border border-red-800 text-red-300 text-sm rounded-xl">
            @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
        </div>
    @endif

    <div>
        <label class="block text-sm font-semibold text-slate-200 mb-1" for="target_type">Le QR code mène à</label>
        <select id="target_type" name="target_type" class="w-full rounded-xl bg-slate-900 border border-slate-700 text-white px-3 py-2.5">
            @foreach($types as $key => $label)
                <option value="{{ $key }}" @selected(old('target_type', 'cultural_element') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div id="content-field">
        <label class="block text-sm font-semibold text-slate-200 mb-1" for="search">Contenu</label>
        <input id="search" type="search" placeholder="Tapez une partie du nom…" autocomplete="off"
               class="w-full rounded-xl bg-slate-900 border border-slate-700 text-white px-3 py-2.5">
        <input type="hidden" name="target_id" id="target_id" value="{{ old('target_id') }}">
        <input type="hidden" name="target_sector" id="target_sector" value="{{ old('target_sector') }}">
        <div id="results" class="mt-2 rounded-xl border border-slate-800 divide-y divide-slate-800 max-h-64 overflow-auto hidden"></div>
        <p id="picked" class="mt-2 text-sm text-emerald-300 hidden"></p>
        <p id="none" class="mt-2 text-xs text-slate-500 hidden">Aucun contenu publié ne correspond.</p>
    </div>

    <div id="page-field" class="hidden">
        <label class="block text-sm font-semibold text-slate-200 mb-1" for="target_path">Page du site</label>
        <input id="target_path" name="target_path" value="{{ old('target_path') }}" placeholder="/cultures ou https://tresorsivoire.ci/cultures"
               class="w-full rounded-xl bg-slate-900 border border-slate-700 text-white px-3 py-2.5">
    </div>

    <div>
        <label class="block text-sm font-semibold text-slate-200 mb-1" for="label">Nom imprimé sous le QR code</label>
        <input id="label" name="label" required maxlength="120" value="{{ old('label') }}" placeholder="Ex. Balafon sénoufo — écoutez son histoire"
               class="w-full rounded-xl bg-slate-900 border border-slate-700 text-white px-3 py-2.5">
    </div>

    <div class="flex items-center gap-3">
        <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 font-bold text-sm"><i class="fas fa-qrcode"></i> Créer le QR code</button>
        <a href="{{ route('admin.qr-codes.index') }}" class="text-sm text-slate-400 hover:text-white">Annuler</a>
    </div>
</form>

<script>
(() => {
    const form = document.getElementById('qr-form');
    const $ = (id) => document.getElementById(id);
    const type = $('target_type'), search = $('search'), results = $('results'), picked = $('picked'), none = $('none');
    let timer = null;

    const showFields = () => {
        const page = type.value === 'page';
        $('content-field').classList.toggle('hidden', page);
        $('page-field').classList.toggle('hidden', !page);
    };
    const clearPick = () => {
        $('target_id').value = ''; $('target_sector').value = '';
        picked.classList.add('hidden'); picked.textContent = '';
    };
    const pick = (r) => {
        $('target_id').value = r.id; $('target_sector').value = r.sector ?? '';
        picked.textContent = '✓ ' + r.name; picked.classList.remove('hidden');
        results.classList.add('hidden'); none.classList.add('hidden');
        if (!$('label').value) $('label').value = r.name.split(' — ')[0].replace(/ \(\d{2}\/\d{2}\/\d{4}\)$/, '');
    };
    const find = async () => {
        clearPick();
        const q = search.value.trim();
        if (q.length < 2) { results.classList.add('hidden'); none.classList.add('hidden'); return; }
        const r = await fetch(form.dataset.search + '?type=' + encodeURIComponent(type.value) + '&q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
        const items = r.ok ? (await r.json()).data : [];
        results.replaceChildren(...items.map((it) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'block w-full text-left px-3 py-2 text-sm text-slate-200 hover:bg-slate-800';
            b.textContent = it.name;
            b.addEventListener('click', () => pick(it));
            return b;
        }));
        results.classList.toggle('hidden', items.length === 0);
        none.classList.toggle('hidden', items.length > 0);
    };

    type.addEventListener('change', () => { search.value = ''; clearPick(); results.classList.add('hidden'); none.classList.add('hidden'); showFields(); });
    search.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(find, 300); });
    showFields();
})();
</script>
@endsection
