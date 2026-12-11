<?php

namespace App\Services;

use App\Models\Product;
use App\Support\PublicImageUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

final class ProductGalleryService
{
    public const MAX_IMAGES = 5;

    public function images(int $productId): Collection
    {
        return DB::table('product_gallery_images')->where('product_id', $productId)
            ->orderBy('sort_order')->orderBy('id')->limit(self::MAX_IMAGES)->get();
    }

    public function urls(int $productId): array
    {
        return $this->images($productId)->map(fn ($row) => PublicImageUrl::url($row->path))
            ->filter()->unique()->values()->all();
    }

    public function save(Product $product, Request $request): void
    {
        $data = $request->validate([
            'gallery_photos' => ['nullable', 'array', 'max:5'],
            'gallery_photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=2400,max_height=2400'],
            'gallery_remove' => ['nullable', 'array', 'max:5'],
            'gallery_remove.*' => ['integer', 'distinct', 'min:1'],
            'gallery_order' => ['nullable', 'array', 'max:5'],
            'gallery_order.*' => ['integer', 'min:1', 'max:5'],
        ]);
        $newPaths = [];
        $removedPaths = [];
        try {
            DB::transaction(function () use ($product, $data, $request, &$newPaths, &$removedPaths) {
                Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
                $rows = $this->images((int) $product->id)->keyBy('id');
                $remove = collect($data['gallery_remove'] ?? [])->map(fn ($id) => (int) $id);
                $order = $data['gallery_order'] ?? [];
                foreach (array_merge($remove->all(), array_keys($order)) as $id) {
                    if (!$rows->has((int) $id)) {
                        throw ValidationException::withMessages(['gallery_photos' => 'تغير معرض الصور. أعد تحميل الصفحة وحاول مجددًا.']);
                    }
                }
                $files = array_values($request->file('gallery_photos', []) ?? []);
                $kept = $rows->reject(fn ($row) => $remove->contains((int) $row->id))
                    ->sortBy(fn ($row) => ((int) ($order[$row->id] ?? $row->sort_order + 1)) * 1000000000 + (int) $row->id)->values();
                if ($kept->count() + count($files) > self::MAX_IMAGES) {
                    throw ValidationException::withMessages(['gallery_photos' => 'الحد الأقصى خمس صور إضافية بجانب الصورة الرئيسية.']);
                }
                foreach ($rows as $row) {
                    if ($remove->contains((int) $row->id)) {
                        DB::table('product_gallery_images')->where('product_id', $product->id)->where('id', $row->id)->delete();
                        $removedPaths[] = $row->path;
                    }
                }
                foreach ($kept as $index => $row) {
                    DB::table('product_gallery_images')->where('product_id', $product->id)->where('id', $row->id)
                        ->update(['sort_order' => $index, 'updated_at' => now()]);
                }
                foreach ($files as $index => $file) {
                    $path = $file->store('products/gallery/'.$product->id, 'public');
                    if (!$path) {
                        throw ValidationException::withMessages(['gallery_photos' => 'تعذر حفظ الصورة. حاول مجددًا.']);
                    }
                    $newPaths[] = $path;
                    DB::table('product_gallery_images')->insert([
                        'product_id' => $product->id, 'path' => $path,
                        'sort_order' => $kept->count() + $index, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            });
        } catch (Throwable $e) {
            foreach ($newPaths as $path) $this->deleteSafely($product, $path);
            throw $e;
        }
        foreach ($removedPaths as $path) $this->deleteSafely($product, $path);
    }

    private function deleteSafely(Product $product, string $path): void
    {
        if (!str_starts_with($path, 'products/gallery/'.$product->id.'/') || str_contains($path, '..') || $path === $product->image) return;
        try { Storage::disk('public')->delete($path); } catch (Throwable $e) { report($e); }
    }
}
