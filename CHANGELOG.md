# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Fixed

- Repair nullable setlist flags on non-Oracle databases (#187)

## [2.1.0] - 2026-12-02

### Added

- Add Shared Templates for Setlist PDF Exports (#159)
- Disambiguate Score Options When Adding to Setlist (#163)
- Consolidate Page Header Actions into a Collapsible Menu (#153)
- Add Query Scopes as Counterpart for Policies (#151)
- Add Search-Bar to Score Tables (#150)

### Changed

- Bump `nextcloud/ocp` package (#167)
- Bump `nextcloud/ocp` package (#160)
- Bump `nextcloud/ocp` package (#148)
- Extend GitHub Copilot Evironment and Add Initial Skills (#155)
- Update GitHub Copilot Instruction Files (#147)

### Fixed

- Fix Unreliable FolderCollectionVersion Saving in Setlist Sidebar (#171)
- Improve ToC Reactivity (#164)
- Webserver Independent Asset Serving (#158)

### Security

- Fix npm Audit (#168)
- Fix npm Audit (#161)
- Fix npm Audit (#157)
- Fix npm Audit (#149)

## [2.0.0] - 2026-10-30

### Added

- Add Coverage Tracking for the PHP Backend (#142)
- Add Audio Example Links to Scores (#135)
- Add Setlist History Tab for Scores (#134)
- Support Multiple Short Titles Per Score (#133)
- Add "Share to Messenger" Functionality to Setlists (#132)
- Add Support for NC35 (#117)

### Changed

- Improve Setlist Overview Sorting (#139)
- Redirect to New Setlist on Creation (#137)
- Improve Touch UX for Setlist PDF Export (#129)
- Overhaul ToC Generation for Print Output (#122)
- Bump `nextcloud/ocp` package (#130)
- Bump `nextcloud/ocp` package (#121)
- Bump `nextcloud/ocp` package (#118)
- Bump @nextcloud/eslint-config from 8.4.2 to 9.0.1 (#116)
- Bump pinia from 3.0.4 to 4.0.3 (#109)
- Bump @types/node from 26.0.1 to 26.6.3 (#108)
- Bump @ag-grid-community/locale from 35.2.0 to 36.2.0 (#107)
- Bump nextcloud/openapi-extractor in /vendor-bin/openapi-extractor (#106)
- Bump ag-grid-community from 35.1.0 to 36.2.0 (#111)
- Bump vue-tsc from 3.2.6 to 3.3.11 (#113)
- Bump @nextcloud/dialogs from 7.4.0 to 7.5.0 (#114)
- Bump vue from 3.5.39 to 3.5.43 (#115)
- Bump `nextcloud/ocp` package (#99)

### Deprecated

### Removed

- Drop Support for NC33 (#117)

### Fixed

- Remove Difficulty and Empty Comment Column from Compact Setlist View (#128)
- Fix Codecov Upload (#143)
- Fix AG Grid Theme Mode Detection (#120)

### Security

- Fix npm Audit (#131)
- Fix npm Audit (#104)

## [1.2.2] - 2026-08-28

### Fixed

- Ensure Visibility of Setlist Entry Menu (#102)

### Changed

- Fix npm Audit (#100)
- Bump `nextcloud/ocp` package (#93)

### Security

- Fix npm Audit (#94)

## [1.2.1] - 2026-08-04

### Changed

- Make Setlist Name Edit Action Explicit (#97)

## [1.2.0] - 2026-08-02

### Fixed

- Fix False Positive Overtime Highlights in Setlists (#92)

### Changed

- Save Setlist Details Directly Without Save Button (#95)

## [1.1.0] - 2026-07-25

### Fixed

- Make Columns Available for Setlist PDF Export Independently of View Mode (#87)

### Added

- Allow Editing Setlist Title (#88)

### Changed

- Bump `nextcloud/ocp` package (#86)

## [1.0.1] - 2026-07-08

### Fixed

- Make Router History Independent of App Path Settings (#83)

### Changed

- Bump `nextcloud/ocp` package (#69)
- Bump @types/node from 25.5.0 to 26.0.1 (#75)
- Bump vite-plugin-stylelint from 6.1.0 to 6.3.0 (#74)
- Bump swagger-typescript-api from 13.6.6 to 13.12.3 (#76)
- Bump @nextcloud/stylelint-config from 3.2.1 to 3.2.2 (#77)
- Bump @nextcloud/auth from 2.5.3 to 2.6.0 (#78)
- Bump @nextcloud/dialogs from 7.3.0 to 7.4.0 (#79)
- Bump nextcloud/coding-standard in /vendor-bin/cs-fixer (#70)

### Security

- Fix npm Audit (#81)

## [1.0.0] - 2026-07-26

### Added

- Add Support for NC34 (#12)

### Changed

- Bump `nextcloud/ocp` package (#66)

### Removed

- Drop Support for NC32 (#12)

### Security

- Fix npm Audit (#67)
- Fix npm Audit (#61)

## [0.9.1] - 2026-06-03

### Fixed

- Use the GEMA-Excel-Template for Setlist Exports (#63)
- Consider End Time for Setlist Future/Past Filter (#64)

## [0.9.0] - 2026-05-10

### Added

- Add a Compact View Mode for Setlists (#57)

### Security

- Fix npm Audit (#56)

## [0.9.0.] - 2026-05-08

### Added

- Add User Settings for Setlist Defaults (#54)
- Add GEMA Excel export to setlist page via refactored Export menu (#51)
- Enable Cell Text Selection (#45)
- Improve UI for Different Screen Sizes (#44)
- Icon-Only Header Actions on Narrow Screens (#46)

### Changed

- Handle Displaying of Non-Active Folder Collection Versions in Setlist Details (#53)
- Summarize Folder Collection Histories (#52)
- Drop `NcTextArea` Workaround (#47)
- Sort Scores by Title by Default (#43)
- Bump `nextcloud/ocp` package (#41)
- Bump `nextcloud/ocp` package (#36)
- Bump `nextcloud/ocp` package (#19)
- Bump `nextcloud/ocp` package (#15)
- Bump `swagger-typescript-api` from 13.2.16 to 13.6.5 (#27)
- Bump `vue-tsc` from 3.2.5 to 3.2.6 (#31)
- Bump `vue-router` from 4.6.4 to 5.0.4 (#29)
- Bump `@ag-grid-community/locale` from 35.1.0 to 35.2.0 (#32)
- Bump `vite-plugin-stylelint` from 6.0.4 to 6.1.0 (#30)
- Bump `@nextcloud/dialogs` from 7.2.0 to 7.3.0 (#28)
- Bump `@nextcloud/password-confirmation` from 6.0.3 to 6.1.0 (#25)
- Bump `rimraf` from 6.1.2 to 6.1.3 (#24)
- Bump `@vue/tsconfig` from 0.9.0 to 0.9.1 (#23)

### Fixed

- Fix Two UI Problems with ScoreBooks (#49)

### Security

- Fix npm Audit (#42)
- Fix npm Audit (#34)
- Fix npm Audit (#16)

## [0.7.0] - 2026-03-20

### Added

- First release
- Manage individual scores with rich metadata (composer, arranger, publisher, year, difficulty, and more)
- Organize scores into score books and folder collections
- Track version history of folder collections
- Build and manage setlists
- Categorize scores with tags
- Add comments to scores
- Limit write access to NextCloud user groups
