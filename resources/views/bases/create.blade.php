@extends('layouts.app')

@section('title', 'Creer un element')

@section('content')
    <div class="mb-4">
        <h1 class="h2 mb-1">Creer un element</h1>
        <p class="text-secondary mb-0">Les erreurs de validation et messages du controleur seront affiches automatiquement.</p>
    </div>

    <x-base-form action="{{ route('bases.store') }}" submit-label="Enregistrer">

            {{-- Champ : Nom --}}
            <div class="mb-3">
                <label for="name" class="form-label">Nom</label>
                <input
                    type="text"
                    class="form-control @error('name') is-invalid @enderror"
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
                    placeholder="Saisir le nom"
                >
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Champ : Description --}}
            <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea
                    class="form-control @error('description') is-invalid @enderror"
                    id="description"
                    name="description"
                    rows="6"
                    placeholder="Saisir une description detaillee"
                >{{ old('description') }}</textarea>
                @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Champ : Utilisateur associe --}}
            <div class="mb-0">
                <label for="user_id" class="form-label">Utilisateur associe</label>
                <select class="form-select @error('user_id') is-invalid @enderror" id="user_id" name="user_id">
                    <option value="">Selectionner un utilisateur</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(old('user_id', auth()->id()) == $user->id)>
                            {{ $user->name }} &mdash; {{ $user->email }}
                        </option>
                    @endforeach
                </select>
                @error('user_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

    </x-base-form>
@endsection