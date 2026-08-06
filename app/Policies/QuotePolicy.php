<?php

namespace App\Policies;

use App\Enums\Access\PermissionName;
use App\Enums\Quotes\QuoteStatus;
use App\Models\Quote;
use App\Models\User;

class QuotePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(PermissionName::ViewQuotes->value);
    }

    public function view(User $user, Quote $quote): bool
    {
        return $user->can(PermissionName::ViewQuotes->value);
    }

    public function create(User $user): bool
    {
        return $user->can(PermissionName::CreateQuotes->value);
    }

    public function update(User $user, Quote $quote): bool
    {
        return $user->can(PermissionName::UpdateQuotes->value)
            && $quote->status === QuoteStatus::Draft;
    }

    public function changeStatus(User $user, Quote $quote): bool
    {
        return $user->can(PermissionName::ChangeQuoteStatus->value)
            && ! in_array($quote->status, [
                QuoteStatus::Converted,
                QuoteStatus::Dismissed,
            ], true);
    }

    public function convert(User $user, Quote $quote): bool
    {
        return $user->can(PermissionName::ConvertQuotes->value)
            && in_array($quote->status, [
                QuoteStatus::Draft,
                QuoteStatus::Sent,
                QuoteStatus::Converted,
            ], true);
    }

    public function generateDocument(User $user, Quote $quote): bool
    {
        return $user->can(PermissionName::GenerateQuoteDocuments->value)
            && $this->view($user, $quote);
    }
}
