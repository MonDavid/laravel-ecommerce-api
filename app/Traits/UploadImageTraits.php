<?php

namespace App\Traits;

use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

trait UploadImageTraits
{
    /**
     * Upload Image
     *
     * @param $image
     * @param string $folder
     * @param $oldImage
     * @return mixed
     */
    function uploadImage($image, $folder, $oldImage = null)
    {
        if (file_exists($image)) {
            try {
                if (isset($oldImage)) {
                    if (Storage::fileExists($oldImage)) {
                        Storage::delete($oldImage);
                    }
                }

                $path = Storage::putFile('public/' . $folder, $image);
                return $path;
            } catch (Exception $e) {
                Log::error($e->getMessage());
            }
        }    
    }

    /**
     * Delete Image
     *
     * @param $image
     * @return mixed
     */
    function deleteImage($image)
    {
        try {
            if (isset($image)) {
                if (Storage::fileExists($image)) {
                    Storage::delete($image);
                }
            }
        } catch (Exception $e) {
            Log::error($e->getMessage());
        }
    }

}