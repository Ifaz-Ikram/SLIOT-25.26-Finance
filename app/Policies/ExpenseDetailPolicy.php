<?php

namespace App\Policies;

use App\Models\ExpenseDetail;
use App\Models\Person;
use App\Models\User;

/**
 * ExpenseDetailPolicy
 *
 * Authorization rules:
 * - finance: can create/edit all records
 * - everyone: can view
 */
class ExpenseDetailPolicy
{
    /**
     * All roles can view expense details.
     */
    public function viewAny(?User $user): bool
    {
        return true;
    }

    /**
     * All roles can view a specific expense detail.
     */
    public function view(?User $user, ExpenseDetail $detail): bool
    {
        return true;
    }

    /**
     * Only finance role can create expense details.
     */
    public function create(User $user): bool
    {
        return $this->isFinance($user);
    }

    /**
     * Only finance role can update expense details.
     */
    public function update(User $user, ExpenseDetail $detail): bool
    {
        return $this->isFinance($user);
    }

    /**
     * Only finance role can delete expense details.
     */
    public function delete(User $user, ExpenseDetail $detail): bool
    {
        return $this->isFinance($user);
    }

    /**
     * Check if user has finance role.
     */
    protected function isFinance(User $user): bool
    {
        $person = $this->getPersonForUser($user);

        return $person && $person->role === 'finance';
    }

    /**
     * Get the Person model associated with a User.
     */
    protected function getPersonForUser(User $user): ?Person
    {
        return Person::where('email', $user->email)->first();
    }
}
