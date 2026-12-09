<?php

namespace App\Policies;

class BoothZonaPolicy extends AdminResourcePolicy
{
    protected function viewRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'venue-teknis',
            'industri-sponsor',
            'sekretariat',
            'program-kurasi',
        ];
    }

    protected function manageRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'venue-teknis',
        ];
    }
}
