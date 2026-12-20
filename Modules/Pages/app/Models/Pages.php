<?php

namespace Modules\Pages\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Modules\Block\Models\Block;
use Modules\Core\Repositories\Transaltion\Translatable;
use Modules\Pages\Database\Factories\PagesFactory;

class Pages extends Model
{
    use HasFactory, SoftDeletes, Translatable;

    public const TYPE_GENERAL = 1;

    public const TYPE_KNOWLEDGE = 2;

    public const TYPE_POLICY = 3;

    protected $translationForeignKey = 'page_id';

    protected $table = 'pages';

    protected $fillable = [
        'slug', 'status', 'page_type', 'pdf_file', 'pdf_size', 'pdf_label', 'sort_order', 'show_in_menu', 'show_in_quick_links', 'share_image',
    ];

    protected $casts = [
        'page_type' => 'integer',
        'pdf_size' => 'integer',
        'sort_order' => 'integer',
        'show_in_menu' => 'integer',
        'show_in_quick_links' => 'integer',
    ];

    protected static function newFactory(): PagesFactory
    {
        return PagesFactory::new();
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where($this->getTable().'.status', config('core.enabled'));
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeKnowledge(Builder $query): Builder
    {
        return $query->where($this->getTable().'.page_type', self::TYPE_KNOWLEDGE);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeInMenu(Builder $query): Builder
    {
        return $query->where($this->getTable().'.show_in_menu', config('core.yes'));
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeInQuickLinks(Builder $query): Builder
    {
        return $query->where($this->getTable().'.show_in_quick_links', config('core.yes'));
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy($this->getTable().'.sort_order')->orderBy($this->getTable().'.id');
    }

    public function isKnowledge(): bool
    {
        return (int) $this->page_type === self::TYPE_KNOWLEDGE;
    }

    protected function pdfUrl(): Attribute
    {
        return Attribute::get(fn () => $this->pdf_file ? Storage::disk('public')->url($this->pdf_file) : null);
    }

    protected function shareImageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->share_image ? Storage::disk('public')->url($this->share_image) : null);
    }

    public $translatedAttributes = ['title', 'body', 'meta_title', 'meta_description'];

    public function getPageBody()
    {
        return $this->_replaceBlock();
    }

    protected function _replaceBlock()
    {
        $string = $this->replaceMedia();
        preg_match_all("/##block::([-a-zA-Z_\x7f-\xff][-a-zA-Z0-9_\x7f-\xff]*)##/", $string, $matches);
        $block = new Block;
        foreach ($matches[0] as $key => $var_name) {
            if (! isset($GLOBALS[$matches[1][$key]])) {
                $blockKey = $matches[1][$key];
                $blockData = $block->where('slug', $blockKey)->first();
                $GLOBALS[$matches[1][$key]] = ($blockData ? $blockData->content : $matches[1][$key]);
            }
            $string = str_replace($var_name, $GLOBALS[$matches[1][$key]], $string);
        }
        $string = replaceImageUrl($string);

        return $string;
    }

    protected function replaceMedia()
    {
        $publicPath = public_path('Modules/CmsPages');

        return str_replace('##media##', $publicPath, $this->body);
    }
}
