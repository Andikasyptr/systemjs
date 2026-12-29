<?php

namespace App\Models\Concerns;

trait BranchVisible
{
    // Owner cabang hanya melihat cabangnya; owner utama melihat semua
    public function scopeVisible($query)
    {
        $scope = auth()->user()->branchScope();

        return $scope === null ? $query : $query->where('branch_id', $scope);
    }

    public function authorizeVisible(): void
    {
        $scope = auth()->user()->branchScope();

        abort_if($scope !== null && (int) $this->branch_id !== $scope, 403);
    }
}