@props([
    'action',
    'method' => 'POST',
    'submitLabel' => 'Enregistrer',
])

@php $httpMethod = strtoupper($method); @endphp

<form method="POST" action="{{ $action }}" novalidate>
    @csrf
    @if (! in_array($httpMethod, ['GET', 'POST']))
        @method($httpMethod)
    @endif

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                {{ $slot }}
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body p-4">
                <h2 class="h5">Conseils</h2>
                <p class="text-secondary mb-3">Ce formulaire utilise une validation serveur. Les erreurs et messages de succes sont affiches automatiquement.</p>
                <ul class="small text-secondary ps-3 mb-0">
                    <li>Le nom doit contenir au moins 3 caracteres.</li>
                    <li>La description doit contenir au moins 10 caracteres.</li>
                    <li>L'utilisateur associe doit exister dans la base.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="d-flex gap-2 mt-4 flex-wrap">
    <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
    <a href="{{ route('bases.index') }}" class="btn btn-outline-secondary">Retour a la liste</a>
</div>

</form>