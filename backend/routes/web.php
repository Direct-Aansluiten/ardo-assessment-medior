<?php

use Illuminate\Support\Facades\Route;

// API only: the app talks to /api/v1. See docs/api.md in the repository root.
Route::get('/', fn () => ['name' => 'Ardo assessment API', 'docs' => 'docs/api.md']);
