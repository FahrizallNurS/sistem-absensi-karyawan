<?php

namespace App\Actions\Employees;

use App\Services\Employees\EmployeeRegistrationDraft;
use InvalidArgumentException;

final class FinalizeEmployeeRegistration
{
    public function __construct(private readonly EmployeeRegistrationDraft $drafts)
    {
    }

    public function handle(string $draftId, array $validatedInput): void
    {
        foreach (['biodata', 'documents', 'account'] as $section) {
            if (! isset($validatedInput[$section]) || ! is_array($validatedInput[$section])) {
                throw new InvalidArgumentException('Data pendaftaran tidak lengkap.');
            }
        }

        // Simulasi: belum ada INSERT database atau komunikasi ke perangkat.
        $this->drafts->delete($draftId);
    }
}
