<?php

namespace App\Http\Controllers;

use App\Models\Section;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        return view('products.index', [
            'sections' => Section::orderBy('name')->get(['name']),
        ]);
    }
}
