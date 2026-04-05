<?php

namespace App\Policies;

use App\Models\Contact;
use App\Models\Expense;
use App\Models\User;

/**
 * ExpensePolicy
 *
 * Authorization rules:
 * - finance: can create/edit all records
 * - chair/vice_chair/teachers: can approve over-budget expenses
 * - everyone: can view
 */
class ExpensePolicy
{
    /**
     * All roles can view expenses.
     */
    public function viewAny(?User $user): bool
    {
        return true;
    }

    /**
     * All roles can view a specific expense.
     */
    public function view(?User $user, Expense $expense): bool
    {
        return true;
    }

    /**
     * Only finance role can create expenses.
     */
    public function create(User $user): bool
    {
        return $this->isFinance($user);
    }

    /**
     * Only finance role can update expenses.
     */
    public function update(User $user, Expense $expense): bool
    {
        return $this->isFinance($user);
    }

    /**
     * Only finance role can delete expenses.
     */
    public function delete(User $user, Expense $expense): bool
    {
        return $this->isFinance($user);
    }

    /**
     * Chair, vice chair, and teachers can approve expenses.
     * Finance cannot approve (separation of duties).
     */
    public function approve(User $user, Expense $expense): bool
    {
        return $this->canApprove($user);
    }

    /**
     * Check if user has finance role.
     */
    protected function isFinance(User $user): bool
    {
        $contact = $this->getContactForUser($user);

        return $contact && $contact->role === 'finance';
    }

    /**
     * Check if user can approve (chair, vice_chair, teacher).
     */
    protected function canApprove(User $user): bool
    {
        $contact = $this->getContactForUser($user);

        return $contact && in_array($contact->role, ['chair', 'vice_chair', 'teacher']);
    }

    /**
     * Get the Contact model associated with a User.
     * Links users to contacts via email match.
     */
    protected function getContactForUser(User $user): ?Contact
    {
        return Contact::where('email', $user->email)->first();
    }
}
