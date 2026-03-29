# Guide d'utilisation du template baseApp

Ce guide explique étape par étape comment ajouter un nouveau module CRUD à ce projet,
activer la protection par connexion et gérer l'upload de fichiers.
Il est pensé pour être suivi par un débutant, de zéro.

---

## Sommaire

1. [Installation initiale](#1-installation-initiale)
2. [Ajouter un nouveau module CRUD](#2-ajouter-un-nouveau-module-crud)
3. [Adapter la migration](#3-adapter-la-migration)
4. [Adapter le modèle](#4-adapter-le-modèle)
5. [Adapter le contrôleur](#5-adapter-le-contrôleur)
6. [Définir les routes](#6-définir-les-routes)
7. [Créer les vues](#7-créer-les-vues)
8. [Activer la protection par connexion](#8-activer-la-protection-par-connexion)
9. [Gérer l'upload d'un fichier](#9-gérer-lupload-dun-fichier)

---

## 1. Installation initiale

Avant tout, ces commandes doivent être exécutées une seule fois sur un nouveau projet.

```bash
# Installer les dépendances PHP
composer install

# Installer les dépendances JavaScript (Bootstrap inclus)
npm install

# Copier le fichier d'environnement et générer la clé de l'application
cp .env.example .env
php artisan key:generate

# Compiler les assets CSS et JS (Bootstrap, etc.)
npm run build

# Créer les tables en base de données
php artisan migrate

# Démarrer le serveur local
php artisan serve
```

Ouvre ensuite `http://127.0.0.1:8000` dans le navigateur.

---

## 2. Ajouter un nouveau module CRUD

La commande suivante génère en une seule fois le **modèle**, le **contrôleur CRUD**
et la **migration** de la table.

```bash
php artisan make:model NomModel -crm
```

> Remplace `NomModel` par le nom de ton entité, au singulier avec une majuscule.
> Exemples : `Produit`, `Article`, `Commande`, `Client`.

Cette commande crée trois fichiers :

| Fichier généré | Rôle |
|---|---|
| `app/Models/NomModel.php` | Le modèle Eloquent |
| `app/Http/Controllers/NomModelController.php` | Le contrôleur avec 7 méthodes vides |
| `database/migrations/xxxx_create_nom_models_table.php` | La migration de la table |

---

## 3. Adapter la migration

Ouvre le fichier dans `database/migrations/` dont le nom contient `create_nom_models_table`.

**Modèle de départ (généré automatiquement) :**

```php
public function up(): void
{
    Schema::create('nom_models', function (Blueprint $table) {
        $table->id();
        $table->timestamps();
    });
}
```

**À adapter — copie le bloc de `bases` et renomme les champs :**

```php
public function up(): void
{
    Schema::create('nom_models', function (Blueprint $table) {
        $table->id();

        // Champs de ton entité
        $table->string('name');           // texte court (255 caractères max)
        $table->text('description');      // texte long
        // $table->string('statut')->default('actif');   // champ optionnel avec valeur par défaut
        // $table->decimal('prix', 10, 2)->nullable();   // nombre décimal, peut être null
        // $table->date('date_debut')->nullable();        // date

        // Relation vers un utilisateur (clé étrangère)
        $table->foreignId('user_id')->constrained()->cascadeOnDelete();

        $table->timestamps();  // created_at et updated_at
    });
}
```

**Appliquer la migration :**

```bash
php artisan migrate
```

> Si tu as fait une erreur et que la migration n'est pas encore en production :
> ```bash
> php artisan migrate:rollback   # annule la dernière migration
> php artisan migrate            # relance
> ```

---

## 4. Adapter le modèle

Ouvre `app/Models/NomModel.php`.

**Copie exactement le modèle `Base` et remplace les noms :**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class NomModel extends Model
{
    use HasFactory;

    // Liste des champs que l'on autorise à remplir en masse.
    // Ajoute ici tous les champs définis dans la migration.
    protected $fillable = [
        'name',
        'description',
        // 'statut',
        // 'prix',
        'user_id',
    ];

    // Relation : ce NomModel appartient à un utilisateur
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```

**Ajouter la relation inverse dans `app/Models/User.php` :**

```php
use Illuminate\Database\Eloquent\Relations\HasMany;

// Dans la classe User, après la méthode bases() existante :
public function nomModels(): HasMany
{
    return $this->hasMany(NomModel::class);
}
```

---

## 5. Adapter le contrôleur

Ouvre `app/Http/Controllers/NomModelController.php`.

**Copie l'intégralité de `BaseController.php` et fais ces remplacements :**

| À remplacer | Par |
|---|---|
| `BaseController` | `NomModelController` |
| `use App\Models\Base;` | `use App\Models\NomModel;` |
| `Base $base` (paramètres) | `NomModel $nomModel` |
| `$base` (variable) | `$nomModel` |
| `'bases.index'` | `'nom-models.index'` |
| `'bases.show'` | `'nom-models.show'` |
| `view('bases.index', ...)` | `view('nom-models.index', ...)` |
| *(toutes les routes `bases.*`)* | *(toutes les routes `nom-models.*`)* |

**Exemple du résultat pour `index` et `store` :**

```php
<?php

namespace App\Http\Controllers;

use App\Models\NomModel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class NomModelController extends Controller
{
    public function index(): View
    {
        $items = NomModel::with('user')->latest()->get();

        $stats = [
            'total'     => $items->count(),
            'with_user' => $items->whereNotNull('user_id')->count(),
            'latest'    => $items->first(),
        ];

        return view('nom-models.index', compact('items', 'stats'));
    }

    public function create(): View
    {
        $users = User::orderBy('name')->get();

        return view('nom-models.create', compact('users'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'        => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['required', 'string', 'min:10'],
            'user_id'     => ['required', 'exists:users,id'],
            // Autres règles possibles (laisser en commentaire pour référence) :
            // 'name'        => ['required', 'string', 'unique:nom_models,name'],
            // 'description' => ['nullable', 'string', 'max:1000'],
            // 'statut'      => ['required', 'in:actif,inactif'],
            // 'prix'        => ['required', 'numeric', 'min:0'],
        ], [
            'name.required'        => 'Le nom est obligatoire.',
            'description.required' => 'La description est obligatoire.',
            'user_id.required'     => 'L\'utilisateur associé est obligatoire.',
            'user_id.exists'       => 'L\'utilisateur sélectionné est introuvable.',
        ]);

        $item = NomModel::create($validated);

        return redirect()
            ->route('nom-models.show', $item)
            ->with('success', 'L\'élément a été créé avec succès.');
    }

    // show / edit / update / destroy : même logique, remplace $base par $nomModel
}
```

---

## 6. Définir les routes

Ouvre `routes/web.php`.

**Copie le bloc des routes `bases` et adapte-le :**

```php
use App\Http\Controllers\NomModelController;

// Decommente le middleware si tu veux exiger la connexion (voir section 8)
// Route::middleware('auth')->group(function () {
Route::get('/nom-models',                [NomModelController::class, 'index'])->name('nom-models.index');
Route::get('/nom-models/creer',          [NomModelController::class, 'create'])->name('nom-models.create');
Route::post('/nom-models',               [NomModelController::class, 'store'])->name('nom-models.store');
Route::get('/nom-models/{nomModel}',     [NomModelController::class, 'show'])->name('nom-models.show');
Route::get('/nom-models/{nomModel}/modifier', [NomModelController::class, 'edit'])->name('nom-models.edit');
Route::put('/nom-models/{nomModel}',     [NomModelController::class, 'update'])->name('nom-models.update');
Route::delete('/nom-models/{nomModel}',  [NomModelController::class, 'destroy'])->name('nom-models.destroy');
// });
```

> **Pourquoi des routes distinctes plutôt que `Route::resource` ?**
> Les routes distinctes permettent de voir exactement quelle URL appelle quelle méthode,
> ce qui est plus clair pour apprendre et déboguer.

**Vérifier que toutes les routes sont bien enregistrées :**

```bash
php artisan route:list
```

---

## 7. Créer les vues

Crée le dossier `resources/views/nom-models/` puis copie les quatre vues de `bases/` :

```
resources/views/bases/index.blade.php   →   resources/views/nom-models/index.blade.php
resources/views/bases/create.blade.php  →   resources/views/nom-models/create.blade.php
resources/views/bases/edit.blade.php    →   resources/views/nom-models/edit.blade.php
resources/views/bases/show.blade.php    →   resources/views/nom-models/show.blade.php
```

Dans chaque fichier copié, remplace :
- `bases.index` → `nom-models.index`
- `bases.create` → `nom-models.create`
- `bases.store` → `nom-models.store`
- `bases.show` → `nom-models.show`
- `bases.edit` → `nom-models.edit`
- `bases.update` → `nom-models.update`
- `bases.destroy` → `nom-models.destroy`
- La variable `$base` → `$nomModel`
- La variable `$bases` (liste) → `$items`
- Les libellés de titre et de colonne selon ton entité

**Le composant `<x-base-form>` est réutilisable tel quel.** Passe simplement la bonne
action et méthode :

```blade
{{-- create --}}
<x-base-form action="{{ route('nom-models.store') }}" submit-label="Enregistrer">
    {{-- Ajoute ici tes champs --}}
</x-base-form>

{{-- edit --}}
<x-base-form action="{{ route('nom-models.update', $nomModel) }}" method="PUT" submit-label="Mettre à jour">
    {{-- Ajoute ici tes champs --}}
</x-base-form>
```

---

## 8. Activer la protection par connexion

Par défaut, les routes CRUD sont accessibles sans être connecté.
Pour exiger la connexion, il suffit de **décommenter** deux lignes dans `routes/web.php`.

**Avant (routes libres) :**

```php
// Route::middleware('auth')->group(function () {
Route::get('/bases', [BaseController::class, 'index'])->name('bases.index');
// ...
// });
```

**Après (routes protégées) :**

```php
Route::middleware('auth')->group(function () {
    Route::get('/bases', [BaseController::class, 'index'])->name('bases.index');
    Route::get('/bases/creer', [BaseController::class, 'create'])->name('bases.create');
    Route::post('/bases', [BaseController::class, 'store'])->name('bases.store');
    Route::get('/bases/{base}', [BaseController::class, 'show'])->name('bases.show');
    Route::get('/bases/{base}/modifier', [BaseController::class, 'edit'])->name('bases.edit');
    Route::put('/bases/{base}', [BaseController::class, 'update'])->name('bases.update');
    Route::delete('/bases/{base}', [BaseController::class, 'destroy'])->name('bases.destroy');
});
```

Laravel redirige automatiquement vers `/connexion` si l'utilisateur n'est pas connecté.
Les pages `/connexion` et `/inscription` restent toujours accessibles, elles n'ont pas
besoin d'être dans le groupe.

---

## 9. Gérer l'upload d'un fichier

### Étape 1 — Ajouter la colonne en base de données

Dans la migration, ajoute un champ pour stocker le chemin du fichier :

```php
$table->string('fichier')->nullable(); // null si aucun fichier n'est envoyé
```

Puis relance la migration :

```bash
php artisan migrate
```

### Étape 2 — Créer le lien symbolique

Laravel stocke les fichiers dans `storage/app/public/`. Pour qu'ils soient accessibles
depuis le navigateur, crée ce lien une seule fois :

```bash
php artisan storage:link
```

### Étape 3 — Adapter le formulaire

Dans ta vue `create` (ou `edit`), ajoute `enctype="multipart/form-data"` sur la balise
`<form>` **ou** sur le composant, puis ajoute le champ fichier :

```blade
{{-- Sur le composant --}}
<x-base-form action="{{ route('nom-models.store') }}" enctype="multipart/form-data">

    {{-- ... autres champs ... --}}

    <div class="mb-3">
        <label for="fichier" class="form-label">Fichier (optionnel)</label>
        <input
            type="file"
            class="form-control @error('fichier') is-invalid @enderror"
            id="fichier"
            name="fichier"
            accept=".pdf,.jpg,.png"
        >
        @error('fichier')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

</x-base-form>
```

Pour que le composant transmette `enctype`, ajoute `$attributes` dans
`resources/views/components/base-form.blade.php` :

```blade
<form method="POST" action="{{ $action }}" {{ $attributes->only('enctype') }} novalidate>
```

### Étape 4 — Traiter le fichier dans le contrôleur

Dans la méthode `store` du contrôleur :

```php
public function store(Request $request): RedirectResponse
{
    $validated = $request->validate([
        'name'        => ['required', 'string', 'min:3', 'max:255'],
        'description' => ['required', 'string', 'min:10'],
        'user_id'     => ['required', 'exists:users,id'],

        // Validation du fichier
        'fichier' => ['nullable', 'file', 'max:2048'],           // max 2 Mo
        // 'fichier' => ['nullable', 'image', 'max:1024'],        // images uniquement
        // 'fichier' => ['nullable', 'mimes:pdf,docx', 'max:4096'], // PDF ou Word
    ]);

    // Traitement du fichier si présent
    if ($request->hasFile('fichier')) {
        // Stocke dans storage/app/public/uploads/
        // Retourne le chemin relatif : "uploads/abc123.pdf"
        $validated['fichier'] = $request->file('fichier')->store('uploads', 'public');
    }

    $item = NomModel::create($validated);

    return redirect()
        ->route('nom-models.show', $item)
        ->with('success', 'Élément créé avec succès.');
}
```

Dans la méthode `update`, gère aussi la suppression de l'ancien fichier :

```php
public function update(Request $request, NomModel $nomModel): RedirectResponse
{
    $validated = $request->validate([
        'name'        => ['required', 'string', 'min:3', 'max:255'],
        'description' => ['required', 'string', 'min:10'],
        'user_id'     => ['required', 'exists:users,id'],
        'fichier'     => ['nullable', 'file', 'max:2048'],
    ]);

    if ($request->hasFile('fichier')) {
        // Supprime l'ancien fichier s'il existe
        if ($nomModel->fichier) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($nomModel->fichier);
        }

        $validated['fichier'] = $request->file('fichier')->store('uploads', 'public');
    }

    $nomModel->update($validated);

    return redirect()
        ->route('nom-models.show', $nomModel)
        ->with('success', 'Élément modifié avec succès.');
}
```

### Étape 5 — Afficher le fichier dans la vue show

```blade
@if ($nomModel->fichier)
    <div class="mt-3">
        <a href="{{ Storage::url($nomModel->fichier) }}" target="_blank" class="btn btn-outline-primary btn-sm">
            Télécharger le fichier
        </a>
    </div>
@endif
```

---

## Récapitulatif des commandes utiles

```bash
# Créer un module (modèle + contrôleur + migration)
php artisan make:model NomModel -crm

# Appliquer les migrations
php artisan migrate

# Annuler la dernière migration
php artisan migrate:rollback

# Voir toutes les routes
php artisan route:list

# Vider le cache des vues Blade
php artisan view:clear

# Vider tous les caches Laravel
php artisan optimize:clear

# Créer le lien symbolique pour les fichiers uploadés
php artisan storage:link

# Compiler les assets CSS/JS (Bootstrap)
npm run build

# Démarrer le serveur local
php artisan serve
```

---

> **En résumé, pour chaque nouveau module :**
> 1. `php artisan make:model NomModel -crm`
> 2. Modifier la migration → `php artisan migrate`
> 3. Copier et adapter le modèle `Base`
> 4. Copier et adapter `BaseController`
> 5. Copier et adapter les routes dans `web.php`
> 6. Copier et adapter les vues du dossier `bases/`
