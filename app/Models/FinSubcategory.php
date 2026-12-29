<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinSubcategory extends Model
{
    protected $guarded = [];

    public function category() { return $this->belongsTo(FinCategory::class, 'category_id'); }
}