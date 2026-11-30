<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UserProfileController extends Controller
{
    /**
     * Mostrar el perfil del usuario autenticado
     */
    public function show()
    {
        $user = auth()->user();
        
        // Construir nombre completo
        $givenName = trim($user->name ?? '');
        $firstLast = trim($user->first_last_name ?? '');
        $secondLast = trim($user->second_last_name ?? '');
        $fullName = trim(implode(' ', array_filter([$givenName, $firstLast, $secondLast])));

        $systemContact = User::query()
            ->with('role')
            ->where('is_system_contact', true)
            ->where('is_active', true)
            ->whereHas('role', function ($query) {
                $query->whereRaw('LOWER(name) = ?', ['administrador']);
            })
            ->first();
        
        return view('usuarios.miperfil', [
            'fullName' => $fullName,
            'systemContact' => $systemContact,
        ]);
    }

    /**
     * Mostrar una propuesta aislada del perfil actual.
     */
    public function showProposal()
    {
        $user = auth()->user();

        $givenName = trim($user->name ?? '');
        $firstLast = trim($user->first_last_name ?? '');
        $secondLast = trim($user->second_last_name ?? '');
        $fullName = trim(implode(' ', array_filter([$givenName, $firstLast, $secondLast])));

        $systemContact = User::query()
            ->with('role')
            ->where('is_system_contact', true)
            ->where('is_active', true)
            ->whereHas('role', function ($query) {
                $query->whereRaw('LOWER(name) = ?', ['administrador']);
            })
            ->first();

        $hasActiveSession = DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('last_activity', '>=', now()->subHours(24)->timestamp)
            ->exists();

        $profileSessionState = 'empty';
        $profileSessionLabel = 'Sin registro';
        $profileSessionTitle = 'Sin sesiones registradas';
        $profileSessionDatetime = null;

        if ($hasActiveSession) {
            $profileSessionState = 'online';
            $profileSessionLabel = 'En línea';
            $profileSessionTitle = 'Sesión activa';
        } elseif ($user->last_session) {
            $lastSessionDate = $user->last_session;
            $elapsedMinutes = intdiv(max(0, now()->timestamp - $lastSessionDate->timestamp), 60);

            $profileSessionState = 'away';
            $profileSessionLabel = match (true) {
                $elapsedMinutes < 1 => 'Ahora mismo',
                $elapsedMinutes < 60 => 'Hace ' . $elapsedMinutes . ' min',
                $elapsedMinutes < 1440 => 'Hace ' . intdiv($elapsedMinutes, 60) . ' h',
                $lastSessionDate->isYesterday() => 'Ayer',
                $elapsedMinutes < 10080 => 'Hace ' . intdiv($elapsedMinutes, 1440) . ' días',
                default => $lastSessionDate->format('d/m/Y'),
            };
            $profileSessionTitle = 'Última sesión: ' . $lastSessionDate->format('d/m/Y H:i');
            $profileSessionDatetime = $lastSessionDate->toIso8601String();
        }

        return view('usuarios.miperfil-propuesta', [
            'fullName' => $fullName,
            'systemContact' => $systemContact,
            'profileSessionState' => $profileSessionState,
            'profileSessionLabel' => $profileSessionLabel,
            'profileSessionTitle' => $profileSessionTitle,
            'profileSessionDatetime' => $profileSessionDatetime,
        ]);
    }

    /**
     * Subir o actualizar la foto de perfil
     */
    public function uploadPhoto(Request $request)
    {
        $request->validate([
            'profile_photo' => 'required|image|mimes:jpeg,png,jpg,gif|max:5120' // máx 5MB
        ]);

        $user = auth()->user();

        // Eliminar la foto antigua si existe
        if ($user->profile_photo_path && Storage::disk('public')->exists($user->profile_photo_path)) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        // Guardar la nueva foto
        $path = $request->file('profile_photo')->store('profile-photos', 'public');

        // Actualizar el usuario
        $user->update(['profile_photo_path' => $path]);

        return response()->json([
            'success' => true,
            'message' => 'La foto de perfil se actualizó correctamente.',
            'photo_url' => asset('storage/' . $path)
        ]);
    }

    /**
     * Eliminar la foto de perfil
     */
    public function deletePhoto()
    {
        $user = auth()->user();

        if ($user->profile_photo_path && Storage::disk('public')->exists($user->profile_photo_path)) {
            Storage::disk('public')->delete($user->profile_photo_path);
            $user->update(['profile_photo_path' => null]);

            return response()->json([
                'success' => true,
                'message' => 'La foto de perfil se eliminó correctamente.'
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'No hay una foto de perfil para eliminar.'
        ], 404);
    }
}
