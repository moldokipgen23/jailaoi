<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthUser
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::guard('user')->guest()) {
            if (!$request->ajax() || !$request->wantsJson()) {
                return redirect(route('user.login'));
            }
        }
        $user = Auth::guard('user')->user();
        if ($user && $user->role !== 'artist') {
            Auth::guard('user')->logout();
            return redirect(route('user.login'));
        }
        if ($user && $request->routeIs('user.music.*', 'user.dashboard') && !\App\Services\ArtistStreamingAgreement::current($user->id)) {
            return $request->expectsJson()
                ? response()->json(['status'=>428,'message'=>'Accept your Artist Streaming Agreement once before uploading.','agreement_url'=>route('user.agreement.index')],428)
                : redirect()->route('user.agreement.index');
        }
        $response = $next($request);
        return $response;
    }
}
