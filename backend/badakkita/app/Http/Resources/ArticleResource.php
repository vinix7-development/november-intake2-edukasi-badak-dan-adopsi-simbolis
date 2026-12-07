<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ArticleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'category' => $this->category, 'title' => $this->title, 'slug' => $this->slug, 'body' => $this->body, 'thumbnail' => $this->thumbnail, 'image_source' => $this->image_source, 'published_at' => $this->published_at];
    }
}
