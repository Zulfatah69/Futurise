<?php

namespace App\Policies;

class SponsorPolicy extends AdminResourcePolicy
{
    protected function viewRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'industri-sponsor',
            'publikasi',
            'keuangan',
            'sekretariat',
        ];
    }

    protected function manageRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'industri-sponsor',
        ];
    }
}
