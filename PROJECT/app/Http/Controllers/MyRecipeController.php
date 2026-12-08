<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MyRecipeController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return redirect()->route('profile.edit', [
            'tab' => 'recipes',
            'status' => $request->query('status', 'all'),
        ]);
    }
}
