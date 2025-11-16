<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AmarPayBasicAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        //dd($request->all());
        if($request->secret==env('AP_AUTH_SECRET'))
            return $next($request);

        /* \App\Models\SystemLog::create([
            'user_id' => null,
            'url' => 'psb-webhook',
            'status_code' => 401,
            'response' => json_encode($request->all())
        ]); */

        /* return response()->json([
            'status' => false,
            'message' => 'Unathorized access'
        ], 401); */

        abort(401, 'Unathorized access');
    }
}
