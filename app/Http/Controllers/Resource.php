<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class Resource extends Controller
{
    public function __invoke(Request $request, $moduleSection, $moduleGroup, $module)
    {
        // You can customize this logic as needed
        return view('dashboard', compact('moduleSection', 'moduleGroup', 'module'));
    }
}
