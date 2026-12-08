<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEquippedStand
{
    public function handle(Request $request, Closure $next): Response
    {
        $exhibitor = $request->user()?->exhibitorProfile()->first();

        abort_unless($exhibitor?->canAccessStandEquipmentModules(), 403);

        return $next($request);
    }
}
