<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

class ArticlePolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'editor', 'writer'], true);
    }

    public function view(User $user, Article $article): bool
    {
        return in_array($user->role, ['admin', 'editor'], true)
            || ($article->author_id === $user->id && $article->status !== 'published');
    }

    public function update(User $user, Article $article): bool
    {
        return $this->view($user, $article);
    }

    public function delete(User $user, Article $article): bool
    {
        return $this->view($user, $article);
    }
}
