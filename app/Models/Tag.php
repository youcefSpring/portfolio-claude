<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Str;

class Tag extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'slug',
    ];

    /**
     * Get all of the projects that are assigned this tag.
     */
    public function projects(): MorphToMany
    {
        return $this->morphedByMany(Project::class, 'taggable');
    }

    /**
     * Get all of the blog posts that are assigned this tag.
     */
    public function blogPosts(): MorphToMany
    {
        return $this->morphedByMany(BlogPost::class, 'taggable');
    }

    /**
     * Get all of the publications that are assigned this tag.
     */
    public function publications(): MorphToMany
    {
        return $this->morphedByMany(Publication::class, 'taggable');
    }

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($tag) {
            if (empty($tag->slug)) {
                $tag->slug = Str::slug($tag->name);
            }
        });

        static::updating(function ($tag) {
            // A slug typed by hand wins over the generated one
            if ($tag->isDirty('name') && ! $tag->isDirty('slug')) {
                $tag->slug = Str::slug($tag->name);
            }
        });
    }

    /**
     * Scope a query to find tags by name or slug.
     */
    public function scopeByName($query, $name)
    {
        return $query->where('name', 'like', "%{$name}%")
                    ->orWhere('slug', 'like', "%{$name}%");
    }

    /**
     * Scope a query to tags attached to at least one item.
     */
    public function scopeUsed($query)
    {
        return $query->where(fn ($q) => $q->has('projects')->orHas('blogPosts')->orHas('publications'));
    }

    /**
     * Scope a query to tags attached to nothing.
     */
    public function scopeUnused($query)
    {
        return $query->doesntHave('projects')->doesntHave('blogPosts')->doesntHave('publications');
    }

    /**
     * Get all taggable models for this tag.
     */
    public function getAllTaggables()
    {
        return collect([
            'projects' => $this->projects,
            'blog_posts' => $this->blogPosts,
            'publications' => $this->publications,
        ])->filter(fn($collection) => $collection->isNotEmpty());
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}