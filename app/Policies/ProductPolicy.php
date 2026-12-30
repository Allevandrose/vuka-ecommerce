<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isAdmin() || $actor->isVendor();
    }

    public function view(User $actor, Product $product): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        if ($actor->isVendor()) {
            return $product->source_id === $actor->id;
        }

        return $product->status === 'active' && $product->published_at !== null;
    }

    public function create(User $actor): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        if ($actor->isVendor()) {
            return $actor->canCreateProduct();
        }

        return false;
    }

    public function update(User $actor, Product $product): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        if ($actor->isVendor() && $product->source_id === $actor->id) {
            return in_array($product->status, ['draft', 'pending_review', 'rejected'], true);
        }

        return false;
    }

    public function delete(User $actor, Product $product): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        return $actor->isVendor() && $product->source_id === $actor->id;
    }

    public function approve(User $actor, Product $product): bool
    {
        return $actor->isAdmin() && $product->status === 'pending_review';
    }

    public function reject(User $actor, Product $product): bool
    {
        return $actor->isAdmin() && $product->status === 'pending_review';
    }

    public function disable(User $actor, Product $product): bool
    {
        return $actor->isAdmin() && $product->status === 'active';
    }

    public function enable(User $actor, Product $product): bool
    {
        return $actor->isAdmin();
    }

    public function toggleFeatured(User $actor, Product $product): bool
    {
        return $actor->isAdmin();
    }

    public function archive(User $actor, Product $product): bool
    {
        return $actor->isAdmin();
    }

    public function bulkApprove(User $actor): bool
    {
        return $actor->isAdmin();
    }
}
