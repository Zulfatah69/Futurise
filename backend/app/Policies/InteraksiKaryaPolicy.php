<?php

namespace App\Policies;

class InteraksiKaryaPolicy extends AdminResourcePolicy
{
    protected function viewRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'program-kurasi',
            'publikasi',
            'registrasi-layanan',
        ];
    }

    protected function manageRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'program-kurasi',
            'publikasi',
        ];
    }
}
