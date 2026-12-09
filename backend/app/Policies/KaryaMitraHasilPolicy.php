<?php

namespace App\Policies;

class KaryaMitraHasilPolicy extends AdminResourcePolicy
{
    protected function viewRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'industri-sponsor',
            'program-kurasi',
            'publikasi',
            'sekretariat',
        ];
    }

    protected function manageRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'industri-sponsor',
            'program-kurasi',
        ];
    }
}
