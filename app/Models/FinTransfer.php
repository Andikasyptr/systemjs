<?php

namespace App\Models;

use App\Models\Concerns\BranchVisible;
use Illuminate\Database\Eloquent\Model;

class FinTransfer extends Model
{
    use BranchVisible;

    protected $guarded = [];

    protected $casts = ['date' => 'date'];

    public function from() { return $this->belongsTo(FinAccount::class, 'from_account_id'); }
    public function to()   { return $this->belongsTo(FinAccount::class, 'to_account_id'); }
}