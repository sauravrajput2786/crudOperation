<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use App\Models\Student;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // if(!auth()->check()){ // ye bhi kaam karega run karne pe par vs code check() function ko find nhi kar pata to red line deta 
        //     return redirect()->route('login');  // deta h ise hatane k liye facades use karte h 
        // }

        if(!Auth::check()) {
            return redirect()->route('login');
        }

        
        if(!Auth::user()->isAdmin()){
            abort(403 ,'Access Denied. Admins only');
        }
        return $next($request);
    }
}
