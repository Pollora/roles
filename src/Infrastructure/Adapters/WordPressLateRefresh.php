<?php

declare(strict_types=1);

namespace Pollora\Role\Infrastructure\Adapters;

use Closure;
use WP_Roles;

/**
 * Hands a role declared after WordPress built `WP_Roles` to it, once, early on `init`.
 *
 * A theme's `functions.php` declares its roles then. One declared after
 * `wp_loaded` waits for the next load.
 */
final class WordPressLateRefresh
{
    /**
     * @var array{string, Closure}|null The hook the refresh waits on and its callback, null when none is waiting
     */
    private ?array $pending = null;

    public function __construct(private readonly WordPressRoleInjector $injector) {}

    public function __invoke(): void
    {
        if ($this->pending !== null || ! ($GLOBALS['wp_roles'] ?? null) instanceof WP_Roles) {
            return;
        }

        $hook = match (true) {
            \did_action('init') === 0 => 'init',
            \did_action('wp_loaded') === 0 => 'wp_loaded',
            default => null,
        };

        if ($hook === null) {
            return;
        }

        $refresh = function (): void {
            $this->pending = null;
            $this->injector->refresh();
        };
        $this->pending = [$hook, $refresh];
        \add_action($hook, $refresh, 0);
    }

    /**
     * Schedules again a refresh that is waiting but no longer hooked. When its moment has passed, the next declaration schedules one.
     *
     * @internal Called by Role::restoreHooks()
     */
    public function restoreHooks(): void
    {
        if ($this->pending === null || \has_action(...$this->pending) !== false) {
            return;
        }

        $this->pending = null;
        $this();
    }
}
