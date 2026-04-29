<?php

namespace App\Http\Controllers;

use App\Models\Base;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BaseController extends Controller
{
    public function index(): View
    {
        $bases = Base::with('user')->latest()->get();

        $stats = [
            'total' => $bases->count(),
            'with_user' => $bases->whereNotNull('user_id')->count(),
            'latest' => $bases->first(),
        ];

        return view('bases.index', compact('bases', 'stats'));
    }

    public function create(): View
    {
        $users = User::orderBy('name')->get();

        return view('bases.create', compact('users'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['required', 'string', 'min:10'],
            'user_id' => ['required', 'exists:users,id'],
            // 'name' => ['required', 'alpha_dash', 'unique:bases,name'],
            // 'description' => ['nullable', 'string', 'max:1000'],
            // 'user_id' => ['nullable', 'exists:users,id'],
        ], [
            'name.required' => 'Le nom est obligatoire.',
            'description.required' => 'La description est obligatoire.',
            'user_id.required' => 'L\'utilisateur associe est obligatoire.',
            'user_id.exists' => 'L\'utilisateur selectionne est introuvable.',
        ]);

        $base = Base::create($validated);

        return redirect()
            ->route('bases.show', $base)
            ->with('success', 'L\'element a ete cree avec succes.');
    }

    public function show(Base $base): View
    {
        $base->load('user');

        return view('bases.show', compact('base'));
    }

    public function edit(Base $base): View
    {
        $users = User::orderBy('name')->get();

        return view('bases.edit', compact('base', 'users'));
    }

    public function update(Request $request, Base $base): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['required', 'string', 'min:10'],
            'user_id' => ['required', 'exists:users,id'],
            // 'name' => ['required', 'string', 'regex:/^[A-Za-z0-9\s-]+$/'],
            // 'description' => ['required', 'string', 'between:10,1000'],
        ], [
            'name.required' => 'Le nom est obligatoire.',
            'description.required' => 'La description est obligatoire.',
            'user_id.required' => 'L\'utilisateur associe est obligatoire.',
            'user_id.exists' => 'L\'utilisateur selectionne est introuvable.',
        ]);

        $base->update($validated);

        return redirect()
            ->route('bases.show', $base)
            ->with('success', 'L\'element a ete modifie avec succes.');
    }

    public function destroy(Base $base): RedirectResponse
    {
        $base->delete();

        return redirect()
            ->route('bases.index')
            ->with('success', 'L\'element a ete supprime avec succes.');
    }

    /**
     * Page unique permettant de gerer les Base via AJAX.
     * Le controleur ne fait que charger la liste des utilisateurs ;
     * tout le reste (liste, creation, edition, suppression) est gere
     * cote client via le module resources/js/ajax.js.
     */
    public function ajaxPage(): View
    {
        $users = User::orderBy('name')->get(['id', 'name']);

        return view('bases.ajax', compact('users'));
    }
}
