<?php

namespace App\Policies;

use App\Models\Loan;
use App\Models\User;

class LoanPolicy
{
    /** Admin dan Staff melihat semua peminjaman; User hanya miliknya. */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Loan $loan): bool
    {
        return $user->isAdmin() || $user->isStaff() || $loan->borrower_id === $user->id;
    }

    /** Admin dan Staff bisa mencatat peminjaman. */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    /** Admin dan Staff memproses pengembalian. */
    public function returnLoan(User $user, Loan $loan): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }
}
