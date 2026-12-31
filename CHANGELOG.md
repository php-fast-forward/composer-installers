# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.6.1] - 2026-12-31

### Changed

- chore(deps): bump actions/checkout from 6 to 7 in the github-actions group

  Update dependencies: `actions/checkout`.

  ([#32](https://github.com/php-fast-forward/composer-installers/pull/32), @dependabot[bot])

- chore(deps-dev): bump composer/composer from 2.11.3 to 2.11.4 in the composer-development group

  Update dependencies: `composer/composer`.

  ([#33](https://github.com/php-fast-forward/composer-installers/pull/33), @dependabot[bot])

## [0.6.0] - 2026-12-28

### Added

- Configure Renovate to propose stable GitHub skill source updates from `skills.json` using caret constraints without a `v` prefix, preserving local sources and Dependabot ownership of other dependencies. ([#30](https://github.com/php-fast-forward/composer-installers/pull/30))

## [0.5.3] - 2026-12-28

### Changed

- Refresh the Changelog contributor skill for 0.7.1 and clarify which autoloader its PHP example requires. ([#28](https://github.com/php-fast-forward/composer-installers/pull/28))

## [0.5.2] - 2026-12-27

### Added

- Run Composer lifecycle regressions locally and in CI, including isolated ownership recovery and a smoke test of the archived consumer example. ([#23](https://github.com/php-fast-forward/composer-installers/pull/23))

## [0.5.1] - 2026-12-23

### Changed

- Group Dependabot dependency updates by ecosystem and dependency type. ([#21](https://github.com/php-fast-forward/composer-installers/pull/21))

### Fixed

- Apply managed payload file and directory type changes while preserving consumer conflicts. ([#25](https://github.com/php-fast-forward/composer-installers/pull/25), [#24](https://github.com/php-fast-forward/composer-installers/issues/24))

## [0.5.0] - 2026-10-25

### Changed

- Synchronize the bundled local skill automatically and trust Fast Forward Composer
  skill donors through `fast-forward/*`.
  Resolve Changelog contributor skills from stable `0.4.x` releases without a
  redundant skill allowlist.

  ([#18](https://github.com/php-fast-forward/composer-installers/pull/18))

### Fixed

- Preserve absolute resource-bundle target identity across install, update and removal,
  and reject target changes before old ownership can overwrite or delete new-target
  consumer files. Existing manifests without an explicit target format now stop for
  deliberate destination verification instead of guessing a destructive path.
  Preserve POSIX colon-containing relative names and reject parent traversal that
  cancels a symlink before lexical normalization can change the physical target.

  ([#17](https://github.com/php-fast-forward/composer-installers/pull/17))

## [0.4.0] - 2026-10-21

### Added

- Bundle the fast-forward-composer-installers consumer skill with executable examples, optional installation guidance and Composer discovery metadata. ([#13](https://github.com/php-fast-forward/composer-installers/pull/13))

### Changed

- Automate changelog checks, PR feedback and reviewed releases with Fast Forward Changelog, including the project agent skill. ([#11](https://github.com/php-fast-forward/composer-installers/pull/11))
- Restore the Changelog skill from its GitHub source during Composer installation instead of committing a generated copy and separate installation receipt. ([#11](https://github.com/php-fast-forward/composer-installers/pull/11))

## [0.3.0] - 2026-04-29

### Changed

- Skip consumer-owned path conflicts while continuing to materialize the rest of a resource bundle.

## [0.2.0] - 2026-04-29

### Added

- Add resource bundle install policies for manifest recovery and authoritative payload refreshes.

## [0.1.0] - 2026-04-29

### Added

- Bootstrap the `fast-forward/composer-installers` Composer plugin for Fast Forward resource bundles.


[unreleased]: https://github.com/php-fast-forward/composer-installers/compare/v0.3.0...HEAD
[0.6.1]: https://github.com/php-fast-forward/composer-installers/compare/v0.6.0...v0.6.1
[0.6.0]: https://github.com/php-fast-forward/composer-installers/compare/v0.5.3...v0.6.0
[0.5.3]: https://github.com/php-fast-forward/composer-installers/compare/v0.5.2...v0.5.3
[0.5.2]: https://github.com/php-fast-forward/composer-installers/compare/v0.5.1...v0.5.2
[0.5.1]: https://github.com/php-fast-forward/composer-installers/compare/v0.5.0...v0.5.1
[0.5.0]: https://github.com/php-fast-forward/composer-installers/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/php-fast-forward/composer-installers/compare/v0.3.0...v0.4.0
[0.3.0]: https://github.com/php-fast-forward/composer-installers/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/php-fast-forward/composer-installers/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/php-fast-forward/composer-installers/releases/tag/v0.1.0
