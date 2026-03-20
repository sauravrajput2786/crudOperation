<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\StudentController;

    // for login and registration No sanctum middleware need 
    //(in simple terms for these no token required)

    // 1.) Public No  token needed
    Route::post('/login',[AuthController::class,'login'])->name('login');
    Route::post('/register' , [AuthController::class ,'register'])->name('register');

    // 2.) protected :- Sanctum check the token first (which is generated at the time of login / registration )
    // auth :- laravel authentication system
    // sanctum :- driver(guard) used for the api token auth verification
    Route::middleware('auth:sanctum')->group(function() {
        
        // for logout
        Route::post('/logout' ,[AuthController::class , 'logout'])->name('logout');

        // 5 automatic crud Route using resource route
        // here students= dont belongs to any table/Model and controller 
        // it simply create the all 5 route with their name like get /students means index()method
        // like post /students route means store() method will call in the api/StudentController
        Route::apiResource('students',StudentController::class);

        // we can add extra softDeletes routes in the future if we will develop a delete functionality 
        // of soft Deletes
    });


Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
