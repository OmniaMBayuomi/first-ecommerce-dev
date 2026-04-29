<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_active'
    ];
    public function products()
    {
        return $this->hasMany(Product::class);
    }

    // Accessors for easier language access
    public function getNameEnAttribute()
    {
        return $this->name['en'] ?? '';
    }

    public function getNameArAttribute()
    {
        return $this->name['ar'] ?? '';
    }

    public function getDescriptionEnAttribute()
    {
        return $this->description['en'] ?? '';
    }

    public function getDescriptionArAttribute()
    {
        return $this->description['ar'] ?? '';
    }

    // Helper method to get name in current locale
    public function getLocalizedNameAttribute()
    {
        $locale = app()->getLocale(); // 'en' or 'ar'
        return $this->name[$locale] ?? $this->name['en'] ?? '';
    }

    public function getLocalizedDescriptionAttribute()
    {
        $locale = app()->getLocale();
        return $this->description[$locale] ?? $this->description['en'] ?? '';
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeBySlug($query, $slug)
    {
        return $query->where('slug', $slug);
    }

}
