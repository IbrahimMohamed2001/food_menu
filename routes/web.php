<?php

use Illuminate\Support\Facades\Route;

// The installation serves staff and tablets only, so its address opens the admin panel.
Route::redirect('/', '/admin');
