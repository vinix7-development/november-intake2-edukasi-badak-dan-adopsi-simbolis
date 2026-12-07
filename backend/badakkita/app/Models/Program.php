<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['protection_efforts' => 'array'];
    }

    public function stages(): HasMany
    {
        return $this->hasMany(ProgramStage::class)->orderBy('order');
    }

    public function fieldNotes(): HasMany
    {
        return $this->hasMany(FieldNote::class);
    }
}
