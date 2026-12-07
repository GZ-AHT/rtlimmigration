<?php

namespace App\Support\Auth;

use App\Enums\Area;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Laravel remembers the last protected page a signed-out visitor asked for and
 * sends them there after login. If that page belongs to a dashboard area the
 * user may not enter (e.g. a student who once opened /admin), they would land
 * on a 403. This drops such an address so login falls back to /dashboard,
 * which forwards each role to its own dashboard.
 */
class IntendedUrl
{
    public static function dropIfForbidden(Request $request, ?User $user): void
    {
        $intended = $request->session()->get('url.intended');

        if (! is_string($intended) || ! $user) {
            return;
        }

        $first = explode('/', trim((string) parse_url($intended, PHP_URL_PATH), '/'))[0] ?? '';
        $area = Area::tryFrom($first);

        if ($area && ! $user->can($area->accessPermission())) {
            $request->session()->forget('url.intended');
        }
    }
}
