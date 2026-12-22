<?php

namespace App\Http\Controllers;

use App\Models\Design;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class DesignShareController extends Controller
{
    /**
     * Show a shared design to anyone with the link, without the owner's details.
     */
    public function show(Design $design): Response
    {
        $product = $design->product;

        return Inertia::render('SharedDesign', [
            'design' => $design->only('name', 'parts', 'selections'),
            // Reusing the colors needs the same layout, otherwise part ids would
            // point at different keys.
            'remix' => $product && $product->parts == $design->parts
                ? ['product' => $product->slug, 'selections' => $design->selections]
                : null,
        ]);
    }

    /**
     * Start sharing a design with a new link.
     */
    public function store(Design $design): RedirectResponse
    {
        Gate::authorize('update', $design);

        $design->forceFill(['share_slug' => Str::random(16)])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Link berbagi dibuat.']);

        return back();
    }

    /**
     * Stop sharing a design; the old link no longer works.
     */
    public function destroy(Design $design): RedirectResponse
    {
        Gate::authorize('update', $design);

        $design->forceFill(['share_slug' => null])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Berhenti berbagi.']);

        return back();
    }
}
