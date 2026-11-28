<?php

namespace App\Policies;

use App\Models\Guide;
use App\Models\User;

class GuidePolicy
{
    // Verifica se o utilizador pode visualizar a listagem de guias no painel de administração
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isEditor();
    }

    // Verifica se o utilizador pode visualizar o guia (rascunhos só são visíveis pelo autor ou admin)
    public function view(?User $user, Guide $guide): bool
    {
        if ($guide->status === 'published') {
            return true;
        }

        // Rascunhos só podem ser visualizados pelo autor ou pelo administrador
        if (! $user) {
            return false;
        }

        return $user->isAdmin() || $user->id === $guide->author_id;
    }

    // Verifica se o utilizador tem permissão para criar novos guias
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isEditor();
    }

    // Verifica se o utilizador pode editar o guia (admin pode tudo, editor apenas os seus próprios)
    public function update(User $user, Guide $guide): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isEditor() && $user->id === $guide->author_id;
    }

    // Verifica se o utilizador pode eliminar o guia (admin pode tudo, editor apenas os seus próprios)
    public function delete(User $user, Guide $guide): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isEditor() && $user->id === $guide->author_id;
    }
}
