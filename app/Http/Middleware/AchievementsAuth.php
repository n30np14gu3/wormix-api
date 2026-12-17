<?php

namespace App\Http\Middleware;

use App\Models\Wormix\AchievementSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AchievementsAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $sessionId = $request->header('X-PRAGMATIX-CORP-SID');
        $session = $sessionId
            ? AchievementSession::query()->where('session_id', $sessionId)->first()
            : null;

        if ($session === null) {
            return response(['message' => 'Access Denied'], 403);
        }

        $request->json()->add([
            'internal_user_id' => $session->user_id,
            'achievement_session_id' => $session->session_id,
            'achievement_session_row_id' => $session->id,
        ]);

        return $next($request);
    }
}
