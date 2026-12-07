# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Commands

```sh
composer install                      # install dev deps (phpunit 12, php-cs-fixer, phpcs 4)
composer test                         # run phpunit with coverage-text
composer check-format                 # php-cs-fixer check + phpcs PSR2 lint over src/ and tests/
composer format                       # php-cs-fixer fix + phpcbf PSR2 autofix over src/ and tests/

vendor/bin/phpunit tests/TreeWalkerTest.php          # run a single test file
vendor/bin/phpunit --filter testSimpleStructs        # run a single test method
```

CI (`.github/workflows/ci.yml`) runs `check-format` and `composer test` on PHP 8.3, 8.4 and 8.5 on push, and uploads `coverage.xml` to Codecov. PHP >= 8.3 is the supported floor; `config.platform.php = 8.3` in `composer.json` pins dependency resolution to it, so never run `composer update --ignore-platform-reqs` (it pulls packages that break the 8.3 job). This floor is also why PHPUnit is held at 12.x (PHPUnit 13 needs PHP 8.4).

## Architecture

Single-class library: `src/TreeWalker.php` (no namespace; PSR-4 autoload maps `""` → `src/`). Tests live in `tests/`; an interactive demo is in `example/index.php`.

The public API operates on three interchangeable structure shapes — JSON string, `\stdClass` object, or associative array — configured per-instance via the constructor's `returntype` option (`"jsonstring" | "object" | "array"`) plus a `debug` flag that appends a `time` key to outputs.

Two pieces of internal machinery are load-bearing and worth understanding before editing any public method:

1. **`studyType(&$struct, &$problem)`** is called at the top of every public method. It normalizes the input in place to an associative array (decoding JSON strings, casting objects), or returns `false` with an error message. Public methods always work in array-space internally.

2. **`returnTypeConvert($struct)`** is the matching exit converter, encoding the result back to whatever `returntype` was configured. New public methods must funnel through this — never return raw arrays.

The diff/merge implementation uses a **path-flattening** strategy rather than recursive structural comparison:

- `structPathArray()` walks a nested structure and produces a flat associative array keyed by slash-delimited paths (e.g. `"cafeina/ss/ff" => 21`).
- `getdiff()` and `structMerge()` both flatten both inputs, then operate on the flat maps (`structPathArrayDiff`, `array_merge`).
- `pathSlashToStruct()` is the inverse — it re-nests slash-keys back into a tree, and is gated by the `$slashtoobject` parameter on `getdiff` / `structMerge`. Note the README examples pass `true` to mean "no slashes / nested output" — the boolean naming is counter-intuitive.
- `pathSlashToStruct()` calls `createDynamicallyObjects()` + `setDynamicallyValue()` internally; those helpers depend on `returntype` being `"array"`, so it temporarily flips the config via `switchType()` and flips it back at the end. Anything that calls these helpers from a non-array return-type context must do the same dance.

`getdiff()` and `structMerge()` also capture, before `studyType()` decodes to arrays, which input paths were JSON objects vs lists (`collectObjectPaths()`), and for non-`array` return types rebuild `\stdClass` nodes from that (`restoreObjects()`) so `{"0":"a"}` is not encoded as `["a"]`. `structMerge()` drops struct2 paths that conflict with a struct1 leaf or container (`dropShadowedPaths()`) before merging, then (nested mode, every return type) `restoreListOrder()` puts struct1-kind lists back in index order. `getdiff()` keeps each side's kinds apart (`new`/`newvalue` → struct1, `removed`/`oldvalue` → struct2) and, for non-`array` return types, builds its sections with `diffSectionsToObjects()` / `nestPathsAsObjects()` instead of `pathSlashToStruct()`. These output shapes are part of the 2.0 contract (see the README's upgrade section).

`walker()` is the only method that does true recursive in-place mutation (callback receives `&$struct, $key, &$value`); it does not go through the path-flattening pipeline.

## Browser demo (`demo/`)

Interactive demo published to GitHub Pages by `.github/workflows/demo.yml` (runs on changes to `src/**` or `demo/**`; PRs only build). It runs PHP compiled to WebAssembly via `@php-wasm/web`, so there is no server:

- `main.js` imports `../src/TreeWalker.php?raw` and writes it into php-wasm's virtual FS, so the demo always runs the current library source — no copy to keep in sync.
- `runner.php` is the PHP entry point: it reads `/app/input.json` (written by `main.js`), calls the selected method, and replies with a JSON envelope (`ok`, `output`, `phpType`, `php`). The `walker()` callback body is user-typed PHP, written to `/app/callback.php`.
- `vite.config.js` prunes unused php-wasm binaries (PHP < 8.3, `intl`, `icu.dat`) from the build. If you add a PHP version to the selector in `index.html`, make sure the prune regex doesn't drop its `.wasm`.

```sh
cd demo && npm install && npm run dev      # local dev server
cd demo && npm run build                   # production build into demo/dist
```

`/demo` is `export-ignore`d, so it never ships in the Composer package.
