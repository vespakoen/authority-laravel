# Authority for Laravel 13

A small rule engine for Laravel policies. Requires PHP 8.3+. The auto-discovered service provider gives each Laravel request or queue job its own Authority instance. Pass the actor to every decision, including checks made on behalf of another user.

## Install from a local checkout

Clone this repository alongside your application as `authority-laravel`, then run these commands from the application.

```sh
composer config repositories.authority path ../authority-laravel
composer require vespakoen/authority-laravel:@dev
```

## Register rules

In your application's service provider, register a resolving callback before any policy is resolved. Laravel runs it when it constructs a fresh scoped instance. Keep callbacks independent of the current request.

```php
use App\Models\Note;
use App\Models\User;
use Vespakoen\Authority\Authority;

public function register(): void
{
    $this->app->resolving(Authority::class, static function (Authority $rules) {
        $rules->alias('modify', ['update', 'delete'])
            ->allow('create', Note::class, fn (User $u) => $u->is_writer)
            ->allow('modify', Note::class, fn (User $u, Note $n) => $u->id === $n->author_id)
            ->deny('delete', Note::class, fn (User $u, Note $n) => $n->locked);
    });
}
```

Inject Authority into a conventional policy. Laravel Gate, route middleware, Blade and Epi can then use that policy normally.

```php
final class NotePolicy
{
    public function __construct(private Authority $rules) {}

    public function create(User $user): bool
    {
        return $this->rules->can($user, 'create', Note::class);
    }

    public function update(User $user, Note $note): bool
    {
        return $this->rules->can($user, 'update', $note);
    }

    public function delete(User $user, Note $note): bool
    {
        return $this->rules->can($user, 'delete', $note);
    }
}
```

## Decision rules

- Guests and unmatched actions are denied. A policy can explicitly allow public reads with a nullable user argument.
- A matching deny wins regardless of registration order. A false condition skips the rule. Otherwise at least one allow must match.
- Resource matching uses the exact class or resource string. The reserved target `all` matches every resource. Aliases expand one level. Ask about concrete actions.
- Conditions receive the actor and original subject. Use a class name for create, a record for update and delete. Use compatible parameter types if a rule covers both. Exceptions propagate.
- The application provides roles and ownership. Limit database queries separately for tenant or record visibility. Avoid capturing a scoped Authority in a singleton.

## Migration from the Laravel 3 bundle

This is a breaking rewrite. Replace static initialization, reset and as_user with a scoped binding and explicit actors. Replace action_alias with alias. Conditions now take the actor first. Review any rules that relied on the last matching rule winning. A conditional denial can no longer grant an otherwise missing permission.

The package installs no schema, credentials or seed users. Keep existing application-owned tables and models. For local development run `composer install` and `composer test` here.

The original bundle credited Matthew Machuga's Authority and Ryan Bates' CanCan. See the [original implementation](https://github.com/vespakoen/authority-laravel/tree/ea8a9d48174cae4437220f0ea744de576ce55f02) for its history.
