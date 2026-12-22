<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDesignRequest;
use App\Http\Requests\UpdateDesignRequest;
use App\Models\Design;
use App\Models\Preset;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DesignController extends Controller
{
    /**
     * Show the user's saved designs, newest first.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('Dashboard', [
            'designs' => $request->user()->designs()
                ->latest('updated_at')
                ->get(['id', 'name', 'parts', 'selections', 'share_slug', 'updated_at']),
        ]);
    }

    /**
     * Save a new design and open it in the editor.
     */
    public function store(StoreDesignRequest $request): RedirectResponse
    {
        $source = $request->source();

        $design = $request->user()->designs()->create([
            'product_id' => $source instanceof Product ? $source->id : $source->product_id,
            'name' => $request->validated('name'),
            'selections' => $request->validated('selections'),
            'parts' => $source->parts,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Desain disimpan.']);

        return to_route('designs.show', $design);
    }

    /**
     * Open a saved design in the editor, with the layout it was saved with.
     */
    public function show(Design $design): Response
    {
        Gate::authorize('view', $design);

        return Inertia::render('Editor', [
            'product' => [
                'name' => $design->product?->name ?? $design->name,
                'slug' => $design->product?->slug ?? '',
                'parts' => $design->parts,
                'options' => $design->product?->options ?? ['groups' => []],
            ],
            'presets' => Preset::orderBy('id')->get()->map(fn (Preset $preset): array => [
                'name' => $preset->name,
                'slug' => $preset->slug,
                'colors' => $preset->colorsFor($design->parts),
            ]),
            'design' => $design->only('id', 'name', 'selections', 'share_slug'),
        ]);
    }

    /**
     * Save changes to a design.
     */
    public function update(UpdateDesignRequest $request, Design $design): RedirectResponse
    {
        $design->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Perubahan disimpan.']);

        return back();
    }

    /**
     * Delete a design.
     */
    public function destroy(Design $design): RedirectResponse
    {
        Gate::authorize('delete', $design);

        $design->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Desain dihapus.']);

        return back();
    }
}
