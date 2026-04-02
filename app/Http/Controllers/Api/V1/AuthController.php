<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends BaseApiController
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json(['message' => 'Email ou mot de passe invalide.'], Response::HTTP_UNAUTHORIZED);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'Compte désactivé. Contactez le directeur.'], Response::HTTP_FORBIDDEN);
        }

        $token = auth('api')->claims(['role' => $user->role])->attempt($credentials);
        $user->update(['last_login_at' => now()]);

        return response()->json([
            'message' => 'Authentification réussie.',
            'data' => [
                'access_token' => $token,
                'token_type' => 'bearer',
                'expires_in_minutes' => auth('api')->factory()->getTTL(),
                'user' => $user->fresh(),
            ],
        ]);
    }

    public function me(): JsonResponse
    {
        return $this->success('Profil utilisateur récupéré.', $this->currentUser());
    }

    public function refresh(): JsonResponse
    {
        $token = auth('api')->refresh();

        return response()->json([
            'message' => 'Jeton rafraîchi.',
            'data' => [
                'access_token' => $token,
                'token_type' => 'bearer',
                'expires_in_minutes' => auth('api')->factory()->getTTL(),
                'user' => $this->currentUser(),
            ],
        ]);
    }

    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return response()->json(['message' => 'Déconnexion réussie.']);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $this->currentUser();

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json(['message' => 'Le mot de passe actuel est incorrect.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user->update(['password' => $validated['new_password']]);

        return $this->success('Mot de passe mis à jour.', $user->fresh());
    }
}
