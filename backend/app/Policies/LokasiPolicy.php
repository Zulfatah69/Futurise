<?php

namespace App\Policies;

class LokasiPolicy extends AdminResourcePolicy
{
    protected function viewRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'venue-teknis',
            'program-kurasi',
            'sekretariat',
            'publikasi',
        ];
    }

    protected function manageRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'venue-teknis',
            'program-kurasi',
        ];
    }
}
