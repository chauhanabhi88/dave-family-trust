<?php

namespace Modules\Gallery\Http\Controllers;

use Illuminate\View\View;
use Modules\Core\Http\Controllers\FrontendController;
use Modules\Gallery\Repositories\GalleryAlbumRepository;
use Modules\Gallery\Repositories\GalleryPhotoRepository;

class GalleryController extends FrontendController
{
    public function __construct(private GalleryAlbumRepository $albums, private GalleryPhotoRepository $photos)
    {
        parent::__construct();
    }

    /**
     * Every album, with the first one's photos open below (the approved single-page layout).
     */
    public function index(): View
    {
        $albums = $this->albums->forIndex();
        $first = $albums->first();

        return view('gallery::frontend.index', [
            'albums' => $albums,
            'first' => $first,
            'photos' => $first ? $this->photos->forAlbum($first->id) : collect(),
        ]);
    }

    public function album(string $slug): View
    {
        $album = $this->albums->findEnabledBySlug($slug);
        abort_unless($album, 404);

        return view('gallery::frontend.album', [
            'album' => $album,
            'photos' => $album->photos,
            'albums' => $this->albums->forIndex(),
            'cover' => $album->cover ?? $album->photos->first(),
        ]);
    }
}
