<?php

namespace App\Http\Controllers\Api;

use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HrdDashboardController extends BaseApiResourceController
{
    protected string $model = Setting::class;

    protected array $searchable = ['key', 'value'];

    public function index(Request $request): JsonResponse
    {
        $query = Setting::query()->where('key', 'like', 'hrd_%');

        if ($request->filled('search')) {
            $search = (string) $request->input('search');
            $query->where(function ($builder) use ($search): void {
                $builder->where('key', 'like', "%{$search}%")
                    ->orWhere('value', 'like', "%{$search}%");
            });
        }

        $perPage = $request->integer('per_page', 15);
        $paginator = $query->orderBy('key')->paginate($perPage);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ]);
    }

    public function show(Request $request): JsonResponse
    {
        $setting = $this->findHrdSetting($request);

        return response()->json([
            'data' => $setting,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $setting = $this->findHrdSetting($request);
        $validated = $request->validate([
            'key' => ['sometimes', 'required', 'string', 'max:255', 'regex:/^hrd_[a-z0-9_]+$/i', 'unique:settings,key,'.(string) $setting->id],
            'value' => ['sometimes', 'nullable', 'string'],
        ]);

        $setting->fill($validated);
        $setting->save();

        return response()->json([
            'data' => $setting,
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $setting = $this->findHrdSetting($request);
        $setting->delete();

        return response()->json([
            'message' => 'Deleted.',
        ]);
    }

    protected function rules(): array
    {
        return [
            'key' => ['sometimes', 'required', 'string', 'max:255', 'regex:/^hrd_[a-z0-9_]+$/i', 'unique:settings,key'],
            'value' => ['sometimes', 'nullable', 'string'],
        ];
    }

    private function findHrdSetting(Request $request): Setting
    {
        $parameters = array_values($request->route()->parameters());
        $id = $parameters[0] ?? null;

        return Setting::query()
            ->where('id', $id)
            ->where('key', 'like', 'hrd_%')
            ->firstOrFail();
    }
}
