<?php

namespace App\Http\Controllers;

use App\Models\Base;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Controleur generique pour repondre aux requetes AJAX.
 *
 * Toutes les methodes renvoient du JSON et utilisent la meme structure :
 *   { ok: bool, message: string|null, data: mixed, errors: object|null }
 *
 * Les routes utilisent le middleware "web" (par defaut) pour profiter
 * de la session, de l'authentification et du jeton CSRF.
 */
class AjaxController extends Controller
{
    /* -----------------------------------------------------------------
     |  Recherche generique (exemple : recherche d'utilisateurs)
     | ----------------------------------------------------------------- */
    public function searchUsers(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));

        $users = User::query()
            ->when($term !== '', fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%"))
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'email']);

        return $this->success($users);
    }

    /* -----------------------------------------------------------------
     |  Select dependant : recharger les options en fonction d'un parent
     |  Exemple : choisir un user => recharger ses bases.
     | ----------------------------------------------------------------- */
    public function basesByUser(Request $request): JsonResponse
    {
        $userId = $request->query('user_id');

        $bases = Base::query()
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->orderBy('name')
            ->get(['id', 'name']);

        return $this->success($bases);
    }

    /* -----------------------------------------------------------------
     |  Sessions : set / get / forget sans recharger la page
     | ----------------------------------------------------------------- */
    public function sessionGet(Request $request): JsonResponse
    {
        $key = (string) $request->query('key', '');

        if ($key === '') {
            return $this->success(session()->all());
        }

        return $this->success([$key => session($key)]);
    }

    public function sessionSet(Request $request): JsonResponse
    {
        $data = $request->validate([
            'key'   => ['required', 'string', 'max:100'],
            'value' => ['nullable'],
        ]);

        session([$data['key'] => $data['value'] ?? null]);

        return $this->success(
            [$data['key'] => session($data['key'])],
            'Session mise a jour.'
        );
    }

    public function sessionForget(Request $request): JsonResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:100'],
        ]);

        session()->forget($data['key']);

        return $this->success(null, 'Cle supprimee.');
    }

    /* -----------------------------------------------------------------
     |  CRUD AJAX dedie au modele Base
     | ----------------------------------------------------------------- */
    public function basesIndex(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));
        $userId = $request->query('user_id');

        $bases = Base::with('user:id,name')
            ->when($term !== '', fn ($q) => $q->where(function ($w) use ($term) {
                $w->where('name', 'like', "%{$term}%")
                  ->orWhere('description', 'like', "%{$term}%");
            }))
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->latest()
            ->get();

        return $this->success([
            'bases' => $bases,
            'stats' => [
                'total'     => $bases->count(),
                'with_user' => $bases->whereNotNull('user_id')->count(),
            ],
        ]);
    }

    public function basesStore(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name'        => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['required', 'string', 'min:10'],
            'user_id'     => ['required', 'exists:users,id'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors()->toArray());
        }

        $base = Base::create($validator->validated())->load('user:id,name');

        return $this->success($base, 'Base creee avec succes.');
    }

    public function basesUpdate(Request $request, Base $base): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name'        => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['required', 'string', 'min:10'],
            'user_id'     => ['required', 'exists:users,id'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors()->toArray());
        }

        $base->update($validator->validated());

        return $this->success($base->load('user:id,name'), 'Base modifiee avec succes.');
    }

    public function basesDestroy(Base $base): JsonResponse
    {
        $base->delete();

        return $this->success(['id' => $base->id], 'Base supprimee avec succes.');
    }

    /* -----------------------------------------------------------------
     |  Helpers
     | ----------------------------------------------------------------- */
    private function success(mixed $data = null, ?string $message = null): JsonResponse
    {
        return response()->json([
            'ok'      => true,
            'message' => $message,
            'data'    => $data,
            'errors'  => null,
        ]);
    }

    private function validationError(array $errors): JsonResponse
    {
        return response()->json([
            'ok'      => false,
            'message' => 'Donnees invalides.',
            'data'    => null,
            'errors'  => $errors,
        ], 422);
    }
}
