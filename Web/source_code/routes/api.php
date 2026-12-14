<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| The real mobile API is Modules/ApiVersion1 (mounted at /api/v1). This file
| holds only Laravel's scaffolded /user route.
|
| It still needs the `tenant` group: users live in tenant databases, so without
| a resolved tenant this would query the central connection - which has no
| users table at all. Tenancy is resolved from the request host, exactly as it
| is for the module's endpoints.
*/
Route::middleware(['tenant', 'auth:sanctum'])->get('/user', function (Request $request) {
    return $request->user();
});
