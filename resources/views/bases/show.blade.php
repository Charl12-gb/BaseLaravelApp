@extends('layouts.app')

@section('title', 'Detail de l\'element')

@section('content')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h2 mb-1">Detail de l'element</h1>
            <p class="text-secondary mb-0">Vue detaillee avec les informations principales et les actions rapides.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('bases.edit', $base) }}" class="btn btn-outline-secondary">Modifier</a>
            <a href="{{ route('bases.index') }}" class="btn btn-primary">Retour a la liste</a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4">
                    <h2 class="h4 mb-4">{{ $base->name }}</h2>

                    <div class="mb-3">
                        <div class="text-secondary small text-uppercase fw-semibold mb-1">Description</div>
                        <p class="mb-0">{{ $base->description }}</p>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="detail-box">
                                <div class="small text-uppercase fw-semibold text-secondary mb-1">Utilisateur</div>
                                <div>{{ $base->user?->name ?? 'Non defini' }}</div>
                                <div class="text-secondary small">{{ $base->user?->email ?? 'Aucun e-mail' }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="detail-box">
                                <div class="small text-uppercase fw-semibold text-secondary mb-1">Dates</div>
                                <div>Creation: {{ $base->created_at->format('d/m/Y H:i') }}</div>
                                <div class="text-secondary small">Mise a jour: {{ $base->updated_at->format('d/m/Y H:i') }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <h2 class="h5">Actions rapides</h2>
                    <p class="text-secondary">Cette carte illustre un second cadre reutilisable dans le template.</p>
                    <div class="d-grid gap-2 mt-auto">
                        <a href="{{ route('bases.edit', $base) }}" class="btn btn-outline-secondary">Modifier</a>
                        <form method="POST" action="{{ route('bases.destroy', $base) }}" onsubmit="return confirm('Supprimer cet element ?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger w-100">Supprimer</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection