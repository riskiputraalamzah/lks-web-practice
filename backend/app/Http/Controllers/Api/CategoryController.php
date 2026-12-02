<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * ============================================================================
 *  CRUD #1 - Kategori  (contoh CRUD paling dasar, TANPA pagination)
 * ============================================================================
 *
 *  Method  URL                      Aksi       Status sukses
 *  ------  -----------------------  ---------  -------------
 *  GET     /api/categories          index      200
 *  POST    /api/categories          store      201 Created
 *  GET     /api/categories/{id}     show       200
 *  PUT     /api/categories/{id}     update     200
 *  DELETE  /api/categories/{id}     destroy    204 No Content
 *
 *  {category} di URL otomatis diubah menjadi objek Category oleh Laravel
 *  (Route Model Binding). Kalau id tidak ada -> otomatis 404.
 */
class CategoryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $categories = Category::query()
            ->withCount('tools')                         // tambahan kolom tools_count
            ->when($request->query('q'), fn ($q, $keyword) => $q->where('name', 'like', "%{$keyword}%"))
            ->orderBy('name')
            ->get();

        return CategoryResource::collection($categories);
    }

    public function store(CategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());

        // 201 Created = standar REST untuk data baru berhasil dibuat.
        // additional() menambahkan key lain di samping "data".
        return (new CategoryResource($category))
            ->additional(['message' => 'Kategori berhasil ditambahkan.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Category $category): CategoryResource
    {
        return new CategoryResource($category->loadCount('tools'));
    }

    public function update(CategoryRequest $request, Category $category): CategoryResource
    {
        $category->update($request->validated());

        return (new CategoryResource($category->loadCount('tools')))
            ->additional(['message' => 'Kategori berhasil diperbarui.']);
    }

    public function destroy(Category $category): JsonResponse|Response
    {
        // Aturan bisnis: kategori yang masih dipakai alat tidak boleh dihapus.
        // 409 Conflict = request valid, tapi bentrok dengan kondisi data saat ini.
        if ($category->tools()->exists()) {
            return response()->json([
                'message' => 'Kategori masih dipakai oleh alat, tidak bisa dihapus.',
            ], 409);
        }

        $category->delete();

        // 204 = sukses tanpa isi body. Frontend harus siap menerima body kosong.
        return response()->noContent();
    }
}
