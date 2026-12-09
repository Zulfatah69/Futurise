<?php

namespace App\Policies;

class KebutuhanTeknisBoothPolicy extends AdminResourcePolicy
{
    protected function viewRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'venue-teknis',
            'industri-sponsor',
            'program-kurasi',
            'sekretariat',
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
