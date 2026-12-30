<?php

namespace Modules\Core\Http\Controllers\Backend;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Modules\Core\Http\Controllers\BackendController;
use Modules\Language\Repositories\LanguageRepository;

class SummernoteController extends BackendController
{
    public function __construct()
    {
        $this->languageRepository = app(LanguageRepository::class);
    }

    public function imageUpload(Request $request)
    {
        try {
            // Only raster images may be stored: the file is served from public storage, so an
            // HTML/SVG/script payload here would be a stored-XSS or code-execution vector.
            $validator = Validator::make($request->all(), [
                'image' => 'required|file|mimes:jpg,jpeg,png,gif,webp|mimetypes:image/jpeg,image/png,image/gif,image/webp|max:5120',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'type' => 'error',
                    'message' => $validator->errors()->first('image'),
                ], 422);
            }
            if ($request->file('image')) {
                $imageUploadParams = [
                    'module_name' => \Config::get('core.summernote_temp_folder_name'),
                    'dbfield' => 'image',
                ];
                $uploadData = $this->languageRepository->setUploadParams($imageUploadParams)->uploadFile($request);
                $imagePath = '/storage/'.\Config::get('core.summernote_temp_folder_name').'/'.$uploadData['image'];

                return response()->json([
                    'type' => 'sucess',
                    'imagePath' => $imagePath,
                ]);
            }

            return response()->json([
                'type' => 'error',
                'message' => 'image is not upload.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'type' => 'error',
                'message' => $e->getMessage(),
            ]);
        }
    }
}
