<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCanUseAssetQr
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            return redirect()->route('qr.login', ['redirect' => $request->fullUrl()]);
        }

        if (! in_array($user->role, [UserRole::Admin, UserRole::Staff], true)) {
            abort(403, 'เฉพาะเจ้าหน้าที่และผู้ดูแลระบบเท่านั้น');
        }

        return $next($request);
    }
}
