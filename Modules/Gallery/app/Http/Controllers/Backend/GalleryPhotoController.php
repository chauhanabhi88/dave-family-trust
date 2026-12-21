<?php

namespace Modules\Gallery\Http\Controllers\Backend;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Modules\Core\Http\Controllers\BackendController;
use Modules\Gallery\Http\Requests\Photo\UploadRequest;
use Modules\Gallery\Models\GalleryAlbum;
use Modules\Gallery\Models\GalleryPhoto;
use Modules\Gallery\Repositories\GalleryPhotoRepository;

/**
 * The photo manager of one album: upload, captions, cover, order and delete. Everything except
 * the page itself answers with JSON.
 */
class GalleryPhotoController extends BackendController
{
    public function __construct(private GalleryPhotoRepository $photos)
    {
        parent::__construct();
    }

    public function index(Request $request)
    {
        $album = GalleryAlbum::findOrFail($request->albumId);
        $this->getAssetManager()->addAsset('modules/gallery/js/photo-manager.js');

        $limit = min(config('gallery.photo.max_kb') * 1024, (int) UploadedFile::getMaxFilesize());

        return view('gallery::backend.photos.index', [
            'album' => $album,
            'photos' => $this->photos->forAlbum($album->id),
            // The smaller of our own limit and what PHP on this server accepts.
            'maxBytes' => $limit,
            'serverLimited' => $limit < config('gallery.photo.max_kb') * 1024,
        ]);
    }

    public function upload(UploadRequest $request): JsonResponse
    {
        $album = GalleryAlbum::findOrFail($request->albumId);
        $size = config('gallery.photo');

        try {
            $stored = $this->photos->storeImage($request->file('file'), 'gallery/'.$album->id, [
                'max_width' => $size['max'],
                'max_height' => $size['max'],
                'fit' => 'scale',
                'quality' => $size['quality'],
                'thumb' => ['w' => $size['thumb'], 'h' => $size['thumb'], 'fit' => 'cover'],
            ], GalleryPhoto::DISK);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => trans('gallery::gallery_photo.messages.unreadable')], 422);
        }

        $photo = $this->photos->append($album->id, [
            'image' => $stored['path'],
            'thumbnail' => $stored['thumb'],
            'width' => $stored['width'],
            'height' => $stored['height'],
            'file_size' => Storage::disk(GalleryPhoto::DISK)->size($stored['path']),
        ]);

        return response()->json([
            'id' => $photo->id,
            'thumb_url' => $photo->thumb_url,
            'url' => $photo->url,
            'caption' => '',
            'is_cover' => false,
        ], 201);
    }

    public function caption(Request $request): JsonResponse
    {
        $validated = $request->validate(['caption' => ['nullable', 'string', 'max:255']]);
        $photo = GalleryPhoto::findOrFail($request->id);
        $caption = trim(strip_tags((string) ($validated['caption'] ?? '')));
        $photo->update(['caption' => $caption === '' ? null : $caption]);

        return $this->done('caption_saved', ['caption' => (string) $photo->caption]);
    }

    public function cover(Request $request): JsonResponse
    {
        $photo = GalleryPhoto::findOrFail($request->id);
        $photo->album()->firstOrFail()->update(['cover_photo_id' => $photo->id]);

        return $this->done('cover_saved');
    }

    public function sort(Request $request): JsonResponse
    {
        $validated = $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer']]);
        $album = GalleryAlbum::findOrFail($request->albumId);

        try {
            $this->photos->reorder($validated['ids'], ['album_id' => $album->id]);
        } catch (InvalidArgumentException) {
            return response()->json(['message' => trans('gallery::gallery_photo.messages.not_in_album')], 422);
        }

        return $this->done('order_saved');
    }

    public function delete(Request $request): JsonResponse
    {
        GalleryPhoto::findOrFail($request->id)->delete();

        return $this->done('deleted');
    }

    public function massDelete(Request $request): JsonResponse
    {
        $validated = $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer']]);
        $album = GalleryAlbum::findOrFail($request->albumId);
        $ids = array_unique(array_map('intval', $validated['ids']));
        $photos = GalleryPhoto::where('album_id', $album->id)->whereIn('id', $ids)->get();

        // All or nothing: an id from another album means the request is wrong.
        if ($photos->count() !== count($ids)) {
            return response()->json(['message' => trans('gallery::gallery_photo.messages.not_in_album')], 422);
        }

        $photos->each->delete();

        return $this->done('deleted');
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function done(string $message, array $extra = []): JsonResponse
    {
        return response()->json(['message' => trans('gallery::gallery_photo.messages.'.$message)] + $extra);
    }
}
