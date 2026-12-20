<?php

namespace Pterodactyl\Models;

/**
 * Artikel bantuan toko yang tampil di halaman panduan pelanggan.
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string $category
 * @property string $body
 * @property bool $active
 * @property int $views
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class StoreKnowledgeArticle extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'store_knowledge_articles';

    /**
     * Fields that are mass assignable.
     */
    protected $fillable = [
        'title',
        'slug',
        'category',
        'body',
        'active',
        'views',
        'created_at',
        'updated_at',
    ];

    /**
     * Cast values to correct type.
     */
    protected $casts = [
        'title' => 'string',
        'slug' => 'string',
        'category' => 'string',
        'active' => 'boolean',
        'views' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Artikel dikenali lewat slug yang ramah tautan.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
