# Contributing

Include one unique `.changelog/*.md` fragment for each observable change. Use
PHP 8.5+ and [CPX](https://github.com/laravel/cpx) to run the isolated tooling;
the library itself does not gain a runtime dependency:

```sh
cpx --skip-local fast-forward/changelog add "Describe the change." --category=fixed --type=patch --no-interaction
cpx --skip-local fast-forward/changelog check --no-interaction
# Compare committed changes with the contribution base:
cpx --skip-local fast-forward/changelog check --since=origin/main --no-interaction
```

Select the category and semantic impact that describe the change. Keep published
history intact; pending notes belong in fragments rather than an `Unreleased`
section.

To prepare a fragment without installing the changelog tooling, copy the YAML
front matter structure from an existing fragment, choose its category and type,
and write the summary under a unique filename. The Changelog workflow validates
it independently from the [regression tests](README.md#regression-tests), which
do not require the changelog tooling or skill installation.

Run `composer install` to install the development tools and fetch the project
skill into `.agents/skills/fast-forward-changelog`. The committed `skills.json`
selects its GitHub source; the generated `.agents` directory stays out of Git.
This installs `llm/skills`, without adding Changelog's runtime dependencies.
Inspect the copy with `composer skills:show` and refresh compatible versions with
`composer skills:update --from=github`. Do not use the legacy Changelog skill
installer on this manager-owned copy.

The [workflow](.github/workflows/changelog.yml) follows the published `v0` channel.
It validates PR notes, maintains PR feedback and prepares one version PR on
`changelog/version`.
Review that PR's version, history and consumed fragments before merging.
After that approved version PR is merged into `main`, automatic publication
creates its version tag and GitHub Release. The workflow never merges PRs.

The Changelog package ships a compiled CLI. For the skill's optional PHP API
example, pass the autoloader from a matching Changelog source checkout with
development dependencies installed. Use a disposable target and pass
`--cwd=/absolute/project` to `check` so it validates that target.
