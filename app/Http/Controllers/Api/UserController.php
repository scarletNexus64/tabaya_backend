<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    /**
     * Upgrade user role to project_owner
     */
    public function becomeProjectOwner(Request $request)
    {
        $user = Auth::user();

        // Check if user is already a project owner or admin
        if ($user->role === 'project_owner' || $user->role === 'admin') {
            return response()->json([
                'message' => 'Vous êtes déjà un créateur de projet',
                'user' => $user
            ], 200);
        }

        // Update user role
        $user->role = 'project_owner';
        $user->save();

        return response()->json([
            'message' => 'Félicitations ! Vous êtes maintenant un créateur de projet.',
            'user' => $user
        ], 200);
    }

    /**
     * Get current user profile
     */
    public function profile(Request $request)
    {
        return response()->json([
            'user' => Auth::user()
        ]);
    }

    /**
     * Update user profile
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $user->id,
            'phone' => 'sometimes|nullable|string|max:20',
            'bio' => 'sometimes|nullable|string|max:500',
        ]);

        $user->update($validated);

        return response()->json([
            'message' => 'Profil mis à jour avec succès',
            'user' => $user
        ]);
    }
}
