<?php

namespace App\Http\Middleware;

use App\Models\Member;
use Closure;
use Illuminate\Http\Request;

class RequireMobileMember
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user() instanceof Member, 403);
        return $next($request);
    }
}
