<?php

namespace App\Policies;

class KunjunganPolicy extends AdminResourcePolicy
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
