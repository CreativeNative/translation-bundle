# Changelog

All notable changes to `tmi/translation-bundle`, newest first. This file is the single source
for release history — [`UPGRADING.md`](UPGRADING.md) carries the migration steps for each
breaking change, and the [GitHub releases](https://github.com/CreativeNative/translation-bundle/releases)
quote the entries below rather than restating them.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); the project follows
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

Only the 4.x line and later is supported. Entries for 1.x–3.x are deliberately absent: their
migration paths are kept in [`UPGRADING.md`](UPGRADING.md#archive--unsupported-upgrade-paths)
and their notes in the GitHub releases.

## [Unreleased]

Nothing changes for an application: `src/` is untouched. The bundle's own tests and tooling follow
the dependencies that were released after 5.2.0, found by installing the bundle into its consumers
with current dependencies on PHP 8.5.

### Fixed

- `composer.json` names three things `src/` uses and only got through other packages:
  `ext-tokenizer` (the attribute validation reads class files with `PhpToken`),
  `symfony/http-foundation` (`Request` in the locale filter) and
  `symfony/event-dispatcher-contracts` (`Event` as the base of `TranslateEvent`). Every
  application that runs the bundle has all three already; found by ComposerRequireChecker.
- The test suite on `doctrine/orm` 3.8 with PHP 8.4+: a fixture put an
  `AddressWithEmptyAndSharedProperty` into a property mapped as `#[Embedded(class: Address::class)]`.
  ORM 3.8 asks the mapped class about the embedded object and answers a foreign class with a
  `TypeError`. The embeddable has its own entity now (`TranslatableWithAttributedAddress`) and its
  PSR-4 namespace, so the `require_once` in `EmbeddedHandlerTest` is gone.
- The test suite on `doctrine/dbal` 4.6: one test reached into `TypeRegistry::$instances`, a
  private field 4.6 renamed. It swaps the registry object instead of editing its contents.
- PHPStan on `doctrine/dbal` 4.6, which deprecates `Type::hasType()`, `::addType()` and
  `::getType()`. The bundle keeps the static calls while it supports `dbal ^4.2`, where the
  connection's type provider does not exist; the ignore in `phpstan.neon` says so. The declarative
  registration (`doctrine.dbal.types`, prepended by the bundle) is already in place.

### Changed

- Composer scripts carry the names the consuming projects use: `gate` (read-only: `cs-check`,
  `stan`, `test`, `doc-claims`), `code-health` (the same with `cs-fix`) and `test-fast` (no
  coverage). `check` stays as the old name of `code-health`.
- A 7-day release cooldown for the bundle's own dependency resolution (`config.policy.cooldown`),
  as in the consuming projects. It does not reach an application that requires the bundle.
- The coding-standard rules and the PHPStan settings come from the shared files under `.dev-kit/`
  (described in `.dev-kit/standards.md`), the same base the consuming projects use. The bundle's
  three own style rules and three PHPStan switches stay, each with its reason; no file was
  reformatted and PHPStan reports as before. `.dev-kit/` is not part of the dist archive.

## [5.2.0] — 2026-09-14

A hardening release: the audit and the bug hunt that followed 5.1, built out. Five proven bug
fixes — two of them data-corrupting (a self-referential tree handed its translated root the wrong
parent, a removed translation came back from the cache) — the unique-constraint gate moved onto a
path that always runs, a confirmation before `sync-shared`'s whole-table write, and the API
clean-ups both consumers were checked against before each removal. No default changes and no new
configuration key. One behavioural change needs an audit before the bump if you run
`copy_source: false`. Migration:
[`UPGRADING.md` § UPGRADE FROM 5.1 to 5.2](UPGRADING.md#upgrade-from-51-to-52).

### Added

- `SharedAssociationException` (a `\RuntimeException`): the one exception, with one message, every
  handler throws for `#[SharedAmongstTranslations]` on an association to a translatable entity.
- `EmptyOnTranslateTypeException`: `#[EmptyOnTranslate]` on a non-nullable object type is a
  compile-time error (`AttributeValidationPass`) with the resolver's way out, instead of a runtime
  `LogicException` for `\DateTime` and silence for every other object type.
- `TranslationContext::isBackReference()` / `setBackReference()`: the flag
  `BidirectionalOneToManyHandler` sets on a child's context; `BidirectionalManyToOneHandler` reads it.
- `CollectionTranslationSupport` (`Translation\Handlers`): the batched `preload()` and the
  cycle-guard test the three collection handlers share — a building block for custom collection handlers.
- `ReflectionHelper::realClass()`: an instance's mapped class, proxies unwrapped.
- `Utils\PropertyLocation`: where a mapped value lives (the entity, or an embeddable it holds) and
  `holderOf()` — the one answer `SharedValueSynchronizer` and `LocaleCompletenessResolver` share;
  `sharedProperties()` entries carry it under `location` (was `owner` + `property`).
- `TranslatableInterface::SYSTEM_PROPERTIES` (`tuuid`, `locale`) and `LOCALE_LENGTH` (16), the
  one home for what two classes and the cache warmer each spelled out themselves.
- `ValidationException::fromMessages()`: the aggregate a compiler pass throws (label, one line per
  message, the messages as errors); `ReadonlyPropertyException::forWriteDuringTranslate()` for the
  readonly write `DoctrineObjectHandler` refuses (was a bare `\LogicException`).
- `ValueObject\SharedValueChange` and `SharedValueSyncReport::changes()`: the values behind every
  changed path (the sibling's old value, the source's new one, association or not) — filled by
  `SharedValueSynchronizer::sync()` and `compare()` alike.
- `tmi:translation:sync-shared -v` prints one line per changed value,
  `<tuuid> <locale> <path>: <old> → <new>` (a managed entity as `ShortClass#id`, an embeddable
  as `ShortClass{…}`, dates in ATOM, enums by case), in write mode and `--dry-run` alike.
- `Doctrine\UniqueConstraintValidator` (the two unique-constraint rules for one class's metadata)
  and `Doctrine\EventListener\UniqueConstraintListener` (`loadClassMetadata`, priority -10): a
  translatable entity whose unique constraints ignore the locale column fails the moment
  Doctrine loads its mapping — first request, console command, schema tool, test boot alike —
  with a `ValidationException` listing every violation and its composite fix.
- `TranslationCacheInterface::remove(string $tuuid, string $locale)` and
  `Doctrine\EventListener\TranslationCacheEvictionListener` (`postRemove`, always on): a removed
  and flushed translatable row is forgotten by the translation cache the moment it is gone.
- `tmi:translation:doctor --strict`: counts untranslated and incomplete records as anomalies
  (the pre-5.2 verdict).
- `TranslatableEntityLocator::isTranslatableEntity()`: the `--entity` test the three commands
  share (accepts a concrete inheritance leaf, refuses unmapped classes and mapped superclasses).
- Internal building blocks of the commands: `Command\RunMode` (`--check` implies `--dry-run`),
  `Doctrine\GroupBatch` (the flush/detach cycle of a streamed table, batch size 10, lookahead-safe),
  `Command\SyncSharedRun` (`sync-shared`'s run state, replacing instance state and by-reference
  parameters).

### Changed

- `ScalarHandler` claims every value object (any transient object that is neither a `Collection`
  nor on an `#[ORM\Embedded]` property) and takes `EntityManagerInterface` + `AttributeHelper`;
  a mutable `\DateTime` is cloned. `BidirectionalManyToOneHandler` no longer takes the
  `EntityManagerInterface`.
- `tmi:translation:doctor` no longer fails on a record that exists in the default locale only:
  it is listed as *untranslated*, the normal state of a pending translation, and the former
  *standalone* class is split — a non-default-locale-only row is an *orphan* (a translation
  without its source) and still fails the run. *Incomplete* records are listed for information
  too. Orphan, duplicate and `null-tuuid` decide the exit code; `--strict` restores the old gate.
- `TranslatableTrait::setLocale()` refuses a locale longer than the 16-character column with an
  `InvalidArgumentException` instead of letting the driver truncate or reject it at flush.
- `LocaleCompletenessResolver` treats an uninitialized embeddable as not filled (a managed row
  built without its constructor) instead of failing on the access.
- `AttributeConflictException`, `ClassLevelAttributeConflictException` and
  `ReadonlyPropertyException` are built through named factories (`forSharedAndEmpty()`,
  `forClass()`, `forEmptyOnTranslate()`) with one-paragraph messages that end in a `Solution:`
  — the idiom every bundle exception now follows.
- `TranslatableEventSubscriber` is registered through `doctrine.event_listener` tags for its three
  events (plus its `#[AsDoctrineListener]` attributes); `#[EmptyOnTranslate]`,
  `#[SharedAmongstTranslations]` are `final`.
- `tmi:translation:adopt-root` fetch-joins the root reference into its stream and detaches each
  group's root with its rows. Before, a hierarchy root (STI/JOINED) was loaded with one `find()`
  per row during hydration — 1 + *G* queries for *G* groups — and every root stayed managed until
  the command returned; `--check` is 2 queries per hierarchy now, whatever the table size, and
  the UnitOfWork is empty afterwards. `LocaleVariantFinder::streamGroupedByTuuid()` takes the
  optional `$fetchJoins` (to-one association names) that makes this possible.
- `tmi:translation:sync-shared` in whole-table write mode asks for confirmation on an
  interactive terminal, right after the note that names its source rule — the mode reverts a
  record edited in another locale, and a count is no substitute for a question. Scripts pass
  `-n` and get the previous behaviour; `--dry-run`, `--check` and `--tuuid` never ask (#46).
- The unique-constraint gate runs at metadata load, not as a cache warmer. The warmer was
  optional, and Symfony skips optional warmers on the lazy container rebuild
  `Kernel::initializeContainer()` performs when the cache is absent — a fresh deploy without an
  explicit `cache:warmup` never ran the check (#45). The messages are unchanged; they arrive as
  a `ValidationException` (a `\LogicException`, as before), one line per violation.
- `EntityTranslator::runHandlers()` has one exit: every handler result passes through
  `recordTranslation()`, whose guard (a translatable subject, a translatable result other than
  the subject, at exactly the requested locale) decides on `PostTranslateEvent` and the cache
  entry — the attribute branches (shared, `copy_source: false`, `#[EmptyOnTranslate]`) no
  longer return early past both. Listeners see one `PostTranslateEvent` per child clone reached
  through a `#[SharedAmongstTranslations]` back-reference (1 + *K* for a parent with *K*
  children, was 1), and translating such a child on its own afterwards is a cache hit (#47).
- `tmi:translation:sync-shared` and `tmi:translation:adopt-root` take their run mode from one
  `RunMode` and their batching from one `GroupBatch`; the `Source:` and error lines say `Tuuid`.

- Logging contract: every logging service takes a non-nullable `LoggerInterface` whose
  constructor default is a `NullLogger`; `enable_logging: false` injects the
  `tmi_translation.null_logger` service instead of `null`. `AttributeHelper::validateProperty()`
  and `validateEmbeddableClass()` take the same non-nullable parameter.

- Tooling: PHPStan runs with eight more strictness options (`checkMissingOverrideMethodAttribute`,
  `checkBenevolentUnionTypes`, `checkMissingCallableSignature`, `checkImplicitMixed`,
  `checkExplicitMixed`, `reportUnmatchedIgnoredErrors`, `treatPhpDocTypesAsCertain`,
  `checkTooWideReturnTypesInProtectedAndPublicMethods`), so every overriding method carries
  `#[\Override]`; php-cs-fixer enforces `php_unit_set_up_tear_down_visibility` and
  `native_function_invocation` for the compiler-optimised functions.
- `composer.json` declares every package the bundle imports directly (`psr/log`,
  `doctrine/persistence`, `doctrine/collections`, `doctrine/dbal`, `symfony/http-kernel`,
  `symfony/event-dispatcher`, `symfony/config`, `symfony/dependency-injection`) instead of
  relying on transitive resolution; `ext-mbstring` is a dev requirement now (one test uses it).
- CI: a PHP 8.5 leg and a `doctrine/orm` floor leg (`3.5.8`) next to the Symfony floor leg. The
  floor leg found its first defect immediately: the advertised minimum was `3.5.7`, and that one
  release requires `symfony/console ^5.4 || ^6.0 || ^7.0` — it dropped Symfony 8 support, which
  `3.5.8` restored — so the minimum this bundle advertised could not be installed next to the
  `symfony/console ^8.0` it also requires. The floor is `^3.5.8` now.

### Fixed

- `SharedValuePropagationListener` uses `SplObjectStorage::offsetExists()` instead of
  `contains()`, which PHP 8.5 deprecates. The suite runs with `failOnDeprecation`, so the new
  8.5 leg turned it into a build failure on its first run.

- `#[EmptyOnTranslate]` and `copy_source: false` apply to value objects — `DateTimeImmutable`,
  enums, uids, any object Doctrine has no mapping for. Before, only `\DateTime` reached a
  handler; every other object value was silently copied whatever its attributes said (#53).
- A self-referential bidirectional ManyToOne (`Node::$parent`, `targetEntity: self`) no longer
  hands the translated root its own child as parent: the two forms of the ManyToOne handler are
  told apart by an explicit flag, not by mapping shape. On 5.1 an existing root translation's FK
  was overwritten on flush (#54).
- `SharedValuePropagationListener` no longer writes onto a sibling that the same flush removes.
  The sibling lookup hydrates a removed row (it stays in the identity map until the deletions
  run) but Doctrine no longer manages it, so `recomputeSingleEntityChangeSet()` threw
  `ORMInvalidArgumentException` for "edit a shared value and delete a translation" in one form.
  A row about to disappear now receives nothing.
- A translation that was removed and flushed no longer comes back from the translation cache.
  The flush nulls the generated id, so the dead instance reported `STATE_NEW` — the state of a
  fresh clone — and the next `getOrTranslate()` handed it back and persisted it as a new row
  carrying the old content. `TranslationCacheEvictionListener` evicts the entry on `postRemove`
  (#55).
- `EmbeddedHandler` never received the `$logger` argument `services.yaml` meant for it: with
  Monolog installed, autowiring handed it the application's real logger regardless of
  `enable_logging`, and without one its debug lines were silently dead. It is now wired like
  the other three logging services and obeys the switch.

### Removed

- `EntityTranslator::setLogger()` and `EmbeddedHandler::setLogger()` — the logger is a
  constructor dependency.
- `CacheWarmer\TranslatableEntityValidationWarmer` and its `kernel.cache_warmer` service — a
  private service no consumer referenced; `UniqueConstraintListener` is its replacement.
- The public constructors and getters of `AttributeConflictException`,
  `ClassLevelAttributeConflictException` and `ReadonlyPropertyException` (`getClassName()`,
  `getPropertyName()`, `getAttribute1()`, `getAttribute2()`) — the message is the contract.
- `TranslatableEventSubscriber::getSubscribedEvents()` and its `EventSubscriber` interface, and
  the `doctrine.event_subscriber` tag: Symfony's doctrine-bridge no longer reads that tag, so all
  three were dead.
- `symfony/translation-contracts` from `require` — the bundle never imported it. An application
  that relied on the bundle pulling it in gets it from `symfony/translation` or `symfony/validator`.
- The dead Rector configuration (`rector.php`, `composer rector`): Rector was never installed,
  and the config referenced a set that no longer exists.

## [5.1.0] — 2026-09-13

Translation roots — one non-translatable row per object that owns the `tuuid` — and the command
that creates them for rows that predate them. Additive on 5.0: no default changes, no
configuration key, an application without roots is unchanged. One existing throw path changes
behaviour (under *Fixed*). Migration:
[`UPGRADING.md` § UPGRADE FROM 5.0 to 5.1](UPGRADING.md#upgrade-from-50-to-51).

### Added

- `TranslationRootInterface` and `TranslationRootTrait` (`Doctrine\Model`): the root's
  identity contract — `mintTuuid()` for a brand-new object, `adoptTuuid()` for taking over an
  existing group's identity (same value again is a no-op, a different one throws), `getTuuid()`
  that never lazily mints — and a unique `tuuid` column. A root is deliberately not
  `TranslatableInterface` (no locale, no listeners) and not PHP `readonly` (Doctrine's
  `ReflectionReadonlyProperty` compares by identity).
- `#[TranslationRoot]` (`Doctrine\Attribute`): optional marker for a translation row's root
  reference. The reference is recognised **structurally** — a `#[ORM\ManyToOne]` whose declared
  type implements the interface, `is_a()` on the name and never gated behind `class_exists()` —
  so a forgotten attribute cannot silently clone the root, and no pre-5.1 class can qualify by
  accident. `AttributeHelper::isTranslationRootReference()`, `translationRootType()`,
  `hasTranslationRootMarker()` and `isEffectivelyShared()` (attribute OR root reference).
- `translate()` reaffirms a root reference to the identical root instance on every clone; a
  `null` reference (phase 1) stays `null`.
- Compile-time contract checks in `AttributeValidationPass`, each a
  `TranslationRootContractException` with a `Solution:` line: at most one root reference per
  class; the type must not also be translatable; not `#[ORM\Id]`, not `#[EmptyOnTranslate]`, no
  unique join column; the marker only on a real root reference; and, once the reference is
  non-nullable, a constructor that requires the root. One `AttributeHelper` per run, so a
  property declared on an abstract `SINGLE_TABLE` ancestor is reported once, the constructor rule
  once per concrete leaf. The pass publishes `tmi_translation.translation_root_classes`.
- `tmi:translation:adopt-root` (`--dry-run`, `--check`, `--entity`): streams each adopter's
  hierarchy root and classifies every group before writing — `mismatched`, `new`, `complete`,
  `partial`, `drift`, `ambiguous`. Write mode aborts before the first write while any group is
  mismatched, drifted or ambiguous; otherwise adopts in batches of whole groups (a `new` group's
  root adopts the group's `tuuid`; a `partial` group is healed onto its existing root; an
  interruption never commits a half-attached group). `--check` fails on anything but `complete`,
  on roots without rows (one `NOT EXISTS` query per root reference, locale filter suspended;
  `NOT IN` banned by name), and on any orphan counter above zero — every counter printed at 0
  too, an exception shown as `ERROR` and failing. `--entity` with a concrete leaf still streams
  the hierarchy root.
- Extension points: `RootAdopterInterface` (tag `tmi_translation.root_adopter`, required
  attribute `class`) collected by `RootAdopterPass` into `RootAdopterRegistry` and cross-checked
  at compile time — exactly one adopter per root-declaring class, no adopter for a class without
  one, tag and `getTranslatableClass()` must agree; `TuuidOrphanCounterInterface` (tag
  `tmi_translation.tuuid_orphan_counter`) collected by `TuuidOrphanCounterPass` into
  `RootCheckAggregator`; `RootAdoptionException` for a factory result that already carries a
  `tuuid` or is of the wrong class.
- `SharedValueSyncReport::rootDrift()` (third, optional constructor argument) and the `root`
  key on every `SharedValueSynchronizer::sharedProperties()` entry.

### Changed

- `SharedValueSynchronizer` discovers a root reference as a shared association and compares it
  by identity, but never writes it: a mismatch between siblings is reported as `rootDrift()`, in
  write mode and compare mode alike. `SharedValuePropagationListener` neither propagates nor
  conflict-checks a root reference path. `tmi:translation:sync-shared` lists such drift as not
  writable, names `tmi:translation:adopt-root --check`, and exits non-zero in every mode.
  `SharedDriftScanner` yields it with `isReadonly() === true`.

### Fixed

- `BidirectionalManyToOneHandler` no longer throws for a `#[SharedAmongstTranslations]`
  `ManyToOne` **back-reference** reached through its parent's `OneToMany` (an
  `ItineraryDay::$itinerary`): the parent was untranslatable the moment a child declared its
  back-reference shared, for an attribute that changes nothing about the outcome. The flag is
  consumed, the child is cloned through the full pipeline and its back-reference resolves to
  the parent's clone. The **direct form** — a shared association declared on another owning
  class — still throws. This is a behaviour change on an existing throw path; no consumer relied
  on it.

## [5.0.0] — 2026-09-12

One breaking change — the `propagate_shared_on_flush` default — and everything that had
accumulated unreleased behind it. Migration:
[`UPGRADING.md` § UPGRADE FROM 4.1 to 5.0](UPGRADING.md#upgrade-from-41-to-50).

Consumers pinned `^4.x` do not receive this release: bump the constraint to `^5.0` once the
application has taken the two steps under "Before you upgrade".

### Changed

- **BREAKING — `propagate_shared_on_flush` defaults to `true`.** `#[SharedAmongstTranslations]`
  now keeps its promise on every write, not only at `translate()` time: a change to a shared
  property on any locale variant is copied onto every sibling of the same Tuuid inside the same
  `flush()`. 4.1 shipped the listener behind an opt-in so consumers could first strip the
  attribute from properties they diverge per locale on purpose and get
  `tmi:translation:sync-shared --check` to zero; that is now the precondition for taking the
  upgrade rather than for taking the flag. `propagate_shared_on_flush: false` restores the 4.x
  behaviour exactly, and is the supported choice for an application that varies a shared field
  per locale.
- `tmi:translation:sync-shared --tuuid` names the **rule** that picked the source row, not only
  the locale it landed on: `named by --source-locale`, `the default-locale rule, applied in
  every mode`, or `the group's first row` when the record has no default-locale variant at all.
  A repair run with `--source-locale=de_DE` followed by a plain `--check` printing
  `Source: locale it_IT` read as if the tool had dropped the decision; it had not —
  `--source-locale` is honoured in check mode exactly as in write mode, and a run that omits it
  now says which rule ran instead.
- `tmi:translation:sync-shared` in **write** mode over a whole table prints one note before the
  first `UPDATE`, naming its source rule: it copies each record from that record's
  default-locale row, so a record edited in another locale is reverted to the stale
  default-locale values. Repairing those first with `--tuuid --source-locale` was documented but
  not said by the command that does it. `--dry-run` and `--check` write nothing and print no
  note.
- `SharedValueConflictException`'s message names both ways out — edit the value on a single
  variant, or drop `#[SharedAmongstTranslations]` from a property the locales are meant to
  disagree on. With propagation on by default, whoever reads this message did not opt into
  anything and needs the fix, not only the rule.
- `SyncSharedTranslationsCommand::__construct()` takes the configured default locale as its
  sixth argument (for the two messages above). Autowired; only a hand-built instance is
  affected.
- `composer.json` declares `conflict: symfony/doctrine-bridge <8.1`. The 8.0 bridge calls
  `GenerateSchemaEventArgs::setSchema()` unguarded, which needs the unreleased `Schema::edit()`
  API and throws `BadMethodCallException` on dbal 4.4; the 8.1 bridge guards the same call in
  all four of its listeners. The dividing line is the bridge, not the ORM version —
  `doctrine/orm` 3.7 is fine under the 8.1 bridge, so no ORM constraint is imposed.

### Added

- `CHANGELOG.md` — this file. Release history lived in three places (`llms.md` § Revision
  History, `UPGRADING.md`, the GitHub releases); it now lives here, and `llms.md` links to it.
- `tests/Documentation/DocumentationReferencesTest.php` — the documentation is now gated in CI
  like the PHP is. Every bundle-owned document is checked four ways: it exists, its relative
  links resolve, its `#anchor`s resolve against GitHub's slug rules, and every
  `Tmi\TranslationBundle\…` name it mentions still resolves to a class, trait, enum or real
  namespace directory. It was written after one hand pass found three defects a fully green
  build had not: `llms.txt` still credited the 4.0-deleted `Psr6TranslationCache` with a 60s
  TTL, README described `copy_source: true` as v1.x behaviour, and `.claude/architecture.md`
  linked to an anchor that no longer existed.
- `tools/check-doc-claims.php` — the README and `llms.md` headline test counts are asserted
  against `var/junit.xml` instead of hand-copied. Wired into `composer check` (`@doc-claims`)
  and into CI next to the coverage threshold. A pull request that adds a test and leaves the
  documented number behind fails, which is the intended behaviour.
- A file-level table of contents and an `Archive — unsupported upgrade paths` divider in
  `UPGRADING.md`, so the supported paths are what a reader hits first in a 1,700-line file —
  without deleting a line of the older ones.
- `.gitattributes` `export-ignore` keeps `tests/`, `docker/`, `.github/`, `.claude/`, `tools/`,
  `bin/` and the tool configs out of the dist archive: **320 entries / 1,771,520 bytes → 111 /
  757,760** for what `composer require` downloads, 188 test files to zero. `README.md`,
  `UPGRADING.md`, `CHANGELOG.md`, `llms.md`, `llms.txt` and `.agents/skills/` stay in the
  archive on purpose — they are meant to be readable from inside a consumer's `vendor/`, by a
  developer or by an AI assistant.

### Fixed

- `#[EmptyOnTranslate]` was documented as requiring a nullable property or a `Collection`. It
  never did: `TypeDefaultResolver` gives a non-nullable scalar its zero value (`''`, `0`,
  `0.0`, `false`), a `Collection` a fresh empty one, and only a non-nullable object, enum,
  intersection or iterable throws `LogicException`. README now states the real rule.
- `(v1.x behavior)` removed from the `copy_source` config `info` string and the
  `#[Translatable]` docblock — both user-visible through `config:dump-reference`.

## [4.1.1] — 2026-09-05

Maintenance, no behaviour change. Migration:
[`UPGRADING.md` § 3](UPGRADING.md#3-411-localecompletenessresolver-is-constructed-with-the-synchronizer).

### Changed

- `LocaleCompletenessResolver` derives its "not translatable content" exclusions from
  `SharedValueSynchronizer::sharedProperties()` instead of carrying its own copy of the
  embedded-sharing discovery — the third copy of that logic, after the command's (already
  removed in 4.1) and the synchronizer's. Constructor: `SharedValueSynchronizer` replaces
  `AttributeHelper`.
- `AttributeHelper::isEmbeddableShared()`'s docblock named the sync command as its caller; the
  caller is the synchronizer.

## [4.1.0] — 2026-09-05

Additive: no schema change, no removed API, no changed default. `#[SharedAmongstTranslations]`
gains its second half. Migration:
[`UPGRADING.md` § UPGRADE FROM 4.0 to 4.1](UPGRADING.md#upgrade-from-40-to-41).

### Added

- **`propagate_shared_on_flush`** (config, default `false` in 4.x) and
  `SharedValuePropagationListener`: a shared change made on *any* locale variant is copied onto
  every sibling — including a variant scheduled for insertion in the same flush — inside the
  same `flush()`, field-level, via `recomputeSingleEntityChangeSet()`, with a per-(entity, path)
  ping-pong guard.
- **`SharedValueConflictException`** — two variants flushed with *different* new values for one
  shared property throw before anything is written. Never last-wins.
- **`SharedValueSynchronizer`** (alias `tmi_translation.doctrine.shared_value_synchronizer`) —
  the one discovery and copy of shared values with the **edited row** as source: `syncFrom()`,
  `siblingsOf()`, `sync()`/`compare()` → `SharedValueSyncReport`, memoized `sharedProperties()`,
  `valuesEqual()`.
- **`SharedDriftScanner::scan()`** (alias `tmi_translation.doctrine.shared_drift_scanner`) — the
  read side of `--check` as a service, streaming one `SharedDrift` per drifted sibling row and
  property (locations, never values), for an application's own scheduled drift watch.
- **`LocaleVariantFinder::streamGroupedByTuuid()`** — the bounded-memory streaming core the
  scanner and the command share.
- `tmi:translation:sync-shared --tuuid=<uuid> --source-locale=<locale>` — the targeted repair of
  one record from the row you name, for data edited in a non-default locale where the
  whole-table write mode would copy the stale default-locale values over the edit.
- A class-name alias for `AttributeHelper`.

### Changed

- `tmi:translation:sync-shared` is a thin client of `SharedValueSynchronizer` and therefore also
  covers single-valued associations to a **non**-translatable target. `--check` may newly report
  drift there (an owner or geo foreign key that diverged) on a database that reported none
  before.
- `SyncSharedTranslationsCommand::__construct()` takes the synchronizer.
- The class-level form of `#[SharedAmongstTranslations]` is documented as embeddable-only: on an
  entity class it was always inert, since `translate()`, `sync-shared` and the propagation all
  read the attribute per property.

## [4.0.0] — 2026-09-03

Limited, deliberate breaks on the existing storage model and handler-chain architecture — not a
rewrite. Unchanged: the same-table-per-locale storage model, the handler chain and its
priority-ordered dispatch, `#[SharedAmongstTranslations]` / `#[EmptyOnTranslate]` semantics, and
every console command's name and most of its options. Migration:
[`UPGRADING.md` § UPGRADE FROM 3.4 to 4.0](UPGRADING.md#upgrade-from-34-to-40).

### Removed

- The dead `translations` JSON column and its four trait accessors (`getTranslations()` et al.).
- `Psr6TranslationCache`; `TranslationCacheInterface` aliases only to `InMemoryTranslationCache`.
- The four no-op `EntityTranslator` lifecycle hooks (`afterLoad`, `beforePersist`,
  `beforeUpdate`, `beforeRemove`) — every call was the identity operation, always.
- The `TranslateEvent::PRE_TRANSLATE` / `POST_TRANSLATE` string constants, replaced by the
  `PreTranslateEvent` / `PostTranslateEvent` classes (dispatched by class).

### Changed

- **`TranslationHandlerInterface` narrows from four methods to two**: `supports()` /
  `translate()`, both on a typed context. The single mutable `TranslationArgs` DTO is replaced
  by `EntityTranslationContext` and `PropertyTranslationContext` over a shared
  `TranslationContext` base; `isShared()` / `isEmpty()` on the context replace the two removed
  interface methods. See `UPGRADING.md` § 6 for a before/after custom handler.
- `tuuid` and `locale` columns are `NOT NULL`; `locale` grows to length 16; `TuuidType` converts
  a database `NULL` to PHP `null` instead of inventing a fresh Tuuid.
- Every bundle service is private (autowire by interface or class); the Twig global `locales` is
  renamed `tmi_locales`.
- A direct `ManyToOne`/`OneToOne` (a field on the *owning* class) now translates its target
  through the full entity pipeline — get-or-create — instead of returning the untranslated
  source.
- `#[SharedAmongstTranslations]` on an association whose target is itself translatable throws
  `RuntimeException` from all six shapes. Three handlers previously threw `\ErrorException` (a
  PHP error wrapper, not a `RuntimeException` subclass), and `TranslatableEntityHandler` — the
  catch-all for a *unidirectional* `ManyToOne`/`OneToOne` — silently translated the target
  instead. Sharing an association to a **non**-translatable target is unaffected.
- `tmi:translation:doctor` and `tmi:translation:sync-shared` go through
  `TranslatableEntityLocator`, which walks each inheritance hierarchy's root once and resolves
  each hydrated row's own concrete class — no more double-counted `SINGLE_TABLE`/`JOINED` rows.
- `tmi:translation:sync-shared` prints a `Property | Tuuids | Rows | Writable` table naming
  every drifted property, not just an aggregate count.

### Added

- `LocaleVariantFinder` — every cross-locale lookup, with the locale filter suspended — and
  `TranslatableRemover` (`removeAllLocaleVariants()`, `removeSingleLocaleVariant()`,
  `cascadeFromPreRemove()`).
- Opt-in `cascade_remove_locale_variants` + `LocaleVariantRemovalListener`: a plain
  `$em->remove()` also removes the sibling locale variants.
- `strict_discovery` (config) turns a `0 translatable entities discovered` compile-time result
  into a `LogicException`; `tmi_translation.discovered_translatable_classes` container parameter.
- The `tuuid` DBAL type self-registers via `prepend()` (zero-config); `tmi:translation:doctor
  --entity=<FQCN>` and the `null-tuuid` anomaly class.
- `tests/Performance/QueryBudgetTest.php` asserts an exact query count for every operation in
  the README's performance table.

### Fixed

- The translation cache is identity-safe across `EntityManager::clear()` — a detached hit is a
  miss, not a re-inserted duplicate. `InMemoryTranslationCache` implements `ResetInterface`
  (`kernel.reset`), and so does `EntityTranslator`.
- `preload()`'s internal warmup goes through `LocaleVariantFinder`, so an active locale filter
  no longer mints a duplicate row on `translate()`.
- The three collection handlers (`BidirectionalOneToMany`, `BidirectionalManyToMany`,
  `UnidirectionalManyToMany`) no longer mutate the **source** entity when the translator's cycle
  guard hands back the very instance it was given, still at the source locale.
- `#[Translatable(copySource: …)]` resolution is proxy-safe; every `#[EmptyOnTranslate]`
  collection gets a fresh `ArrayCollection` instead of sharing the source's;
  `ReflectionHelper::getProperty()` walks the hierarchy for a `mappedBy` field declared on a
  mapped superclass.

### Performance

- `EntityTranslator::preload()` batches import lookups per class instead of per entity and
  remembers a batch's misses, so a per-entity `getOrTranslate()` loop after it costs no further
  lookup queries.
- The three collection handlers preload their whole collection in one batched query per child
  class: a parent with *K* already-translated association children costs 2 queries total, not
  `1 + K`.
- `AttributeHelper` and `ReflectionHelper::getHierarchyProperties()` cache per class.

## Earlier releases

1.x–3.x are unsupported. Their release notes are on the
[GitHub releases page](https://github.com/CreativeNative/translation-bundle/releases); their
migration paths are kept in full under
[`UPGRADING.md` § Archive](UPGRADING.md#archive--unsupported-upgrade-paths).

[5.2.0]: https://github.com/CreativeNative/translation-bundle/compare/v5.1.0...v5.2.0
[5.1.0]: https://github.com/CreativeNative/translation-bundle/compare/v5.0.0...v5.1.0
[5.0.0]: https://github.com/CreativeNative/translation-bundle/compare/v4.1.1...v5.0.0
[4.1.1]: https://github.com/CreativeNative/translation-bundle/compare/v4.1.0...v4.1.1
[4.1.0]: https://github.com/CreativeNative/translation-bundle/compare/v4.0.0...v4.1.0
[4.0.0]: https://github.com/CreativeNative/translation-bundle/compare/v3.4.0...v4.0.0
