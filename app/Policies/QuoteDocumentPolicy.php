<?php

namespace App\Policies;

use App\Models\QuoteDocument;
use App\Models\User;

class QuoteDocumentPolicy
{
    public function view(User $user, QuoteDocument $document): bool
    {
        return $user->can('view', $document->quote);
    }
}
