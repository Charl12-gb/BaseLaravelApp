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
10. [Système AJAX (DB + sessions sans rechargement)](#10-système-ajax-db--sessions-sans-rechargement)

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

# Peupler la table users (admin + utilisateurs de test)
php artisan db:seed --class=UserSeeder
# ou tous les seeders d'un coup :
php artisan db:seed

# Démarrer le serveur local
php artisan serve
```

Ouvre ensuite `http://127.0.0.1:8000` dans le navigateur.

> **Compte de test créé par le seeder :**
> - Email : `admin@example.com`
> - Mot de passe : `password`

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

# Peupler la base (utilisateurs de test, admin@example.com / password)
php artisan db:seed
php artisan db:seed --class=UserSeeder    # un seul seeder
php artisan migrate:fresh --seed          # vide tout puis re-seed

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

---

## 10. Système AJAX (DB + sessions sans rechargement)

Ce template embarque un **système AJAX clé en main** qui permet de communiquer avec la
base de données et la session **sans recharger la page**.

### 10.1 Composants

| Couche | Fichier | Rôle |
|---|---|---|
| Backend | `app/Http/Controllers/AjaxController.php` | Endpoints JSON (recherche, select dépendant, session, CRUD `Base`) |
| Routes  | `routes/web.php` (groupe `prefix('ajax')`) | URLs `/ajax/...` |
| Frontend | `resources/js/ajax.js` | Helpers `Ajax.get/post/put/delete`, `Session.get/set/forget`, select dépendant |
| Layout | `resources/views/layouts/app.blade.php` | Balise `<meta name="csrf-token">` (obligatoire) |
| Démo | `resources/views/bases/ajax.blade.php` (route `/bases-ajax`) | Page unique CRUD AJAX complète |

Toutes les réponses du backend suivent **la même structure** :

```json
{ "ok": true, "message": "...", "data": ..., "errors": null }
```

Le helper renvoie cet objet tel quel (y compris en cas d'erreur 422 de validation),
ce qui simplifie énormément la gestion côté JS.

### 10.2 Exemple A — Envoyer des données vers la DB

```html
<form id="my-form">
    <input name="name" required>
    <textarea name="description" required></textarea>
    <select name="user_id" required>...</select>
    <button>Enregistrer</button>
</form>

<script>
document.querySelector('#my-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const form = e.target;

    const res = await Ajax.post('/ajax/bases', {
        name:        form.name.value,
        description: form.description.value,
        user_id:     form.user_id.value,
    });

    if (res.ok) {
        alert('Créé : id ' + res.data.id);
        form.reset();
    } else {
        // res.errors contient { name: ['...'], description: ['...'], ... }
        console.warn(res.errors);
    }
});
</script>
```

> Le token CSRF est ajouté automatiquement par `ajax.js` (lit la balise
> `<meta name="csrf-token">` du layout).

### 10.3 Exemple B — Recherche dynamique (debounce)

```html
<input type="search" id="q" placeholder="Rechercher...">
<ul id="results"></ul>

<script>
let timer;
document.querySelector('#q').addEventListener('input', (e) => {
    clearTimeout(timer);
    timer = setTimeout(async () => {
        const res = await Ajax.get('/ajax/users/search', { q: e.target.value });
        document.querySelector('#results').innerHTML = res.data
            .map(u => `<li>${u.name} — ${u.email}</li>`)
            .join('');
    }, 250); // attend 250ms après la dernière frappe
});
</script>
```

### 10.4 Exemple C — Select dépendant d'un autre select

**Méthode déclarative (recommandée)** — aucun JS à écrire, juste des attributs `data-*` :

```html
{{-- Parent : la liste des utilisateurs --}}
<select id="user_id">
    <option value="">-- choisir un utilisateur --</option>
    @foreach ($users as $u)
        <option value="{{ $u->id }}">{{ $u->name }}</option>
    @endforeach
</select>

{{-- Enfant : se recharge automatiquement quand le parent change --}}
<select id="base_id"
        data-depends-on="#user_id"
        data-source-url="/ajax/bases/by-user"
        data-source-param="user_id"
        data-placeholder="-- choisir une base --">
</select>
```

Le module `ajax.js` détecte tous les `select[data-depends-on]` au chargement de la page
et écoute le `change` du parent pour recharger les options de l'enfant via l'URL fournie.
L'endpoint doit renvoyer un tableau d'objets `{ id, name }`.

**Méthode manuelle** (si besoin de logique custom) :

```html
<script>
document.querySelector('#user_id').addEventListener('change', async (e) => {
    const res = await Ajax.get('/ajax/bases/by-user', { user_id: e.target.value });
    const select = document.querySelector('#base_id');
    select.innerHTML = '<option value="">-- choisir --</option>' +
        res.data.map(b => `<option value="${b.id}">${b.name}</option>`).join('');
});
</script>
```

### 10.5 Exemple D — Lire / écrire / supprimer une session

```html
<button id="set-dark">Activer le thème sombre</button>
<button id="get-theme">Lire le thème courant</button>
<button id="forget-theme">Oublier la préférence</button>

<script>
document.querySelector('#set-dark').onclick = async () => {
    const res = await Session.set('theme', 'dark');
    console.log(res.message);  // "Session mise a jour."
};

document.querySelector('#get-theme').onclick = async () => {
    const res = await Session.get('theme');
    alert(res.data.theme ?? 'aucun');
};

document.querySelector('#forget-theme').onclick = async () => {
    await Session.forget('theme');
};
</script>
```

Récupération côté Blade / contrôleur :

```php
$theme = session('theme', 'light');   // 'dark' ou 'light' selon ce qui a été mis via AJAX
```

### 10.6 Page de démonstration complète

Une page unique illustre **tout** le système : création, édition, suppression, recherche,
filtre, et préférence de session — **sans aucun rechargement**.

- URL : **`/bases-ajax`** (lien "Bases (AJAX)" dans la barre de navigation)
- Vue : [resources/views/bases/ajax.blade.php](resources/views/bases/ajax.blade.php)
- Cohabite avec le CRUD classique (`/bases`, `/bases/creer`, ...) qui reste inchangé.

### 10.7 Liste complète des endpoints AJAX

| Méthode | URL | Rôle |
|---|---|---|
| GET    | `/ajax/users/search?q=...`         | Rechercher des utilisateurs (limite 20) |
| GET    | `/ajax/bases/by-user?user_id=...`  | Lister les bases d'un utilisateur (select dépendant) |
| GET    | `/ajax/session?key=...`            | Lire une clé (ou tout si `key` omis) |
| POST   | `/ajax/session`                    | Enregistrer `{key, value}` |
| DELETE | `/ajax/session`                    | Supprimer une clé `{key}` |
| GET    | `/ajax/bases?q=&user_id=`          | Lister les bases (avec filtres) |
| POST   | `/ajax/bases`                      | Créer une base |
| PUT    | `/ajax/bases/{base}`               | Modifier une base |
| DELETE | `/ajax/bases/{base}`               | Supprimer une base |

### 10.8 Étendre le système à un nouveau modèle

Pour ajouter des endpoints AJAX pour `NomModel` :

1. Ajoute des méthodes dans `AjaxController` (copie celles de `basesIndex/Store/Update/Destroy`).
2. Ajoute les routes dans le groupe `prefix('ajax')` de `routes/web.php`.
3. Côté JS, appelle simplement `Ajax.post('/ajax/nom-models', { ... })`.

> **Sécurité** : les endpoints utilisent le middleware `web` par défaut, donc
> CSRF + sessions actifs. Pour exiger l'authentification, encadre le groupe
> `prefix('ajax')` par `Route::middleware('auth')->group(...)`.
