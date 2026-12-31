# Changelog

All notable changes to `pollora/roles` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.2.5] - 2026-12-31

### Changed

- `pollora/discovery` 0.4 is accepted next to the 0.1 to 0.3 lines and 1.x. Its only break is the cache manager, which this package does not use: nothing to do on a project.

## [0.2.4] - 2026-12-07

### Added

- `Role::restoreHooks()` hooks the facade into WordPress again after something put WordPress's hooks back to an earlier state, such as a test suite between two tests. The facade hooks itself once per process, so those hooks did not come back. Declarations are kept and nothing is hooked twice. Nothing changes unless you call it.

### Changed

- Development only, nothing to do on a project: require the Patchwork commit that fixes directory iteration (antecedent/patchwork#235) until it is released, so a mutation score is not computed from broken test runs.

## [0.2.3] - 2026-11-26

### Fixed

- Roles injected into `WP_Roles` keep every key and every value of the stored entry: keys another plugin added, capability values such as `1`, and the original values Pollora restores. WordPress saves the whole array on the next `add_cap()` or `remove_cap()`, so rebuilding the entries could lose data. `WordPressRoleStore::storedRoles()` returns the option without dropping any entry. This regression was never released
- A capability the code grants and the role already stores as `1` (or another non-empty value) is left as it is. It was recorded as a Pollora grant, so removing the grant from the code removed the capability the database had

## [0.2.2] - 2026-11-23

### Added

- An integration suite (`tests/Integration`, `composer test:integration`) that runs the package against the `WP_Roles`, capabilities, options and users of a real WordPress. It is kept out of the default test run and out of the Composer archive.

### Changed
- Accepts `pollora/discovery` ^0.3 (`^0.1 || ^0.2 || ^0.3 || ^1.0`)

## [0.2.1] - 2026-11-19

### Changed

- Accepts `pollora/discovery` 0.2 (`^0.1 || ^0.2 || ^1.0`)

## [0.2.0] - 2026-10-16

### Added

- Roles and capabilities can be declared with a fluent API besides the attributes: `Role::make('slug', 'Label')`, `Role::modify('slug')` and `Role::capabilitySet()`, with `inherits()`, `grants()`, `without()`, `grantsPostType()`, `grantsTaxonomy()`, `allowSensitive()` and `textDomain()`. They carry the names of the attributes and of their arguments
- `RoleDeclarer`, the calls behind `Role` that a framework can bind to its own facade, and `WordPressLateRefresh`, which hands a role declared late to WordPress
- `Role::manager()`, `Role::useLogger()` and `Role::reset()` to wire it to WordPress without Laravel; the declarations are checked and handed to `WP_Roles` lazily, and a role declared later reaches WordPress on `init`
- `RoleDeclaration`, what attributes and the fluent API both fill, and `RoleDefinitionBuilder::assemble()`, which checks it: one code for both, so a mistake is refused with the same reason. A parity test keeps the two in step
- `RoleRegistry::declare()` and `RoleRegistry::refusals()`, with an optional `RoleDefinitionBuilder` as third argument of the constructor (existing wiring is unchanged)

### Changed

- `declaringClass` of a definition declared with the fluent API is the call (`Role::make('slug') at file:line`), not a class; its type is `string`

## [0.1.0] - 2026-10-15

### Added

- The roles classes of the Pollora framework as a package of their own, class names unchanged: `RoleDefinitionBuilder`, `RoleRegistry`, `RoleCompiler`, `PostTypeCapabilityMap`, the capability readers, the WordPress adapters (the stored roles, `WP_Roles` injection, label translation, the users who carry a role) and `RoleDiscovery`
- The ports that bind them to WordPress: `RoleStoreInterface` and `RoleUsageInterface`
- It runs without Laravel: its classes reach for nothing in Illuminate, which an architecture test keeps. The Laravel authorization bridge, the `role` middleware, the `@role` directive, the `pollora:roles:*` commands and the `pollora:doctor` check stay in the framework
