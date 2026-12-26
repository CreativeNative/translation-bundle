# Engineering standards

The common base of every repository that installs the dev-kit: applications and the packages
they share. This file is a **copy from the kit** (recorded in `.claude/dev-kit.lock.json`):
change it in the kit, never here. A repository may be stricter than this file, never laxer; where
it has to deviate, the deviation is written down with its reason (see "Exceptions").

`node sync.mjs check` in the kit reports every point below that it can read from a repository's
files. What it cannot read is marked *(by review)*.

## 1. Two kinds of repository

| | Application (`"kind": "app"`, the default) | Package (`"kind": "package"`) |
|---|---|---|
| What it is | a deployed project with its own containers and database | a library or bundle other repositories require |
| Lock file | committed | none: it is resolved fresh on every install, so CI tests more than one set of versions |
| The kit installs | the QA base, this file, the guard hooks, the shared working rules, the helper scripts | the QA base and this file |
| PHPStan | base tier, a baseline is allowed | base tier and package tier, no baseline |
| Released by | a deploy | a tag, after `release-check` is green in every consumer |

The kind is one line in the repository's `.claude/dev-kit.json`.

## 2. PHP and dependencies

- PHP: the floor of a package is the lowest PHP any consumer runs; an application pins its
  platform version in `composer.json` (`config.platform.php`).
- Every PHP file starts with `declare(strict_types=1);`.
- `config.sort-packages` is on.
- **A release must be 7 days old before a package manager resolves it:**
  `config.policy.cooldown.period: "7 days"` in `composer.json`, `min-release-age` for npm, exact
  pins for pip. It is never bypassed on one's own decision. A security release that is needed
  sooner is taken on the owner's word, for that one package.
- **An application exempts the owner's own packages from the cooldown** (decided 2026-12-26):
  `"ignore": {"<own vendor>/*": "<reason>"}` next to the period. The seven days work because
  other users notice a bad release in that time; nobody else uses these packages, and a
  version of them exists only when the owner tagged it after `release-check` was green in every
  consumer. The exemption covers the named packages, not what they require. Nothing else is
  exempted, and `check` reports an entry without a vendor or without a reason. What is left is
  a taken-over account at the code host or the package registry: two-factor sign-in on both.
- **A package keeps the cooldown although it has no lockfile** (decided 2026-12-26). While a
  security release one of its dependencies needs is younger than seven days, a fresh
  `composer update` there fails and the package's CI is red. That is accepted: it holds up work
  on the package for a few days, no application and no server.
- A dependency is added for a reason that is written in the commit message. Development tools
  live in `require-dev`.

## 3. Composer scripts: the same names everywhere

| Script | Meaning |
|---|---|
| `gate` | the full check, read-only. What CI runs and what is run before a commit is pushed |
| `code-health` | the same steps with the style fixer; it rewrites files |
| `cs-check` · `cs-fix` | coding standard, check only · fix |
| `stan` | PHPStan, the whole repository |
| `test` | PHPUnit **with** coverage |
| `test-fast` | PHPUnit without coverage |

An application adds, under these names where it has the thing: `stan-file -- <files>`,
`cs-check-file -- <files>`, `test-unit`, `test-integration`, `test-db`, `lint-twig`,
`lint-container`, `doctrine-migrate`, `doctrine-validate`, `routes`, `show-log`.

A repository that calls one of these differently renames it. Tooling does not learn a second
name. A gate is judged by its **exit code**, never through a pipe.

An entry script (a runner, a deploy step, anything that pulls, sends, crawls or commits) reads
its arguments before its first step: `--help` and an unknown argument print the usage and start
nothing, and a test says so. Whether code still loads is what the tests show; a job is never
started to find out.

## 4. Coding standard

- One rule set for all: `.dev-kit/php-cs-fixer.rules.php` (PSR-12 and the Symfony set, plus the
  rules listed there). The repository's `.php-cs-fixer.dist.php` holds only the finder, the
  cache file and `...require __DIR__ . '/.dev-kit/php-cs-fixer.rules.php'`.
- A repository may **add** rules after the shared ones, each with a one-line reason next to it
  (for example `native_function_invocation` in a library, for speed in a hot path). It does not
  switch a shared rule off.
- Code, comments, commit messages and developer documentation are in English.
- A comment says why the code is as it is, or what would break without it. It does not repeat
  the code and it does not tell the story of a change; that is the commit message's job.

## 5. Static analysis

- **Base tier, everywhere:** `.dev-kit/phpstan.base.neon`, included first in the repository's
  PHPStan file: level `max` and the strict rules.
- **Package tier, for packages and for every new repository:** additionally
  `.dev-kit/phpstan.package.neon`: every override is marked `#[\Override]`, callables are
  typed, no return type is wider than what is returned, an unmatched ignore is an error.
- Required packages: `phpstan/phpstan`, `phpstan/extension-installer`,
  `phpstan/phpstan-strict-rules`, `phpstan/phpstan-deprecation-rules`,
  `phpstan/phpstan-phpunit`; with Symfony or Doctrine also `phpstan/phpstan-symfony` and
  `phpstan/phpstan-doctrine`.
- Tests are analysed like source code (`paths` holds `src` and `tests`).
- An `ignoreErrors` entry carries a comment that says why the finding is not a defect and what
  would end the ignore. It names the message and, where it can, the identifier and the path.
- A baseline exists only in an application that had findings before it reached the level. It
  is generated, never edited by hand, and only ever gets shorter.
- A deprecation in a dependency is resolved when the lowest supported version of that
  dependency has the replacement. Until then it is ignored with exactly that sentence.

## 6. Tests

