## 2.0.0 (2026-12-07)

* fix!: keep struct1's shape on merge conflicts and keep JSON objects as objects (#33) ([8dc8349](https://github.com/lukascivil/TreeWalker/commit/8dc8349)), closes [#33](https://github.com/lukascivil/TreeWalker/issues/33) [#34](https://github.com/lukascivil/TreeWalker/issues/34)
* build: require PHP 8.3+ and upgrade PHPUnit to 12 (#34) ([66973df](https://github.com/lukascivil/TreeWalker/commit/66973df)), closes [#34](https://github.com/lukascivil/TreeWalker/issues/34) [#33](https://github.com/lukascivil/TreeWalker/issues/33)


### BREAKING CHANGE

* part of the 2.0 changes to structMerge()/getdiff()
output described in "Upgrading from 1.x to 2.0" in the README.

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>
* structMerge() and getdiff() output changes in the edge
cases above for returntype "jsonstring" and "object" (and for merge
conflicts in every returntype). See "Upgrading from 1.x to 2.0" in the
README.

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>

* fix!: keep list order on merge and per-side container kinds in getdiff

Regressions found by differential fuzzing of the 2.0 semantics:

- structMerge(..., true): when struct1 wins over a list element of
  struct2, the dropped element was re-added after its siblings, so the
  list came back as an object with keys out of order
  ('[{"a":1}]' + '[5,6]' gave {"1":6,"0":{"a":1}}). Lists whose kind
  comes from struct1 are now put back in index order, in every returntype.
- getdiff() with returntype jsonstring/object: an empty object inside an
  edited entry came back as [] ('[0]' vs '[{}]'), and new/removed used
  merged kinds. Kinds are now kept per side (new/newvalue from struct1,
  removed/oldvalue from struct2), and nested sections are built as
  objects at every level.

## <small>1.0.4 (2026-12-07)</small>

* test: cover more structMerge and getdiff edge cases (#32) ([b25a217](https://github.com/lukascivil/TreeWalker/commit/b25a217)), closes [#32](https://github.com/lukascivil/TreeWalker/issues/32) [#31](https://github.com/lukascivil/TreeWalker/issues/31)

## <small>1.0.3 (2026-12-07)</small>

* fix: keep integer-like keys in structMerge instead of renumbering them (#31) ([8bb05b7](https://github.com/lukascivil/TreeWalker/commit/8bb05b7)), closes [#31](https://github.com/lukascivil/TreeWalker/issues/31)

## <small>1.0.2 (2026-12-07)</small>

* docs(demo): add in-browser live demo running PHP via WebAssembly (#30) ([b0eb3f4](https://github.com/lukascivil/TreeWalker/commit/b0eb3f4)), closes [#30](https://github.com/lukascivil/TreeWalker/issues/30)

## <small>1.0.1 (2026-12-07)</small>

* chore(deps): update dev dependencies and fix security advisories (#29) ([cefb00b](https://github.com/lukascivil/TreeWalker/commit/cefb00b)), closes [#29](https://github.com/lukascivil/TreeWalker/issues/29)

## 1.0.0 (2026-04-25)

* refactor: modernize CI, add semantic-release, and upgrade to PHP 8.1+ (#27) ([bb75cc3](https://github.com/lukascivil/TreeWalker/commit/bb75cc3)), closes [#27](https://github.com/lukascivil/TreeWalker/issues/27)
* docs: remove version (#23) ([edc0b9c](https://github.com/lukascivil/TreeWalker/commit/edc0b9c)), closes [#23](https://github.com/lukascivil/TreeWalker/issues/23)
* docs: update readme ([982b4f2](https://github.com/lukascivil/TreeWalker/commit/982b4f2))
* fix: coverage workflow (#22) ([dffe083](https://github.com/lukascivil/TreeWalker/commit/dffe083)), closes [#22](https://github.com/lukascivil/TreeWalker/issues/22)
* chore: add codecov (#21) ([0407f34](https://github.com/lukascivil/TreeWalker/commit/0407f34)), closes [#21](https://github.com/lukascivil/TreeWalker/issues/21)
* chore: add unit tests (#19) ([32ac1e0](https://github.com/lukascivil/TreeWalker/commit/32ac1e0)), closes [#19](https://github.com/lukascivil/TreeWalker/issues/19)
* :space_invader: Added .gitattributes ([198cc91](https://github.com/lukascivil/TreeWalker/commit/198cc91))
* 0 index Array ([270567e](https://github.com/lukascivil/TreeWalker/commit/270567e))
* 0.1 ([0abd71e](https://github.com/lukascivil/TreeWalker/commit/0abd71e))
* 0.2 ([4edca23](https://github.com/lukascivil/TreeWalker/commit/4edca23))
* 0.3 ([7596547](https://github.com/lukascivil/TreeWalker/commit/7596547))
* 0.4 ([6b91ea9](https://github.com/lukascivil/TreeWalker/commit/6b91ea9))
* 0.4 ([e972dec](https://github.com/lukascivil/TreeWalker/commit/e972dec))
* 0.8 ([16ba903](https://github.com/lukascivil/TreeWalker/commit/16ba903))
* 0.8 ([25279c4](https://github.com/lukascivil/TreeWalker/commit/25279c4))
* bug fix ([22082fc](https://github.com/lukascivil/TreeWalker/commit/22082fc))
* Bug fix ([7b06336](https://github.com/lukascivil/TreeWalker/commit/7b06336))
* class name (PSR-1) ([ad1f7b6](https://github.com/lukascivil/TreeWalker/commit/ad1f7b6))
* code styling, class and method renaming accordingly to PSR-1 and PSR-2 ([3a7351e](https://github.com/lukascivil/TreeWalker/commit/3a7351e))
* Compare objects like arrarys ([3281bf5](https://github.com/lukascivil/TreeWalker/commit/3281bf5))
* composer require ([d853dce](https://github.com/lukascivil/TreeWalker/commit/d853dce))
* Composer support ([d49f25e](https://github.com/lukascivil/TreeWalker/commit/d49f25e))
* createDynamicallyObjects ([823c411](https://github.com/lukascivil/TreeWalker/commit/823c411))
* Fixing* autoload ([acbb5f6](https://github.com/lukascivil/TreeWalker/commit/acbb5f6))
* Fixing* name ([aa72443](https://github.com/lukascivil/TreeWalker/commit/aa72443))
* Fixing* psr-4 autoload ([e5be946](https://github.com/lukascivil/TreeWalker/commit/e5be946))
* installation with composer ([a3dad17](https://github.com/lukascivil/TreeWalker/commit/a3dad17))
* Merge branch 'master' of https://github.com/lukascivil/TreeWalker ([58cbf73](https://github.com/lukascivil/TreeWalker/commit/58cbf73))
* Merge pull request #13 from ecappa/ecappa-patch-1 ([cfac77d](https://github.com/lukascivil/TreeWalker/commit/cfac77d)), closes [#13](https://github.com/lukascivil/TreeWalker/issues/13)
* Merge pull request #3 from sergey-shevchenko/master ([d05ab76](https://github.com/lukascivil/TreeWalker/commit/d05ab76)), closes [#3](https://github.com/lukascivil/TreeWalker/issues/3) [#2](https://github.com/lukascivil/TreeWalker/issues/2)
* Merge pull request #4 from clicks/master ([4e89404](https://github.com/lukascivil/TreeWalker/commit/4e89404)), closes [#4](https://github.com/lukascivil/TreeWalker/issues/4)
* MIT License ([45fd70b](https://github.com/lukascivil/TreeWalker/commit/45fd70b))
* New functionality and refactoring ([9af13d7](https://github.com/lukascivil/TreeWalker/commit/9af13d7))
* Packagist update ([1c994ae](https://github.com/lukascivil/TreeWalker/commit/1c994ae))
* Redundancy removed ([def0081](https://github.com/lukascivil/TreeWalker/commit/def0081))
* Removing unnecessary code ([74fcc5e](https://github.com/lukascivil/TreeWalker/commit/74fcc5e))
* Renaming the file ([e9d7dbe](https://github.com/lukascivil/TreeWalker/commit/e9d7dbe))
* retesting ([55a26a6](https://github.com/lukascivil/TreeWalker/commit/55a26a6))
* Retesting ([93d003f](https://github.com/lukascivil/TreeWalker/commit/93d003f))
* Revert "createDynamicallyObjects" ([30af89b](https://github.com/lukascivil/TreeWalker/commit/30af89b))
* Update composer.json ([458b207](https://github.com/lukascivil/TreeWalker/commit/458b207))
* Update README.md ([74f5322](https://github.com/lukascivil/TreeWalker/commit/74f5322))
* Update README.md ([1480f12](https://github.com/lukascivil/TreeWalker/commit/1480f12))
* Update README.md ([bb6e827](https://github.com/lukascivil/TreeWalker/commit/bb6e827))
* Update README.md ([2d311a0](https://github.com/lukascivil/TreeWalker/commit/2d311a0))
* Update README.md ([204f874](https://github.com/lukascivil/TreeWalker/commit/204f874))
* Update README.md ([15bdd03](https://github.com/lukascivil/TreeWalker/commit/15bdd03))
* Update README.md ([ee90535](https://github.com/lukascivil/TreeWalker/commit/ee90535))
* Update README.md ([5a600da](https://github.com/lukascivil/TreeWalker/commit/5a600da))
* Update README.md ([f00eb72](https://github.com/lukascivil/TreeWalker/commit/f00eb72))
* Update README.md ([806e8b6](https://github.com/lukascivil/TreeWalker/commit/806e8b6))
* Update README.md ([1bd3473](https://github.com/lukascivil/TreeWalker/commit/1bd3473))
* Update README.md ([4390d52](https://github.com/lukascivil/TreeWalker/commit/4390d52))
* Update README.md ([045223f](https://github.com/lukascivil/TreeWalker/commit/045223f))
* Update README.md ([56d94a3](https://github.com/lukascivil/TreeWalker/commit/56d94a3))
* Update README.md ([37f1ebd](https://github.com/lukascivil/TreeWalker/commit/37f1ebd))
* Update README.md ([8f49cd2](https://github.com/lukascivil/TreeWalker/commit/8f49cd2))
* Update README.md ([2155cd5](https://github.com/lukascivil/TreeWalker/commit/2155cd5))
* Update TreeWalker.php ([ac02932](https://github.com/lukascivil/TreeWalker/commit/ac02932))
