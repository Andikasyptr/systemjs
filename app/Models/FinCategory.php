<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinCategory extends Model
{
    protected $guarded = [];

    public function subs() { return $this->hasMany(FinSubcategory::class, 'category_id')->orderBy('name'); }
}