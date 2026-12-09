<?php

namespace App\Policies;

use App\Models\Penilaian;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PenilaianPolicy extends AdminResourcePolicy
{
    protected function viewRoles(): array
    {
        return [
            'super-admin',
            'ketua-pelaksana',
            'program-kurasi',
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

    public function update(User $user, Model $record): bool
    {
        if ($record instanceof Penilaian && $record->status === 'final') {
            return false;
        }

        return parent::update($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        if ($record instanceof Penilaian && $record->status === 'final') {
            return false;
        }

        return parent::delete($user, $record);
    }
}
