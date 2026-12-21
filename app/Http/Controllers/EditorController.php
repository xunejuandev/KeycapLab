<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

class EditorController extends Controller
{
    /**
     * Show the product templates a design can start from.
     */
    public function index(): Response
    {
        return Inertia::render('Layouts', [
            'products' => Product::orderBy('id')->get(['name', 'slug', 'parts', 'options']),
        ]);
    }

    /**
     * Show the editor for one product template.
     */
    public function show(Product $product): Response
    {
        return Inertia::render('Editor', [
            'product' => $product->only('name', 'slug', 'parts', 'options'),
        ]);
    }
}
