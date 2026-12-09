<?php

namespace App\Policies;

class JuriPolicy extends AdminResourcePolicy
{
    protected function viewRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'program-kurasi',
            'sekretariat',
        ];
    }

    protected function manageRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'program-kurasi',
        ];
    }
}
