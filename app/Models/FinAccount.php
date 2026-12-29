<?php

namespace App\Models;

use App\Models\Concerns\BranchVisible;
use Illuminate\Database\Eloquent\Model;

class FinAccount extends Model
{
    use BranchVisible;

    protected $guarded = [];

    public function branch() { return $this->belongsTo(Branch::class); }
}