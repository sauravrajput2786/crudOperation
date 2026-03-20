<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__)) // Applicaton= starts the laravel project
                                                          // dirname(__DIR__)= gives the path of your project to the laravel framework
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    // this is custom middle ware so that we wont write everyplace app\http\middleware\AdminMiddlware
    // we will write only "admin" middleware (convert in to short name = admin)
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class, // ⬅️ ADD KIYA
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();