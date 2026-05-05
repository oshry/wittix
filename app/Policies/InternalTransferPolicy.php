<?php

namespace App\Policies;

use Illuminate\Contracts\Auth\Authenticatable;

class InternalTransferPolicy
{
    public function viewAny(?Authenticatable $user = null): bool
    {
        return true;
    }

    public function view(?Authenticatable $user = null): bool
    {
        return true;
    }

    public function create(?Authenticatable $user = null): bool
    {
        return true;
    }

    public function execute(?Authenticatable $user = null): bool
    {
        return true;
    }

    public function reject(?Authenticatable $user = null): bool
    {
        return true;
    }
}
