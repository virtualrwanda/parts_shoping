<?php

namespace App\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait ImageUploadTrait
{
    /**
     * Upload multiple images
     */
    public function uploadImages($images, $path = 'products')
    {
        $uploadedImages = [];
        
        if ($images) {
            try {
            foreach ($images as $image) {
                $filename = time() . '_' . Str::random(10) . '.' . $image->getClientOriginalExtension();
                $imagePath = $image->storeAs($path, $filename, 'public');
                if (!$imagePath) { throw new \RuntimeException('Unable to store product image.'); }
                $uploadedImages[] = $imagePath;
            }
            } catch (\Throwable $e) {
                $this->deleteImages($uploadedImages);
                throw $e;
            }
        }
        
        return $uploadedImages;
    }

    /**
     * Delete images
     */
    public function deleteImages($images)
    {
        if ($images) {
            foreach ($images as $image) {
                if (Storage::disk('public')->exists($image)) {
                    Storage::disk('public')->delete($image);
                }
            }
        }
    }

    /**
     * Delete product images when product is deleted
     */
    public function deleteProductImages($product)
    {
        if ($product->images) {
            $this->deleteImages($product->images);
        }
    }
}
