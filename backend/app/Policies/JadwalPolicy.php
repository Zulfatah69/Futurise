<?php

namespace App\Policies;

class JadwalPolicy extends AdminResourcePolicy
{
    protected function viewRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'program-kurasi',
            'venue-teknis',
            'publikasi',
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
