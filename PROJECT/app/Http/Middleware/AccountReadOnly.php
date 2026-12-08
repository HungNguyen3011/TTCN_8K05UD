<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AccountReadOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->TRANGTHAI !== 'inactive' || $request->routeIs('logout')) {
            return $next($request);
        }

        return redirect()->route('home')->with('account_locked_notice', 'Tài khoản đang bị khóa. Bạn chỉ có thể xem công thức cho đến khi Admin mở khóa.');
    }
}
