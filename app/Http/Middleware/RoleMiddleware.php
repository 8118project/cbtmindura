<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'username' => 'Akun Anda sedang dinonaktifkan. Hubungi Admin MIN 2 Jepara.',
            ]);
        }

        if (! empty($roles) && ! in_array($user->role, $roles, true)) {
            if ($user->isStaff()) {
                return redirect()->route('admin.dashboard')
                    ->with('error', 'Anda tidak memiliki izin mengakses halaman tersebut.');
            }

            return redirect()->route('student.dashboard')
                ->with('error', 'Anda tidak memiliki izin mengakses halaman tersebut.');
        }

        return $next($request);
    }
}
