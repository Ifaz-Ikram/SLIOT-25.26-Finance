<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\Person;
use App\Models\User;

/**
 * PaymentPolicy
 *
 * Authorization rules:
 * - finance: can create/edit all payment records
 * - everyone: can view payments and exports
 */
class PaymentPolicy
{
    /**
     * All roles can view payments.
     */
    public function viewAny(?User $user): bool
    {
        return true;
    }

    /**
     * All roles can view a specific payment.
     */
    public function view(?User $user, Payment $payment): bool
    {
        return true;
    }

    /**
     * Only finance role can create payments.
     */
    public function create(User $user): bool
    {
        return $this->isFinance($user);
    }

    /**
     * Only finance role can update payments.
     */
    public function update(User $user, Payment $payment): bool
    {
        return $this->isFinance($user);
    }

    /**
     * Only finance role can delete payments.
     */
    public function delete(User $user, Payment $payment): bool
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
