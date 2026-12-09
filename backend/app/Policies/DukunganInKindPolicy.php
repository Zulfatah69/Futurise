<?php

namespace App\Policies;

class DukunganInKindPolicy extends AdminResourcePolicy
{
    protected function viewRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'keuangan',
            'industri-sponsor',
            'sekretariat',
        ];
    }

    protected function manageRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'keuangan',
            'industri-sponsor',
        ];
    }
}