- PHPUnit 12.5 or newer. The configuration fails on everything a run can report:
  `failOnDeprecation`, `failOnNotice`, `failOnWarning`, `failOnRisky` and
  `beStrictAboutOutputDuringTests`, all `true`.
- A test class names what it covers (`#[CoversClass]`); the source directory is set in
  `<source>` so coverage means the repository's own code.
- **A selection that runs no test is red**, not green. A filter or a group that matches
  nothing has usually been mistyped.
- What other code spells out is pinned by a test: field names, option names, service ids,
  configuration keys, message formats. Changing one of them is a breaking change, and the test
  is what says so *(by review)*.
- A test does not write into the repository. A kernel booted in a test gets its project,
  cache and log directories outside the working tree.
- A package tests itself the way an application meets it: one test boots a kernel with the
  framework and the package only *(by review)*.
- A package's own tests can stay green while a consumer breaks (a class made `final` that an
  application extends). That is what `release-check` is for; the package's CI cannot see it.
- **An application names its tests for a package by a filter** (decided 2026-12-26):
  `releaseCheck.tests` in `.claude/dev-kit.json` holds the `--filter` pattern, not a PHPUnit
  group. No test file carries a marker, and a new test whose name fits is in by itself. A test
  for the package whose name does not fit is missing without a sound: when one is added, look
  at the pattern. A new feature or a break runs the consumer's whole gate anyway (section 7).

## 7. Releasing a package

1. `composer gate` is green in the package.
2. `node release-check.mjs <vendor/package>` in the kit is green in **every** consumer: the
   package's own tests and PHPStan with fresh dependencies on the consumer's PHP, the candidate
   installed into a copy of the consumer, the consumer's full PHPStan and its tests for the
   package. A new feature or a break also runs the consumer's whole gate (`--stage 3`).
   The same run reads the package against its own promises: it uses only what it requires
   (`require`), its public API is unchanged since the last tag unless the release is a new
   major (`api`), and its tests pass on the lowest versions its constraints admit (`lowest`).
3. `CHANGELOG.md` has the entry ([Keep a Changelog](https://keepachangelog.com/en/1.1.0/));
   the version follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html). A breaking
   change has its migration steps written before the tag.
4. The owner pushes and tags. Nobody else does.

A package ships only what an application needs: tests, CI, tool configuration and `.dev-kit`
are `export-ignore` in `.gitattributes`. Its CI runs on every supported PHP version and, when
it supports a range of a framework, on the lowest and the highest set of dependencies.

While a package is being changed, `node package-dev.mjs on <vendor/package>` in the kit puts
its working tree into the applications' containers, and `off` puts the locked version back. An
application's `composer.json` is never pointed at a local checkout: that change does not
install anywhere else.

## 8. Commits and pushes

- A commit message says what changed and why, in English, with a type prefix (`feat`, `fix`,
  `test`, `docs`, `chore`, `refactor`) and, where it helps, what was verified and how.
- Finished work is committed locally. A push needs the owner's word, and that word covers the
  push it named.
- Nothing internal goes into a public repository: no host names, paths of a workstation,
  customer data, credentials or incident details.

## 9. A new repository joins like this

`node sync.mjs checklist app` (or `package`) in the kit prints these steps together with every
lesson that holds for that kind of repository. Start from that list.

1. Add `.claude/dev-kit.json` with at least `"kind"` (and, for an application, its PHP
   container and gate script).
2. Name it in the kit's `projects.local.json` and run `node sync.mjs install <name>`.
3. Point `.php-cs-fixer.dist.php` and the PHPStan file at the shared files (sections 4 and 5),
   add the Composer scripts of section 3 and the cooldown of section 2.
4. Run `node sync.mjs check <name>` until it reports nothing, then `composer gate`.
5. A package also gets an entry in the kit's `packages.local.json`, and every consumer names
   its tests for the package under `releaseCheck.tests` in its own `.claude/dev-kit.json`.

## 10. Workflows, skills and deploy scripts

- **A CI workflow** has a top-level `permissions` block (read, unless a job needs more), a
  `concurrency` group that cancels the older run, `timeout-minutes` on every job, and every
  third-party action pinned to a commit with its version as a comment. It runs the standard
  scripts of section 3, not commands of its own. A new package starts from the kit's
  `templates/ci-package.yml`.
- **A third-party skill** comes from the kit's skill archive: a repository names the skills it
  takes under `skills` in `.claude/dev-kit.json` and gets them with the kit's install, the same
  content everywhere. It is updated in the archive (`node bin/skills-sync.mjs check` and
  `update` there, reviewed like a dependency bump), never in a repository. A skill written for
  one repository stays there, recorded as `own` in its `skills.lock.json`. Skills are never
  installed into a user's personal skills folder: a personal skill of the same name wins over
  the project's, silently.
- **An MCP server** comes from the kit's catalogue: a repository names its servers under
  `mcpServers` in `.claude/dev-kit.json` and its `.mcp.json` is generated. The package a server
  starts from is pinned to an exact version, and a secret is the name of an environment
  variable, never a value in a file.
- **A deploy script** sources `bin/deploy-lib.sh` for the primitives it shares with the other
  projects and does not define them again. Its last line is `DEPLOY: DONE <sha>` or
  `DEPLOY: FAIL <reason>`. A change to a deploy script goes live together with a deploy
  somebody watches.

## Exceptions

A point of this file that a repository cannot meet yet is listed in its `.claude/dev-kit.json`
under `qaExceptions`, keyed by the name `check` prints, with the reason and what will end it:

```json
"qaExceptions": {
  "phpunit: failOnRisky": "12 risky tests without assertions, tracked as T0000; remove when they assert"
}
```

`check` shows an exception as `excepted` and does not count it. An exception without a reason
does not count as one.
