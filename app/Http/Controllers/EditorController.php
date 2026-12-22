<?php

namespace App\Http\Controllers;

use App\Models\Preset;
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
     * Show the editor for one product template, with the presets it can apply.
     */
    public function show(Product $product): Response
    {
        return Inertia::render('Editor', [
            'product' => $product->only('name', 'slug', 'parts', 'options'),
            'presets' => Preset::orderBy('id')->get()->map(fn (Preset $preset): array => [
                'name' => $preset->name,
                'slug' => $preset->slug,
                'colors' => $preset->colorsFor($product->parts),
            ]),
        ]);
    }
}
