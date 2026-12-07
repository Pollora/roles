<?php

declare(strict_types=1);

use Brain\Monkey\Functions;
use Pollora\Role\Role;
use Pollora\Role\Tests\Fixtures\HookTable;

require_once dirname(__DIR__).'/Fixtures/wordpress-roles.php';

const WIRING = [
    'gettext_with_context_default' => [[10, 3]],
    'init' => [[PHP_INT_MAX, 1]],
    'wp_roles_init' => [[1, 1]],
];

beforeEach(function (): void {
    Role::reset();
    unset($GLOBALS['wp_roles']);
    $this->table = HookTable::install();
    $this->fired = [];
    Functions\when('did_action')->alias(fn (string $hook): int => $this->fired[$hook] ?? 0);
    Functions\when('wp_get_current_user')->justReturn(null);
});

afterEach(function (): void {
    Role::reset();
    unset($GLOBALS['wp_roles']);
});

it('hooks the facade again, with the roles already declared', function (): void {
    Role::make('steward', 'Steward')->grants('read');
    $this->table->wipe();

    Role::restoreHooks();

    $wpRoles = new WP_Roles;
    $this->table->fire('wp_roles_init', $wpRoles);

    expect($this->table->shape())->toBe(WIRING)
        ->and($wpRoles->role_names)->toBe(['steward' => 'Steward']);
});

it('adds nothing twice when the hooks are still there', function (): void {
    Role::manager();

    Role::restoreHooks();
    Role::restoreHooks();

    expect($this->table->shape())->toBe(WIRING);
});

it('hooks nothing when the facade was never used, or was reset', function (): void {
    Role::restoreHooks();

    expect($this->table->hooks)->toBe([]);

    Role::manager();
    Role::reset();
    $this->table->wipe();
    Role::restoreHooks();

    expect($this->table->hooks)->toBe([]);
});

it('puts back the refresh of a role declared late, and still only once', function (): void {
    $GLOBALS['wp_roles'] = new WP_Roles;
    Role::make('steward', 'Steward');
    $this->table->wipe();

    Role::restoreHooks();
    Role::restoreHooks();
    Role::make('usher', 'Usher');

    expect($this->table->shape()['init'])->toBe([[PHP_INT_MAX, 1], [0, 1]]);

    $this->table->fire('init');

    expect($GLOBALS['wp_roles']->role_names)->toBe(['steward' => 'Steward', 'usher' => 'Usher']);
});

it('lets the next declaration schedule the refresh when the moment for the lost one has passed', function (): void {
    $GLOBALS['wp_roles'] = new WP_Roles;
    Role::make('steward', 'Steward');
    $this->table->wipe();
    $this->fired = ['init' => 1, 'wp_loaded' => 1];

    Role::restoreHooks();

    expect($this->table->shape())->toBe(WIRING);

    $this->fired = [];
    Role::make('usher', 'Usher');

    expect($this->table->shape()['init'])->toBe([[PHP_INT_MAX, 1], [0, 1]]);
});

it('has no refresh to put back once it has run', function (): void {
    $GLOBALS['wp_roles'] = new WP_Roles;
    Role::make('steward', 'Steward');
    $this->table->fire('init');
    $this->table->wipe();

    Role::restoreHooks();

    expect($this->table->shape())->toBe(WIRING);
});
