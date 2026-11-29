<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name' => config('app.name'),
    'description' => 'REST API for tracking job applications, interviews and offers.',
    'version' => '1.0.0',
    'documentation' => 'https://github.com/Abdelrhmannali/job-application-tracker#api-endpoints',
]));
