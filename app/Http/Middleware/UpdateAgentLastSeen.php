<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UpdateAgentLastSeen
{
    public function handle($request, Closure $next)
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user && $user->role !== 'user' && Cache::add('seen_user_' . $user->id, 1, 60)) {
                try {
                    if (Schema::hasColumn('users', 'last_seen_at')) {
                        DB::table('users')
                            ->where('id', '=', $user->id)
                            ->update(['last_seen_at' => now()]);
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        return $next($request);
    }
}
