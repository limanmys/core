<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Extension Assigned
 *
 * Non-admins may use an extension only on servers it is assigned to. Object
 * permissions on the server and on the extension alone are not enough.
 */
class ExtensionAssigned
{
    public function handle(Request $request, Closure $next)
    {
        if (auth('api')->user()?->isAdmin()) {
            return $next($request);
        }

        $server = server();
        $extension = extension();

        if (
            ! $server
            || ! $extension
            || ! DB::table('server_extensions')
                ->where('server_id', $server->id)
                ->where('extension_id', $extension->id)
                ->exists()
        ) {
            return response()->json([
                'message' => 'Bu eklenti bu sunucuya atanmamış.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
