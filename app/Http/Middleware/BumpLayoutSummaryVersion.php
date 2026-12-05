<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Badge "perlu perhatian" dan streak di header di-cache singkat supaya tidak
 * dihitung ulang di setiap halaman. Setiap aksi tulis (POST/PATCH/DELETE)
 * menaikkan versi cache milik pengguna itu agar angkanya langsung segar.
 */
class BumpLayoutSummaryVersion
{
    public static function versionKey(int|string $userId): string
    {
        return 'layout-summary-version:'.$userId;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethodSafe()) {
            $user = $request->user();

            if ($user !== null) {
                Cache::forever(self::versionKey($user->getKey()), (string) microtime(true));
            }
        }

        return $response;
    }
}
