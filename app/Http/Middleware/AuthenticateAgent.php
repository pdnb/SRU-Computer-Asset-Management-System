<?php

namespace App\Http\Middleware;

use App\Models\AgentDevice;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** ตรวจ Bearer token ของ agent แล้วแนบ AgentDevice ไว้ใน request attributes */
class AuthenticateAgent
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        $device = $token ? AgentDevice::findByToken($token) : null;

        if (! $device) {
            return response()->json(['message' => 'Invalid or revoked agent token.'], 401);
        }

        $request->attributes->set('agentDevice', $device);

        return $next($request);
    }
}
