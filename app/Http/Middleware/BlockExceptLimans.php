<?php

namespace App\Http\Middleware;

use App\Models\Liman;
use App\Models\SystemSettings;
use Closure;
use Illuminate\Http\Request;

/**
 * Block Except Limans
 * This middleware is for protecting endpoints except Limans
 *
 * It's used on high availability sync service.
 */
class BlockExceptLimans
{
    public const TOKEN_HEADER = 'X-Liman-HA-Token';

    private const TOKEN_SETTING = 'HA_SYNC_KEY';

    /**
     * Shared secret of the Liman nodes. They share the database, extensions
     * running on a node cannot read it. A source IP check alone is not enough:
     * every process on a node (extensions included) connects from its IP.
     */
    public static function syncToken(bool $create = false): ?string
    {
        $setting = SystemSettings::where('key', self::TOKEN_SETTING)
            ->orderBy('created_at')
            ->first();
        if ($setting && is_string($setting->data) && strlen($setting->data) >= 32) {
            return $setting->data;
        }
        if (! $create) {
            return null;
        }

        return SystemSettings::create([
            'key' => self::TOKEN_SETTING,
            'data' => bin2hex(random_bytes(32)),
        ])->data;
    }

    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse) $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $ips = Liman::all()->pluck(["last_ip"])->toArray();

        $expected = self::syncToken();
        $given = $request->header(self::TOKEN_HEADER);

        if (
            ! in_array($request->ip(), $ips, true)
            || $expected === null
            || ! is_string($given)
            || ! hash_equals($expected, $given)
        ) {
            return response()->json([
                "message" => "You are restricted to access the site."
            ], 403);
        }

        return $next($request);
    }
}
