<?php

declare(strict_types=1);

namespace Vespakoen\Authority;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use InvalidArgumentException;

final class Authority
{
    /** @var array<string, list<string>> */
    private array $groups = [];

    /** @var list<array{bool, string, string, ?Closure}> */
    private array $rules = [];

    /** @param list<string> $actions */
    public function alias(string $name, array $actions): self
    {
        if ($name === '' || !$actions || isset($this->groups[$name])) {
            throw new InvalidArgumentException('Use a unique alias with at least one action.');
        }
        foreach ($actions as $action) {
            if (!is_string($action) || $action === '' || $action === $name) {
                throw new InvalidArgumentException('An alias must contain concrete action names.');
            }
        }
        $this->groups[$name] = array_values($actions);

        return $this;
    }

    public function allow(string $action, string $resource, ?Closure $when = null): self
    {
        $this->rules[] = [true, $action, $resource, $when];

        return $this;
    }

    public function deny(string $action, string $resource, ?Closure $when = null): self
    {
        $this->rules[] = [false, $action, $resource, $when];

        return $this;
    }

    /** Pass a class name for a collection decision, or the actual record for an instance decision. */
    public function can(?Authenticatable $actor, string $action, object|string $subject): bool
    {
        if ($actor === null || $action === '' || $subject === '') {
            return false;
        }

        $resource = is_object($subject) ? $subject::class : $subject;
        $allowed = false;
        foreach ($this->rules as [$grant, $name, $target, $when]) {
            if ($target !== 'all' && $target !== $resource) {
                continue;
            }
            if ($name !== $action && !in_array($action, $this->groups[$name] ?? [], true)) {
                continue;
            }
            if ($when !== null && !$when($actor, $subject)) {
                continue;
            }
            if (!$grant) {
                return false;
            }
            $allowed = true;
        }

        return $allowed;
    }

    public function cannot(?Authenticatable $actor, string $action, object|string $subject): bool
    {
        return !$this->can($actor, $action, $subject);
    }
}
