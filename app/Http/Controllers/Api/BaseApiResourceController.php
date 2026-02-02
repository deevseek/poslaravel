<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

abstract class BaseApiResourceController extends Controller
{
    protected string $model;

    protected array $searchable = [];

    public function index(Request $request): JsonResponse
    {
        $query = $this->model::query();

        if ($request->filled('search') && ! empty($this->searchable)) {
            $search = (string) $request->input('search');
            $query->where(function ($query) use ($search): void {
                foreach ($this->searchable as $column) {
                    $query->orWhere($column, 'like', "%{$search}%");
                }
            });
        }

        $perPage = $request->integer('per_page', 15);
        $paginator = $query->paginate($perPage);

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

    public function store(Request $request): JsonResponse
    {
        $modelClass = $this->model;
        $validated = $request->validate($this->rules());
        $payload = Arr::only($validated, $this->fillable());

        /** @var Model $model */
        $model = $modelClass::create($payload);

        return response()->json([
            'data' => $model,
        ], 201);
    }

    public function show(Request $request): JsonResponse
    {
        $model = $this->findModel($request);

        return response()->json([
            'data' => $model,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $model = $this->findModel($request);
        $validated = $request->validate($this->rules());
        $payload = Arr::only($validated, $this->fillable());

        $model->fill($payload);
        $model->save();

        return response()->json([
            'data' => $model,
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $model = $this->findModel($request);
        $model->delete();

        return response()->json([
            'message' => 'Deleted.',
        ]);
    }

    protected function findModel(Request $request): Model
    {
        $parameters = array_values($request->route()->parameters());
        $id = $parameters[0] ?? null;

        return $this->model::query()->findOrFail($id);
    }

    protected function fillable(): array
    {
        $model = new $this->model();

        return $model->getFillable();
    }

    protected function rules(): array
    {
        $fillable = $this->fillable();

        return Arr::mapWithKeys($fillable, fn (string $field) => [$field => ['sometimes']]);
    }
}
