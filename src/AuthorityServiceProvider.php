<?php

declare(strict_types=1);

namespace Vespakoen\Authority;

use Illuminate\Support\ServiceProvider;

final class AuthorityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Authority::class, static fn () => new Authority());
    }
}
