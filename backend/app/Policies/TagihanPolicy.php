<?php

namespace App\Policies;

class TagihanPolicy extends AdminResourcePolicy
{
    protected function viewRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'keuangan',
            'sekretariat',
            'industri-sponsor',
        ];
    }

    protected function manageRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'keuangan',
        ];
    }
}
