<?php

namespace App\Policies;

class MitraPolicy extends AdminResourcePolicy
{
    protected function viewRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'industri-sponsor',
            'publikasi',
            'sekretariat',
            'venue-teknis',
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
