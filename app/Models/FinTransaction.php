<?php

namespace App\Models;

use App\Models\Concerns\BranchVisible;
use Illuminate\Database\Eloquent\Model;

class FinTransaction extends Model
{
    use BranchVisible;

    protected $guarded = [];

    protected $casts = ['date' => 'date'];

    public function category()    { return $this->belongsTo(FinCategory::class, 'category_id'); }
    public function subcategory() { return $this->belongsTo(FinSubcategory::class, 'subcategory_id'); }
    public function account()     { return $this->belongsTo(FinAccount::class, 'account_id'); }
}