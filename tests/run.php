<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Authenticatable;
use Vespakoen\Authority\Authority;
use Vespakoen\Authority\AuthorityServiceProvider;

require __DIR__.'/../vendor/autoload.php';

final class Actor implements Authenticatable
{
    public function __construct(public int $id, public string $role) {}
    public function getAuthIdentifierName() { return 'id'; }
    public function getAuthIdentifier() { return $this->id; }
    public function getAuthPasswordName() { return 'password'; }
    public function getAuthPassword() { return ''; }
    public function getRememberToken() { return null; }
    public function setRememberToken($value) {}
    public function getRememberTokenName() { return ''; }
}

final readonly class Note
{
    public function __construct(public int $owner, public bool $locked = false) {}
}

function check(bool $result, string $message): void
{
    if (!$result) {
        throw new RuntimeException($message);
    }
}

$app = new Container();
(new AuthorityServiceProvider($app))->register();
$rules = $app->make(Authority::class);
check($rules === $app->make(Authority::class), 'one instance per scope');

$ada = new Actor(1, 'author');
$leo = new Actor(2, 'editor');
$note = new Note(1);
$other = new Note(2);
check($rules->cannot($ada, 'read', $note), 'deny by default');
$rules->alias('manage', ['create', 'update', 'delete'])
    ->alias('modify', ['update', 'delete'])
    ->deny('delete', Note::class, fn (Actor $user, Note $n) => $n->locked)
    ->allow('manage', 'all', fn (Actor $user) => $user->role === 'editor')
    ->allow('modify', Note::class, fn (Actor $user, Note $n) => $user->id === $n->owner);

check($rules->can($leo, 'create', Note::class), 'class decision');
check($rules->cannot($ada, 'create', Note::class), 'no role leakage');
check($rules->can($ada, 'update', $note), 'owner');
check($rules->cannot($ada, 'delete', $other), 'false deny condition never grants');
check($rules->can($leo, 'delete', $note), 'editor');
check($rules->cannot($leo, 'delete', new Note(1, true)), 'deny overrides later grants');
check($rules->cannot($ada, 'update', new stdClass()), 'different resource');
check($rules->cannot(null, 'update', $note), 'guest');
$rules->allow('read', Note::class)->deny('read', 'all');
check($rules->cannot($leo, 'read', $note), 'unconditional denial');
$app->forgetScopedInstances();
$fresh = $app->make(Authority::class);
check($fresh !== $rules && $fresh->cannot($leo, 'delete', $note), 'worker scope isolation');
echo "Authority checks passed.\n";
