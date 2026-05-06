<?php

namespace App\Http\Controllers;

use App\Tenancy\Models\AppUpdate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AppUpdateController extends Controller
{
    public function index(): View
    {
        $updates = AppUpdate::latest('released_at')->latest()->paginate(10);

        return view('app-updates.index', compact('updates'));
    }

    public function create(): View
    {
        return view('app-updates.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateData($request);

        AppUpdate::create($validated);

        return redirect()->route('app-updates.index')
            ->with('success', 'Update aplikasi berhasil ditambahkan.');
    }

    public function show(AppUpdate $appUpdate): View
    {
        return view('app-updates.show', compact('appUpdate'));
    }

    public function edit(AppUpdate $appUpdate): View
    {
        return view('app-updates.edit', compact('appUpdate'));
    }

    public function update(Request $request, AppUpdate $appUpdate): RedirectResponse
    {
        $validated = $this->validateData($request);

        $appUpdate->update($validated);

        return redirect()->route('app-updates.index')
            ->with('success', 'Update aplikasi berhasil diperbarui.');
    }

    public function destroy(AppUpdate $appUpdate): RedirectResponse
    {
        $appUpdate->delete();

        return redirect()->route('app-updates.index')
            ->with('success', 'Update aplikasi berhasil dihapus.');
    }

    private function validateData(Request $request): array
    {
        $validated = $request->validate([
            'version' => ['required', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'released_at' => ['nullable', 'date'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $validated['is_published'] = $request->boolean('is_published');
        $validated['description'] = $this->sanitizeDescription($validated['description']);

        return $validated;
    }

    private function sanitizeDescription(string $description): string
    {
        $allowedTags = '<p><br><b><strong><i><em><u><ul><ol><li><img>';
        $cleaned = strip_tags($description, $allowedTags);

        $withoutInlineImage = preg_replace('/<img\b[^>]*\bsrc\s*=\s*"data:image\/[^"]+"[^>]*>/i', '', $cleaned) ?? '';

        return mb_strcut($withoutInlineImage, 0, 60000, 'UTF-8');
    }
}
