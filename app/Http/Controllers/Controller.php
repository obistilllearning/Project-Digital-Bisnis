<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;

abstract class Controller
{
    // Menyediakan $this->authorize('update', $model) di semua controller.
    use AuthorizesRequests, ValidatesRequests;
}
