<?php

namespace App\Policies;

use App\Models\Pembayaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PembayaranPolicy extends AdminResourcePolicy
{
    protected function viewRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'keuangan',
            'sekretariat',
            'industri-sponsor',
        ];
    }

    protected function manageRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'keuangan',
        ];
    }

    public function delete(User $user, Model $record): bool
    {
        if ($record instanceof Pembayaran && $record->status === 'terverifikasi') {
            return false;
        }

        return parent::delete($user, $record);
    }
}
