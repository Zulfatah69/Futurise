<?php

namespace App\Policies;

class PengunjungPolicy extends AdminResourcePolicy
{
    protected function viewRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'registrasi-layanan',
            'sekretariat',
        ];
    }

    protected function manageRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'registrasi-layanan',
        ];
    }
}
