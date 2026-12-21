# CHANGELOG

## 4.2.5

### Version Summary

Maintenance release: fixes of the API under PHP 8, where the upload of a record with the API v3 and any API call made without the trailing slash of its route failed with a 500, and publication of the release images to Docker Hub.

- **Bug fixes**
  - PHRAS-4215: the upload of a record with the API v3 (`POST /api/v3/records/{base_id}/`) failed with a 500 ("count(): Argument #1 ($value) must be of type Countable|array, Symfony\Component\HttpFoundation\File\UploadedFile given"), by file as well as by URL. PHP 8 throws a `TypeError` where PHP 7 only raised a warning. The presence of the file and of the URL is now tested without `count()`. The same pattern is fixed in the upload of Prod and in the icon of a feed in Admin, which failed when a single `files` field was sent instead of `files[]`.
  - PHRAS-4215: an API call made without the trailing slash of its route (e.g. `GET /api/v1/records/{databox_id}/{record_id}/embed`, as sent by the Phraseanet SDK 0.9.x) failed with a 500 ("mb_strpos(): Argument #1 ($haystack) must be of type string, Closure given") instead of the 301 to the route with its trailing slash. The OAuth listener now handles the redirect of the router, and keeps the query string, including `oauth_token`.

- **Build**
  - PHRAS-4208: on a published release, the six Phraseanet images are built from the release tag and pushed to Docker Hub (`docker.io/alchemyfr`) and to the private ECR registry. The GitHub latest release is tagged `latest` on Docker Hub.

### Update Instructions

#### Phraseanet Upgrade

- **Phraseanet Migration Patch**:
  - No database migration in this release. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set, to set the version to 4.2.5:
    ```
    bin/setup system:upgrade
    ```

## 4.2.4

### Version Summary

Maintenance release: fixes of the scheduler, where every task failed right after it started, of the archive task, and of Expose in Prod: the Expose tab of the workzone, adding records to a publication, and the upload of the records to Expose.

- **Bug fixes**
  - PHRAS-4214: every scheduler task failed right after it started ("exec: exec: not found", exit code 127) and was restarted in a loop ("Process N failed" in the task-manager log), since 4.2.0. Symfony Process 7 runs an array command with `exec` itself, so the `exec` argument still added by the task manager became the program to run. The task command no longer starts with `exec`.
  - PHRAS-4214: phpexiftool 4.2.0 passes `-overwrite_original_in_place ` with a trailing space, which exiftool ignores, so it kept a `<file>_original` backup next to every file it wrote: in the hot folder, where the archive task then archived the backups in a loop (`_original_original...`), and in the subdefinitions storage when the metadata are written. The backup created by a write is now removed, and the archive task ignores the `*_original` and `*_exiftool_tmp` files.
  - PHRAS-4212: the Expose tab of the workzone in Prod was empty. Twig 3 does not make the macros imported in a parent block visible in a nested block, so the macros of the workzone are imported again in the block of the Expose tab. The lists of publications, assets and profiles returned by recent Expose versions (API Platform 4: `member` / `totalItems` instead of `hydra:member` / `hydra:totalItems`) are now read as well as the former format.
  - PHRAS-4212: dropping records on an Expose publication of the workzone did nothing: the browser blocked a request to `<expose>/<publication id>addElements/` ("CORS Missing Allow Origin", status 308). Since jQuery UI 1.12, `aria-expanded` is set on the tab and no longer on the tab panel, so the Expose tab was never detected as active and the drop was handled as a drop on a basket. The drop target now decides: records dropped on a publication are added with `/prod/expose/publication/add-assets`.
  - PHRAS-4212: the upload of records to Expose failed with a 403 when the access token had expired before the `exposeUpload` worker handled the message ("An error occurred when creating asset: status-code 403"). The worker tested the refresh token expiry on an undefined variable, so the token was never refreshed. The access token is now refreshed with the refresh token.

### Update Instructions

#### Phraseanet Upgrade

- **Phraseanet Migration Patch**:
  - No database migration in this release. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set, to set the version to 4.2.4:
    ```
    bin/setup system:upgrade
    ```

### Stack (Docker Compose and Helm)

- **Docker images tag**: `PHRASEANET_DOCKER_TAG=4.2.4`.

## 4.2.3

### Version Summary

Maintenance release: fixes in Prod for a 500 error with PHP 8 and for the date picker hidden behind the dialogs.

- **Bug fixes**
  - PHRAS-4210: opening Prod returned a 500 error ("Unsupported operand types: string * int" in `prod/index.html.twig`) when the stored width of the search panel (user setting `search_window`) was invalid (`NaN`, `Infinity` or empty). Such a value now falls back to the default width.
  - PHRAS-4211: the date picker did not show up in the advanced search and other dialogs. Since jQuery UI 1.13, an open dialog is moved above its overlay to `z-index: 2000`, the same value as the date picker, which stayed hidden behind it. The date picker is now above every dialog.

- **Admin**
  - User edition, API tab: the option "API access granted / revoked" is renamed "API application creation allowed / forbidden", which is what it controls (access to the developer space, to create and manage API applications). A notice says that forbidding it does not revoke the API tokens already created, and gives the `bin/console user:applications` commands to list and delete the user's applications.

### Update Instructions

#### Phraseanet Upgrade

- **Phraseanet Migration Patch**:
  - No database migration in this release. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set, to set the version to 4.2.3:
    ```
    bin/setup system:upgrade
    ```

### Stack (Docker Compose and Helm)

- **Docker images tag**: `PHRASEANET_DOCKER_TAG=4.2.3`.

## 4.2.2

### Version Summary

Maintenance release: PHP 8.5.14, atomic writing of the configuration files, and fixes of office document conversion and of the `records:add` command.

- **PHP 8.5.14**
  - PHRAS-4203: the Docker images are rebuilt on `alchemyfr/phraseanet-base:2.0.2`, pinned on PHP **8.5.14** (`php:8.5.14-fpm-trixie`). The 2.0.0 base image was built on the floating `php:8.5-fpm-trixie` tag.
  - The SAML service provider image (`phraseanet-saml-sp`) is pinned on `php:8.5.14-fpm-trixie` as well.

- **Bug fixes**
  - Office documents (docx, odt, xlsx, pptx) got no thumbnail or preview: Debian trixie now ships LibreOffice 26.8, which removed `unohelper.absolutize`, and unoconv 0.9.0 failed on every conversion. The base image 2.0.2 patches unoconv to use `uno.absolutize`.
  - The configuration files (`config/configuration.yml`, `config/configuration-compiled.php`) are written atomically (temporary file in the same directory, then rename), keeping the mode, owner and group of the existing file. A process reading them while another one rewrote them could see an empty file and fail with "Configuration compiled error" or a `Compiler::compile(null)` TypeError.
  - `bin/console records:add` crashed after the first file (Monolog 3 no longer has `addInfo()` / `addError()`), and its `--in-place` option never took effect. The same Monolog calls are fixed in the upgrade steps `Step31` and `Step35` and in the patch `390alpha13a`.

- **Tests and CI**
  - Seed script and manually triggered GitHub workflow `E2E (Cypress)` to run the Cypress suite end to end (see `tests/cypress/README.md`). The workflow waits for the workers before seeding, makes `www/thumbnails` writable by the containers, and uploads its artifacts with `actions/upload-artifact` v7 (Node 24). The whole suite (294 tests) passes on Chrome and Firefox.
  - CI: the setup container no longer installs Phraseanet while `init-test-install.sh` does it, both wrote the shared `config/` directory.

### Update Instructions

#### Phraseanet Upgrade

- **Phraseanet Migration Patch**:
  - No database migration in this release. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set, to set the version to 4.2.2:
    ```
    bin/setup system:upgrade
    ```

### Stack (Docker Compose and Helm)

- **Docker images tag**: `PHRASEANET_DOCKER_TAG=4.2.2`.
- **Base image**: `alchemyfr/phraseanet-base` 2.0.0 → 2.0.2 (PHP 8.5.14, LibreOffice 26.8 with the unoconv fix).

## 4.2.1

### Version Summary

Maintenance release: front-end libraries upgrade and fixes for the uploader pull mode and the download of files by URL on PHP 8.5 / Guzzle 7.

- **Front-end libraries upgrade**
  - PHRAS-4163: jQuery 1.11.3 → **3.7.1**, jQuery UI 1.10.4 / 1.12.1 → **1.13.3**
  - `jquery-migrate` 3.5 is bundled with jQuery (warnings muted), because jQuery Mobile 1.4.5 and third-party plugins still rely on APIs removed in jQuery 3.
  - The production client, Admin and common scripts no longer use the APIs removed in jQuery 3 (`.success()` / `.error()` on jqXHR, `.size()`, `.load(fn)`, `.context`, `.selector`).

- **Bug fixes**
  - PHRAS-4199: uploader pull mode with a recent uploader (API Platform 4):
    - commit list returned as `member` (instead of `hydra:member`)
    - assets returned as objects (`{"id": ...}`) as well as IRIs (`/assets/<id>`)
    - an error from the uploader token endpoint is now written to the worker log instead of crashing on a missing `access_token`
  - Files downloaded by URL were empty (the `save_to` option was removed in Guzzle 7, replaced by `sink`), so record creation failed in exiftool. This affected the uploader pull and push modes (create record worker), Prod upload by URL and record upload by URL in API V1 and V3.
  - PHRAS-4163: jQuery UI 1.12+ display issues
    - the label of icon-only buttons was displayed (e.g. "Close" on the dialog close button)
    - wrong offset on collapsed basket headers in the workzone

### Update Instructions

**Plugins and custom code**

- Custom JavaScript (plugins, custom homepages, templates) runs with jQuery 3. `jquery-migrate` restores most of the removed APIs (jqXHR `.success()` / `.error()` / `.complete()`, `.size()`...) but they should be replaced by `.done()` / `.fail()` / `.always()`, `.length`... Test your custom code before upgrading.

#### Phraseanet Upgrade

- **Phraseanet Migration Patch**:
  - No database migration in this release. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set, to set the version to 4.2.1:
    ```
    bin/setup system:upgrade
    ```

### Stack (Docker Compose and Helm)

- **Docker images tag**: `PHRASEANET_DOCKER_TAG=4.2.1`. No other change in the stack.


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.2.0...4.2.1

__

## 4.2.0

### Version Summary

Major platform upgrade: Phraseanet now runs on **PHP 8.5** with an up-to-date framework stack. This release contains breaking changes for plugins and custom code, see **Update Instructions** below.

- **Platform migration** (PHP 7.0 → 8.5):
  - Silex 1 → Silex 2 / Pimple 3 (maintained fork `alchemy/silex` 3.0), Symfony 7.4, Twig 3
  - Doctrine DBAL 3, Doctrine Migrations 3, Doctrine ORM 2.20
  - Guzzle 3/6 → Guzzle 7, PHPUnit 11
  - media libraries forks: phpexiftool 4, php-ffmpeg 1.4, imagine 1.5
  - Docker images rebuilt on `alchemyfr/phraseanet-base:2.0.0` (PHP 8.5)

- **Security**
  - PHRAS-4193: fix an unauthenticated remote code execution through the internal `/_fragment` route (YesWeHack #YWH-PGM6818-139). The HTTP fragment provider is no longer registered, nginx blocks `/_fragment` and strips the `X-Original-URL` / `X-Rewrite-URL` headers.
  - PHRAS-4195: nginx upgraded to 1.31.9 (NGINX2Root vulnerabilities: CVE-2026-123007, CVE-2026-123633, CVE-2026-123634, CVE-2026-121810, CVE-2026-113425).
  - The modify right is now required by Prod tools record actions, the Prod rotate tool and the API V1 story edition.
  - Escape the feed entry subtitle and the lightbox feed title (XSS).

- **New features**
  - PHRAS-4197: new **"API access"** right. Only users holding it (or administrators) can open Account > Developers to create API applications and tokens. Existing tokens keep working. The right is granted or revoked per user in Admin > Users > API tab.
  - SAML service provider container upgraded to **SimpleSAMLphp 2.5**. Its configuration now lives in the Phraseanet config dir, and sessions are stored in Redis.
  - End-to-end test suite (Cypress) run in Docker (`docker-compose.cypress.yml`).

- **Removed**
  - Flash uploader: the HTML5 uploader is always used.

- **Bug fixes**
  - Workers stuck on a half-open MySQL socket (edits not visible)
  - Worker queue permanently frozen by a hung child process (600 s limit and process reaping)
  - Infinite requeue loop on an orphaned subdefinition worker lock
  - PHRAS-4194: clearing a mono-valued field through metadata actions aborted the whole batch
  - HTTP 500 errors: download (session), Admin search engine page, API V1 record DELETE, API V2 `/orders/`, removal of a feed publisher
  - Embed returns 404 instead of 500 when the url is not a routable resource
  - Prod tools metadata tab when an exiftool query has no value
  - Worker manager general settings rendering
  - Empty lightbox filmstrip thumbnails
  - Substitution icons for OOXML (xlsx/docx/pptx) files

### Update Instructions

**Breaking changes: plugins and custom code**

- PHP **8.5** is required.
- Plugins must be compatible with Silex 2 / Pimple 3 (service providers), Twig 3 (templates) and Doctrine DBAL 3 (statement API). Plugins built for 4.1 must be updated before upgrading.
- A plugin whose manifest declares `maximum-phraseanet-version` lower than or equal to `4.2` is rejected (the maximum is exclusive).

**API access right**

The upgrade patch grants the new "API access" right to every administrator and to every owner of an existing API application, so nobody loses access to the Developers area. The accounts granted are written to the log at the end of the patch: review them after the upgrade.

#### Phraseanet Upgrade

- **Phraseanet Migration Patch**:
  - A migration script for the configuration file and the databases is available. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set:
    ```
    bin/setup system:upgrade
    ```

### Stack (Docker Compose and Helm)

- **Base image**: `alchemyfr/phraseanet-base` 1.4.0 → 2.0.0 (PHP 8.5)
- **nginx**: 1.27.2 → 1.31.9, `/_fragment` blocked and `X-Original-URL` / `X-Rewrite-URL` headers stripped
- **SAML SP** (`phraseanet-saml-sp`): rebuilt on `php:8.5-fpm-trixie` with SimpleSAMLphp 2.5. Its `config.php` is generated only if it does not exist yet.
  - Directories moved to the Phraseanet config dir:
    - `SAML_SP_CONFIG_DIR=./config/plugins/saml-authentication/`
    - `SAML_SP_CERT_DIR=./config/plugins/saml-authentication/cert/`
    - `SAML_IDP_METADATA_LOCAL_CONFIG_DIR=./config/plugins/saml-authentication/metadata/`
  - New variables:
    - `SAML_SECRET_SALT`: random value generated if empty
    - `SAML_ADMIN_PASSWORD`: random value generated if empty
    - `SAML_REDIS_HOST` / `SAML_REDIS_PORT`: SAML sessions in Redis, `redis-session` by default
- **Entrypoints**: the fpm and worker containers now handle the plugin initialization and `chown` races at startup.
- **New**: `docker-compose.cypress.yml` for the end-to-end tests.


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.26...4.2.0

__

## 4.1.26

## Version Summary
PHRAS-4190 : upgrade php base image version to 1.4.0

#### Phraseanet Upgrade

- **Phraseanet Migration Patch**:
  - A migration script for the configuration file is available. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set:
    ```
    bin/setup system:upgrade
    ```

### Stack (Docker Compose and Helm)

- no change

## 4.1.25

## Version Summary
PHRAS-4185 : upgrade php base image version to 1.3.0

#### Phraseanet Upgrade

- **Phraseanet Migration Patch**:
  - A migration script for the configuration file is available. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set:
    ```
    bin/setup system:upgrade
    ```

### Stack (Docker Compose and Helm)

- no change


## 4.1.24

## Version Summary
PHRAS-4184 : allow to disable php session upload progress
secure php sessions by adding disable php session upload progress env var

#### Phraseanet Upgrade

- **Phraseanet Migration Patch**:
  - A migration script for the configuration file is available. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set:
    ```
    bin/setup system:upgrade
    ```

### Stack (Docker Compose and Helm)

- Secure php sessions by adding disable `PHP_SESSION_UPLOAD_PROGRESS_ENABLED` env var set to `off` by default

## 4.1.23

## Version Summary
Fix thesaurus replacing a candidate by a Thesaurus value

#### Phraseanet Upgrade

- **Phraseanet Migration Patch**:
  - A migration script for the configuration file is available. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set:
    ```
    bin/setup system:upgrade
    ```

### Stack (Docker Compose and Helm)

- no change


## What's Changed
* PHRAS-4178 Prod Thesaurus - replacing a candidate generates Array to string conversion error by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4634


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.22...4.1.23

__

## 4.1.22

## Version Summary
Minor fix on suggested Value editing, fixing the Admin “collection suggested values” deletion behavior.

#### Phraseanet Upgrade

- **Phraseanet Migration Patch**:
  - A migration script for the configuration file is available. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set:
    ```
    bin/setup system:upgrade
    ```

### Stack (Docker Compose and Helm)

- no change

## What's Changed
* PHRAS-4179 Admin - collection Unable to delete suggested values by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4633


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.21...4.1.22

__

## 4.1.21

### Version Summary
 
- Fixes PHRAS-4167 by making permalink label sanitization (and filename export sanitization) treat + signs as separators, and by allowing the replacement character to be configured in `filename-sanitize-character: ""` (must be -, _, or +). 
  - Details :
Adapter::cleanLabel now accepts a sanitize character (validated against -, _, +) and collapses runs of whitespace or + into it; all three callers read it from the new keys in `configuration.yml` files `registry.actions filename-sanitize-character`.


- Adds Docker container log rotation configuration to the Phraseanet Compose stack by introducing per-service logging settings and exposing rotation parameters via .env.
  - Detail:
Add logging configuration (driver: "local", max-size, max-file) to many services in docker-compose.yml.
Introduce .env variables (DOCKER_LOG_MAX_SIZE, DOCKER_LOG_MAX_FILE) to configure log rotation limits.

- Preventing a runtime error when generating sharing links for records whose file type has no associated subdef group (e.g., “unknown type” such as a zip), ensuring share links still render without crashing.
  - Detail:
Add a null-check around the $databoxSubdefs->hasSubdef(...) call to avoid calling methods on null.

- Updates Phraseanet’s Docker build to use the newer alchemyfr/phraseanet-base:1.2.4 image, aligning with PHRAS-4172’s intent to resolve the libfdk AAC-related build/runtime issue via the rebuilt ffmpeg in the base image.
  - Details:
Bump alchemyfr/phraseanet-base from 1.2.3 to 1.2.4 for all multi-stage build targets (builder/setup/fpm/worker/saml-sp).

- Fixes security leak on the V3 subdef service callback endpoint’s file/log handling by moving output from a hardcoded logs directory to the configured worker temp directory, while sanitizing the received filename.
  - Details: Write received callback files into main.storage.worker_tmp_files (with trailing slash handling).
Sanitize the incoming filename (via basename() + remove_nonazAZ09()) before saving to disk.
Change logging from a single subdefgenerator.txt file to a daily subdefgenerator-YYYY-MM-DD.txt file.
  - Credit: Dylan Iffrig-Bourfa & Sébastien Sauty from Orange Cyberdefense SCRT Hacking Team. 

#### Phraseanet Upgrade

- **Phraseanet Migration Patch**:
  - A migration script for the configuration file is available. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set:
    ```
    bin/setup system:upgrade
    ```

### Stack (Docker Compose and Helm)

- Adds Docker container log rotation configuration


### What's Changed
* Readme update by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4620
* PHRAS-4166 bump ci action version by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4622
* PS-4166 bump build-push-action@v7 by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4623
* PHRAS-4172 fix libfdk aac error by @moctardiouf in https://github.com/alchemy-fr/Phraseanet/pull/4628
* PHRAS-4173 fix basket export after add/delete element by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4630
* PHRAS-4171 fix subdef service by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4629
* PHRAS-4170 : fix error on sharing link of unknown type files by @moctardiouf in https://github.com/alchemy-fr/Phraseanet/pull/4627
* PHRAS-4174 Add Docker log rotation configuration by @gjacobjn in https://github.com/alchemy-fr/Phraseanet/pull/4631


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.20...4.1.21

__

## 4.1.20

#### Phraseanet Upgrade

- **Phraseanet Migration Patch**:
  - A migration script for the configuration file is available. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set:
    ```
    bin/setup system:upgrade
    ```

### Stack (Docker Compose and Helm)

- Bump Phraseanet base image to 1.2.3

### Version Summary
 
- Bump Phraseanet base image to 1.2.3

### What's Changed

**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.19...4.1.20

__
## 4.1.19

#### Phraseanet Upgrade

- **Phraseanet Migration Patch**:
  - A migration script for the configuration file is available. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set:
    ```
    bin/setup system:upgrade
    ```


### Stack (Docker Compose and Helm)

- The RabbitMQ image version can be set in the .env file and updated to 4.1.0-management.
- Introducing a stack_management script, a shortcut for the stack only for Linux and macOS hosts.
- The Minimum required Docker and Docker compose version are now `docker >=27.3.1` and `compose >= 2.30.3`
- Defining Elasticsearch ulimits.

### Version Summary
 
- New API routes for retrieving a story from records.
- Bug fix on story title.
- ImageMagick policies are applied in the fpm container
 
## What's Changed
* PHRAS-4151_stories-reference-in-api by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4602
* PHRAS-4153: Rabbitmq : Update rabbitmq to 4.1.0 to fix CVE-2025-32433  by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4601
* PHRAS-4154 imageMagick policies management in FPM container by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4604
* PHRAS-4156 Redis image tag from env and others docker stacks fix by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4608
* PHRAS-4157 Add Elasticsearch ulimits inside docker-compose.datastores.yml by @gjacobjn in https://github.com/alchemy-fr/Phraseanet/pull/4612
* PHRAS-4158: Prod - Story -Story title is Nok when is not thumbtitle="1" by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4614
* PHRAS-4149 stack management by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4615


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.18...4.1.19

__ 
## 4.1.18

#### Phraseanet Upgrade

- **Phraseanet Migration Patch**:
  - A migration script for the configuration file is available. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set:
    ```
    bin/setup system:upgrade
    ```


### Stack (Docker Compose and Helm)

- no change

### Version Summary

- Installation process (bin/setup system:install) now aborts if the application and/or databox contain existing data. the option -f  also answer all questions for yes AND  force installation to continue even if DB table  already exist

## What's Changed
* PHRAS-4146 bin/setup system:install - abort app installation if mysql db is not empty by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4599


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.17...4.1.18

__
## 4.1.17

#### Phraseanet Upgrade

- **Phraseanet Migration Patch**:
  - A migration script for the configuration file is available. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set:
    ```
    bin/setup system:upgrade
    ```


### Stack (Docker Compose and Helm)

- no change

### Version Summary

- Expose-cli Add sort capabilities inside an Expose publication, sort is performed by Expose.
- Change on Thesaurus Search - add content operator for search in editing.
- Minor change on translation.
- Report fix when exporting with date based on. 
- Change process on expiring-right.


## What's Changed
* PHRAS-4131 prod - expose-cli - Sort record (assets) inside an expose publication by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4588
* PHRAS-4131: add loader on set order window and when validate by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4590
* PHRAS-4135: Prod - Thesaurus Search - add content operator for search in editing and workzonethesaurus search add content operator by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4589
* PHRAS-3416 phraseanet translations by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4591
* PHRAS-4138 empty field restricted thesaurus by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4592
* PHRAS-3416 phraseanet translations by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4593
* PHRAS-4141-Report-updated_at-mismatch by @gjacobjn in https://github.com/alchemy-fr/Phraseanet/pull/4597
* PHRAS-4140_sb-filter-for-expiringrights by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4594


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.16...4.1.17

__
## 4.1.16

### Update Instructions

**Update: Docker Compose Stack Version Bump for MariaDB**

This update includes a version bump for MariaDB within our Docker Compose stack to incorporate the latest improvements and fixes.

**Issue:**
Docker Compose does not cleanly stop MySQL by default, which can lead to errors when restarting the database after an update. Reference: [MariaDB Docker Issue #185](https://github.com/MariaDB/mariadb-docker/issues/185).

**Solution:**
To cleanly stop MariaDB with Docker Compose, use the following command:
```bash
dc exec db /usr/bin/mysqladmin -uroot -p shutdown
```

**Recommendation:**
Performing a database backup is recommended before starting the update procedure. Utilize the `db-backup` profile included in the `docker-compose.tools.yml` file for this purpose.

**New Feature:**
An environment variable `MARIADB_AUTO_UPGRADE` is now set to `1` (activated) by default to automate the upgrade of the MariaDB system tables. This upgrade process, executed via [mariadb-upgrade](https://mariadb.com/kb/en/mariadb-upgrade/), updates system tables to enable new features but may restrict some downgrade options. Unless the environment variable `MARIADB_DISABLE_UPGRADE_BACKUP` is set, a backup of the system tables will be created as `system_mysql_backup_*.sql.zst` in the top level of the data directory to assist in any required downgrades.

**Caution:**
The provided MariaDB container in the Docker Compose stack is not ready for production as-is and requires adjustments. It is recommended to use an external, redundant service for the primary datastore.

#### Steps to Follow for Updating Docker Compose Stack:

1. Perform a backup of the application box and all databases published on your MariaDB server.
2. Stop the MariaDB server using the command (adapt it with your credentials):
   ```bash
   dc exec db /usr/bin/mysqladmin -uroot -p shutdown
   ```
3. Take down the Docker stack with:
   ```bash
   dc down
   ```
4. Deploy the new Docker stack version.
5. Start your stack with:
   ```bash
   dc up -d
   ```

**Note:** `dc` is a bash function aliasing `docker compose` with `.env` and `.env.local` values merged. See the [README.md](https://github.com/alchemy-fr/Phraseanet/blob/master/README.md#using-a-envlocal-method-for-custom-env-values) for more details.

#### Phraseanet Upgrade

- **Phraseanet Migration Patch**:
  - A migration script for the configuration file is available. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set:
    ```
    bin/setup system:upgrade
    ```


### Stack (Docker Compose and Helm)

- **MariaDB**: Bumped to 10.11.4

### Version Summary

- Bump MariaDB
- Fix issue on CSRF
- Fix issue on export title choice in pusher case

## What's Changed
* PHRAS-4129 : account page - collections request - CSRF error by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4585
* PHRAS-4130 : upgrade mariadb to 5.11.11 by @moctardiouf in https://github.com/alchemy-fr/Phraseanet/pull/4586
* PHRAS-4115 Export window - Save File name choice case download_async by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4583
* PHRAS-4127 add mysql timeout env by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4584


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.15...4.1.16

__
## 4.1.15

### Update Instructions

- **Migration Patch**:
  - A migration script for the configuration file is available. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set:
    ```
    bin/setup system:upgrade
    ```

### Version Summary
- The naming preference of exported file names is preserved in the session.
- Fixed status bit on persisted user's query.
- Fixed issue with expose enabled publication during creation.

### What's Changed
* PHRAS-3416 Phraseanet Translation by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4578
* PHRAS-4123 : Prod - status preference saved : gives wrong answer after re-authentication by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4579
* PHRAS-4115 Prod - Export window - Save File name choice made by the user by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4577
* PHRAS-4126 : Prod - Expose-cli - This not possible to "enabled" a publication during publication creation by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4580


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.14...4.1.15

__
## 4.1.14

### Update Instructions

- **Migration Patch**:
  - A migration script for the configuration file is available. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set:
    ```
    bin/setup system:upgrade
    ```

### Version Summary
  - Correcting issue in patch 4111phras4106 where an error occurs if type is absent in IDP providers.


### What's Changed
* PHRAS-4120: bin/system upgrade - Upgrade fails on 4111phras4106 patch by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4574


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.13...4.1.14

__
## 4.1.13

### Update Instructions

- **Migration Patch**:
  - A migration script for the configuration file is available. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set:
    ```
    bin/setup system:upgrade
    ```

### Version Summary
  - `.env` documentation improvements.
  - Remove www/.htacess from docker stack.
  - Remove Nginx access status.

### What's Changed
* PHRAS-4117 remove gateway /status and /ping page direct access by @moctardiouf in https://github.com/alchemy-fr/Phraseanet/pull/4571
* PHRAS-4119 exclude www/.htaccess file form docker stack in https://github.com/alchemy-fr/Phraseanet/pull/4573


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.12...4.1.13

__
## 4.1.12

### Update Instructions

- **Migration Patch**:
  - A migration script for the configuration file is available. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set:
    ```
    bin/setup system:upgrade
    ```

### Version Summary
  - Base image bump for Video encoding fix and newrelic agent installation
  - take in account default language setup in configuration.
  - `.env`file documentation improvement.

### Stack (Docker Compose and Helm)

- **Phraseanet Base Image**: Bumped to 1.2.2

### What's Changed
* PHRAS-4109: Language : Secure cookie seems to be always needing HTTPS by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4566
* PHRAS-4112 bump base image to 1.2.1 / fix MP4Box by @moctardiouf in https://github.com/alchemy-fr/Phraseanet/pull/4567
* PHRAS-4114 newrelic install fix by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4569
* PHRAS-4111: Default language in the configuration file not taken into account on the homepage. by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4570


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.11...4.1.12
__
## 4.1.11

### Update Instructions

- **Migration Patch**:
  - A migration script for the configuration file is available. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set:
    ```
    bin/setup system:upgrade
    ```

### Version Summary
  - Base image bump
  - Openid ignore IDP group to Phraseanet model mapping when groups is not defined
  - Nginx Http request quota Can be set

### Stack (Docker Compose and Helm)

- **Phraseanet Base Image**: Bumped to 1.2.0.
- **Nginx**:  adding quota on https requests, set it with environnements variables.

### What's Changed
* PHRAS-4106 ignore openid groups by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4561
* PHRAS-4093  Adding in UFRAW in Phraseanet base Image by @moctardiouf in https://github.com/alchemy-fr/Phraseanet/pull/4562
* PHRAS-3588 Implement http request quota by type by @moctardiouf in https://github.com/alchemy-fr/Phraseanet/pull/4564
* PHRAS-4108 Openid : add claims mapping and groups filtering by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4563


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.10...4.1.11
__
## 4.1.10

### Update Instructions

- **Migration Patch**:
  - A migration script for the configuration file is available. Run the following command in the setup container with Docker if the environment variable `PHRASEANET_UPGRADE=1` is set:
    ```
    bin/setup system:upgrade
    ```

### Version Summary

- **Bump Phraseanet Base Image to 1.1.0**:
  - OS version updated.
  - Bumped `Popeler` dependency .
  - Added missing `ufraw` dependency .

- **Updated Components**:
  - **RabbitMQ**: Upgraded to version 3.8.34.
  - **Nginx**: Updated to the latest stable release, 1.27.2.

- **Security Fixes**:
  - Fixed CSRF vulnerability in the userProfile endpoint.
  - Addressed XSS injection vulnerability in the user profile.
  - Corrected HTML injection in notification emails.

- **Other Updates**:
  - Updated translations.

### Stack (Docker Compose and Helm)

- **Phraseanet Base Image**: Version bumped.
- **RabbitMQ**: Version bumped.
- **Nginx**: Version bumped.
- **Helm Updates**:
  - Added `nodeSelector` property to all charts except for the DB pod.
  - `imagePullPolicy` can now be set from `values.yaml`.
  - Release details: [Helm chart release 0.47.0](https://github.com/alchemy-fr/alchemy-helm-charts-repo/releases/tag/phraseanet-0.47.0)

### What's Changed
* PHRAS-3416 : fix string in admin create subdef by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4534
* PHRAS-3416 create subdefinition localisation by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4537
* PHRAS-4094 Bump rabbitMQ version to 3.8.34 by @gjacobjn in https://github.com/alchemy-fr/Phraseanet/pull/4546
* PHRAS-4090:Prod - expose-cli - publication - publication description is Nok by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4536
* Fix for phraseanet-saml-sp image build in Dockerfile by @gjacobjn in https://github.com/alchemy-fr/Phraseanet/pull/4543
* PHRAS-4100 Php upload tmp directory  by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4553
* PHRAS-4079 Bump base image 1.1.0 by @moctardiouf in https://github.com/alchemy-fr/Phraseanet/pull/4554
* PHRAS-3857 : Check CSRF token on account by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4556
* PHRAS-4103 Prod xss check by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4555
* PHRAS-4088: improving Job ack in workerRunningJob  by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4535
* fix typo by @tacman in https://github.com/alchemy-fr/Phraseanet/pull/4552
* PHRAS-4104 Nginx bump 1.27.2 by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4557
* PHRAS-4101: Update Range for Subdefinition Image Sizes by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4558

### New Contributors
* @tacman made their first contribution in https://github.com/alchemy-fr/Phraseanet/pull/4552

**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.9...4.1.10

___
## 4.1.9

### Update instructions

- Migration patch: 
  - Migration script for configuration file
 
 `bin/setup system:upgrade`, ran by setup container with Docker if env `PHRASEANET_UPGRADE=1 ` 

### Version summary
 - Fix for Verisign PDF 
 - Expiring right to core 
 - New Api endpoint admin 
  
### Stack (docker compose and helm)

 - No change

### What's Changed
* PHRAS-4083_searchraw-limit-offset-to-result by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4528
* PHRAS-4082: Github action - Check the push image method by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4530
* PHRAS-4086_pdftotext-exception by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4532
* PHRAS-4078_ExpiringRight-to-core by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4526
* PHRAS-4085_data-volumes-api by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4529


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.8...4.1.9

___
## 4.1.8

### Update instructions

- Migration patch: 
  - Migration script for configuration file
 
 `bin/setup system:upgrade`, run by setup container with Docker if env `PHRASEANET_UPGRADE=1 ` 

### Version summary
  
- This a final release of 4.1.8 
- expose-cli : search publication
- expose-cli : label fields override sent to Expose assets description
- expose-cli : refresh token interval is taken into account for access token 
- expose-cli: asset description sends webvtt with language tag 
- multi metadata source for bin/console `records:rescan-files-metadata`
- auto canceling worker jobs started from 48 hours - cancellation by the record edit worker
- minor fixes  
  
### Stack (docker compose and helm)
    
   - Build of Phraseanet image has been updated with a "Phraseanet base image" available on dockerhub


### What's Changed
* PHRAS-4058 Admin - workermanager default filter since 3 days by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4507
* PHRAS-4064 Fix worker plugin install as app by @moctardiouf in https://github.com/alchemy-fr/Phraseanet/pull/4508
* PHRAS-4042 Fix language in webvtt field uploaded to expose by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4510
* PHRAS-4065 Worker record-actions compute date error by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4511
* PHRAS-4068 Prod - expose-cli - field mapping - store a field label in expose mapping configuration by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4514
* PHRAS-4068 Expose fix field mapping bc break by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4517
* PHRAS-4063 Phraseanet - Keycloack - refresh token implementation for expose-cli by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4512
* PHRAS-4070 Rescan meta multi sources in bin/console records:rescan-files-metadata by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4516
* PHRAS-4069 Prod - expose cli - search publication and parent publication by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4515
* PHRAS-4069 Translation for publication search by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4519
* PHRAS-4073 Register form - improvement -  html sanitization by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4520
* PHRAS-4067 Admin - dashboard - 500 error by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4513
* PHRAS-4062 Admin users delete and request improvement by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4509
* PHRAS-4018 Admin- inspector - delete application by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4521
* PHRAS-4056 Fix non escaped path error in sed by @moctardiouf in https://github.com/alchemy-fr/Phraseanet/pull/4524
* PHRAS-4077 bin/report : add group by field into download reports by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4525

**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.8-rc12...4.1.8

___
## 4.1.8-rc12

### Update instructions

- Migration patch: 
  - Migration script for configuration file
 
 `bin/setup system:upgrade`, ran by setup container with Docker if env `PHRASEANET_UPGRADE=1 ` 

### Version summary
  
 - OpenId SSO support
 - Bug fix 
 - Record log doc improvement report 
  
### Stack (docker compose and helm)
    
   - Redis native session support

### What's Changed
* PHRAS-4041:Prod - matomo - Field display - improve rendering of Matomomediametrics by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4497
* PHRAS-3416 Local for worker jobs by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4499
* PHRAS-4056 Change imagemagick version and config file path by @moctardiouf in https://github.com/alchemy-fr/Phraseanet/pull/4500
* PHRAS-4049 Memory allocation error - validation reminder worker in a cron job - Allowed memory size by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4495
* PHRAS-4042 Multilingue webvtt sent to expose by @4rthem in https://github.com/alchemy-fr/Phraseanet/pull/4502
* PHRAS-4060 Webhook - error - stay in running status by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4506
* PHRAS-4059 Prod - user account - application cannot be deleted by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4503
* PHRAS-4053 Redis native session support by @moctardiouf in https://github.com/alchemy-fr/Phraseanet/pull/4505
* PHRAS-4045 Log - stdout - fix error on worker passed to igorw\get_in() by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4496
* PHRAS-3960 bin/console clean:user - user deletion issue on --usertype=appowner by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4494
* PHRAS-4057 Log_doc - report mark as "cancel" for running_job entry by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4501
* PHRAS-4007 Auth provider - add keycloak provider - openid by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4462

**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.8-rc11...4.1.8-rc12
___
## 4.1.8-rc11

### Update instructions

- Migration patch: 
  - Migration script for configuration file
 
 `bin/setup system:upgrade`, ran by setup container with Docker if env `PHRASEANET_UPGRADE=1 ` 

### Version summary
  
 - Fix plugin install in new base image
 - Minor fix 
  
### Stack (docker compose and helm)
    
   - Build of Phraseanet image has been updated with a "Phraseanet base image" available on dockerhub

## What's Changed
* PHRAS-4005 fix missing plugin installation by @moctardiouf in https://github.com/alchemy-fr/Phraseanet/pull/4490
* PHRAS-3416 localisation by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4488
* PHRAS-4033 fix timeline history for writemetadata and subdefinition by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4491
* PHRAS-4033 fix timeline icone position by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4492


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.8-rc10...4.1.8-rc11
___
## 4.1.8-rc10

### Update instructions

- Migration patch: 
  - Migration script for configuration file
 
 `bin/setup system:upgrade`, ran by setup container with Docker if env `PHRASEANET_UPGRADE=1 ` 

### Version summary
  
 - Prod (GUI), Built subdefinition and write metadata now appear in record history 
 - Os Version bump in Phraseanet container to Debian 11
 - Minor Fix 
  
### Stack (docker compose and helm)
    
   - Build of Phraseanet image has been updated with a "Phraseanet base image" available on dockerhub

## What's Changed
* PHRAS-4039 Webhook - enrich the webhook answer by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4485
* PHRAS-4031 Prod - Upload - quarantaine tab - substitued image remains in the interface by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4486
* PHRAS-4005 - update containers os by @moctardiouf in https://github.com/alchemy-fr/Phraseanet/pull/4464
* PHRAS-4038 : Phraseanet - 403 on two prod pages opened simutaniously by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4484
* PHRAS-4033 Log_docs - log subdefinition build and write metadata - WorkerRunningJobs by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4482
* PHRAS-3416 translation for 4.1.8-rc10  by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4487


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.8-rc9...4.1.8-rc10

___
## 4.1.8-rc9

### Update instructions

- Migration patch: 
  - Migration script for configuration file
 
 `bin/setup system:upgrade`, run by setup container with Docker if env `PHRASEANET_UPGRADE=1 ` 

### Version summary
  
 - Prod GUI, displayed facets improvements
 - Fix session duration in redis 
 - Object inspector improvement
 - Fix collation for MYSQL8
  
### Stack (docker compose and helm)
    
   - Add a new docker compose configuration  files `docker-compose-alternatives.yml `to extend testing capabilities
   - Add mysql8 profiles in docker-compose, for alternatives SGBD for testing.

## What's Changed
* PHRAS-3975 : Prod - Facets - Facets' values are truncated at the 20th character-extend by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4459
* PHRAS-4011 : Moving cmd from console to setup - system:clear-cache system:clear-session by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4460
* PHRAS-4000 : Write meta in subdefinition - DPI define in subdefinition setting is not written by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4461
* PHRAS-4012 : bin/console records:writemetadatas by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4463
* PHRAS-4019: Session expires with the php default value by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4466
* PHRAS-4022 setup optim by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4467
* PHRAS-4018: admin - object inspector - more informations about a record by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4465
* PHRAS-4018_object_inspector_translate by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4468
* PHRAS-4024: worker  - job in error - filling finished column by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4469
* PHRAS-4025_RecordsActionsWorker-setfield by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4470
* PHRAS-4019: fix destroy redis session handler by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4471
* PHRAS-4021: Api - migration script - instance_id - monitor endpoint improvement by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4472
* PHRAS-4028 Emited webhook content-type application/json by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4474
* PHRAS-4026 : js error on "change password" by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4475
* PHRAS-4018: admin inspector log_docs by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4476
* PHRAS-4010 Add mysql8 as alternative datastore by @moctardiouf in https://github.com/alchemy-fr/Phraseanet/pull/4477
* PHRAS-4010 Fix collation with mysql8  by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4479
* PHRAS-4028 webhook in POST by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4480
* PHRAS-4023 hcaptcha in Phraseanet by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4473


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.8-rc8...4.1.8-rc9

___
## 4.1.8-rc8

### Update instructions

- Migration patch: 
  - Migration script for configuration file
 
 `bin/setup system:upgrade`, ran by setup container with Docker if env `PHRASEANET_UPGRADE=1 ` 

### Version summary
  
 - Phraseanet translator thesaurus based improvement 
 - Photo editor plugin improvement this is now possible to define crop preset setting by databox 
 - documentary field can be restricted to a suggested values and thesaurus 
  
### Stack (docker compose and helm)
    
   -  CSP move source of values source from  to gateway container,  now .env (docker compose) and values (helm) are only for override them 
   -  Download async add setup to Helm 
   -  Helm deploiement include in this repository is deprecated, the new offical source is here https://github.com/alchemy-fr/alchemy-helm-charts-repo/tree/main/charts/phraseanet
   - New optional docker-compose file for limiting phraseanet's containers host resources usage with docker compose

## What's Changed
* PHRAS-3942 fix typo .env documentation  by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4404
* PHRAS-3943_download-report-tabnames by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4406
* PHRAS-3946_download-async-one-file by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4408
* PHRAS-3940 translator-group-jobs by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4409
* PHRAS-3917 Prod - home redirection when session end - catch more 403 by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4399
* PHRAS-3770 quarantine-enhancement  by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4352
* PHRAS-3949_photo-editor-cant-save by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4411
* PHRAS-3950 bin/maintenance clean never connected users by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4412
* PHRAS-3668 happyscribe autosubtitle by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4405
* PHRAS-3770: generate translation by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4414
* PHRAS-3416 phraseanet localization by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4415
* PHRAS-3668 subtitle notification by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4416
* PHRAS-3520_stamper-enhance by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4385
* PHRAS-3668 fix incomplete translation by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4418
* Phras 3416 phraseanet localization by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4419
* PHRAS-3945 move pusher configuration by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4413
* PHRAS-3966 admin - users list - add filter for "users with api application" by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4422
* PHRAS-3966 admin users filter translation by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4424
* PHRAS-2069 rescan file metadata command by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4420
* PHRAS-3945 download async config change by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4423
* PHRAS-3944_malformed-web-vtt by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4407
* PHRAS-3958_download-one-asset by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4425
* PHRAS-3777: Cleanup of old keys in configuration.yml - migration patch by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4427
* PHRAS-3768_feedback-report-per-record by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4421
* PHRAS-3777 clean unused setting in configuration.yml by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4429
* PHRAS-3947: Prod - Editing - restrict field content to thesaurus and or suggested values by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4426
* PHRAS-3967: Translator - Move translator configuration in config/configuration.yml by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4428
* PHRAS-3997 translation field content restriction option by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4432
* PHRAS-3976_quickfix_418RC8PHRAS3768 by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4435
* PHRAS-3195 : Stop to generate metadata writing event on story creation or representation definition by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4433
* PHRAS-3520 : patch for stamp by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4434
* PHRAS-3976 BasketElements table add column and index by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4436
* PHRAS-3957: editing: search in thesaurus, from the th zone by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4430
* PHRAS-3980 custom worker by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4438
* PHRAS-3981_create-field-fails by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4439
* PHRAS-3980 cmd container by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4440
* PHRAS-3982_report-feedback-enhance by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4441
* PHRAS-3978 phraseanet translation  by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4442
* PHRAS-3974_stamper-enhance-2 by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4437
* PHRAS-3988_feedback-report-same-record by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4444
* PHRAS-3991: pre upgrade backup WIP by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4445
* PHRAS-3979: fix bin/maintenance cleaner  by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4443
* PHRAS-3990_feedbackReport-stamper-doc by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4447
* PHRAS-3996_legacy-download-remove-excel by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4449
* PHRAS-3995: Admin - worker - job queue - average duration by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4448
* PHRAS-3997 clear cache before play upgrade by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4451
* PHRAS-3999: admin - databases - subdefinition - error 400 and 500 when create subdefinition by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4452
* PHRAS-3994: clean user - email send to customer - date is wrong by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4446
* PHRAS-3722 : bin/console records:build-subdef by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4450
* PHRAS-3987_stamper-text-shadow by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4454
* PHRAS-3993-fix-maintenance-mode : set as function by @moctardiouf in https://github.com/alchemy-fr/Phraseanet/pull/4453
* PHRAS-3416 phraseanet localization by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4455
* PHRAS-3403 set docker containers resource limits by @moctardiouf in https://github.com/alchemy-fr/Phraseanet/pull/4456
* PHRAS-3955 release 4.1.8 rc8 by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4431
* PHRAS-4006 : expose-cli should relog if refresh_token expire by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4457


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.8-rc7...4.1.8-rc8

___
## 4.1.8-rc7

### Update instructions

- Migration patch: 
  - Migration script for configuration file, (backup it is  recommended).
  - Doctrine migration for updating databases scheme, (backup it is  recommended). 
 
`bin/setup system:upgrade`, ran by setup container with docker if env `PHRASEANET_UPGRADE=1 ` 

### Version summary
  
 - Matomo Media metrics integration.
 - Phrasea Expose client improvements. 
 - CSRF Security fix.
 - Substitution is now available for all sub definitions.
 - SMTP, TLS 1.0 deprecation, TLS is now the version by default in version 1.2.
 - When image contains transparency, background color can be forced to a specific color.
  
### Stack (docker compose)
    
   -  It is not possible to define Custom CSP

### What's Changed

* PHRAS-3914 Lightbox - mobile fix matomo url by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4377
* PHRAS-3892 set content security policies (csp) as env vars by @moctardiouf in https://github.com/alchemy-fr/Phraseanet/pull/4375
* PHRAS-3852_tiff-background-color by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4376
* PHRAS-3909 : Prod - Expose cli - load more publications - add pagination by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4379
* PHRAS-3416 phraseanet-localization by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4380
* PHRAS-3913 Prod - Shared Baskets - validation - Need to apply rights twice by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4378
* PHRAS-3857 Check CSRF token on Prod and Admin forms by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4361
* PHRAS-3061 Admin - subview definition - missmatch error between value set in form and slider limit by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4389
* PHRAS-3894 : bin/maintenance clean: - Removing BETA prefix and Memory leak by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4391
* PHRAS-3921 prod - expose-cli - became compatible with Phrasea V3 keycloak and fix by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4384
* PHRAS-3929  Compose Set redis version For SAML container by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4390
* PHRAS-3930 matomo media tracking by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4393
* PHRAS-3921 expose-cli oauth token uri compatibility v2 v3 and asset title set  by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4392
* PHRAS-3933 prod - 403 "invalide search token" - after "video tools" openning by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4394
* PHRAS-3922 show the button stop on phraseanet service pull process and feedback reminder by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4397
* PHRAS-3928_download_async by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4386
* PHRAS-3939 : fix order create basket by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4401
* PHRAS-3900 Check TLS version use for email SMTP sending - TLS 1.0 of 1.1 deprecation by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4382
* PHRAS-3931_phraseanet_local_id_in_api by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4400
* PHRAS-3934 fix videotools subtitle timeline by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4398
* PHRAS-3935 :  phraseanet_local_id became instance_id by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4396
* PHRAS-3918_subdef-substituable-setting by @jygaulier in https://github.com/alchemy-fr/Phraseanet/pull/4381


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.8-rc6...4.1.8-rc7

___
## 4.1.8-rc6

### Update instructions

- Migration patch: yes, so primary datastore require a backup before performing an update
- Elasticsearch index action : a "drop", "create", "populate" of elasticsearch index can be usefull.

### Version summary
  
 - bugfix an minor improvement (todo)

### Stack (docker compose)

 - PHP setting improvement 
 - FPM setting improvement 
 
### What's Changed

* PHRAS-3893 prod - advanced search - control calendar missing for created_on and updated_on by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4360
* PHRAS-3785 update composer dependencies for imagine by @moctardiouf in https://github.com/alchemy-fr/Phraseanet/pull/4362
* PHRAS-3252 Prod - Export - The captions are not being sent when doing an export by email by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4363
* PHRAS-3387 php fpm optimization by @moctardiouf in https://github.com/alchemy-fr/Phraseanet/pull/4364
* PHRAS-3890: Admin - add "auth failure" - display and purge auth failure - only for super U by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4368
* PHRAS-3903 Admin - object inspector - record index debug tools by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4369
* PHRAS-3904 Add server port on fastcgi https conf by @moctardiouf in https://github.com/alchemy-fr/Phraseanet/pull/4370
* PHRAS-3416 phraseanet localization by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4371
* PHRAS-3826 add mask password argument by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4372
* PHRAS-3889 Worker - metadata write - mime/type whitelist - write metadatas only on whitelisted files by @aynsix in https://github.com/alchemy-fr/Phraseanet/pull/4366
* PHRAS-3901 release version 4.1.8-rc6 by @nmaillat in https://github.com/alchemy-fr/Phraseanet/pull/4365
* PHRAS-3910 fix redis php extension build by @moctardiouf in https://github.com/alchemy-fr/Phraseanet/pull/4373


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.8-rc5...4.1.8-rc6

___
## 4.1.8-rc5

### Update instructions

- Migration patch: no patch to play, just run upgrade for bump version 
- Elasticsearch index action : none

### Version summary
  
 - bugfix an minor improvement (todo)

### Stack (docker compose)

 - Extend csp for GA-4 (todo)
 
### What's Changed

* PHRAS-3882 admin - workers - filter "consumed queue" in https://github.com/alchemy-fr/Phraseanet/pull/4347
* PHRAS-3884 translation and advanced search field name in https://github.com/alchemy-fr/Phraseanet/pull/4348
* PHRAS-3416 phraseanet localization in https://github.com/alchemy-fr/Phraseanet/pull/4350
* PHRAS-3796 bin/setup check:system - download , lazaret, wrong repo is checked in https://github.com/alchemy-fr/Phraseanet/pull/4349
* PHRAS-3851 Untranslated terms : in Notifications, Detailed View, Map by in https://github.com/alchemy-fr/Phraseanet/pull/4351
* PHRAS-3416 phraseanet localization in https://github.com/alchemy-fr/Phraseanet/pull/4353
* PHRAS-3887 google analytics 4 by in https://github.com/alchemy-fr/Phraseanet/pull/4354
* PHRAS-3884 advanced search sort field by label by in https://github.com/alchemy-fr/Phraseanet/pull/4355
* PHRAS-3870_record-action-example by in https://github.com/alchemy-fr/Phraseanet/pull/4334
* PHRAS-3891 CSP policies for matomo cloud  and newrelic by in https://github.com/alchemy-fr/Phraseanet/pull/4358
* PHRAS-3891 adding CSP in https://github.com/alchemy-fr/Phraseanet/pull/4359


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.8-rc4...4.1.8-rc5

___
## 4.1.8-rc4

### Update instructions

- Migration patch: no patch to play, just run upgrade for bump version 
- Elasticsearch index action : none  

### Version summary
  
- bugfix an minor improvement 

### Stack (docker compose)

 - Extend csp for geolocalisation


 ## What's Changed
* PHRAS-3877 Fix csp for geonames, mapbox , prod  in https://github.com/alchemy-fr/Phraseanet/pull/4339
* PHRAS-3878 fix jq to latest working commit by in https://github.com/alchemy-fr/Phraseanet/pull/4340
* PHRAS-3881_browse-thesaurus-in-editing in https://github.com/alchemy-fr/Phraseanet/pull/4342
* PHRAS-3876 Prod - Create - Story Title fix in https://github.com/alchemy-fr/Phraseanet/pull/4343


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.8-rc3...4.1.8-rc4

___
## 4.1.8-rc3

### Update instructions

- Migration patch: no patch to play, just run upgrade for bump version 
- Elasticsearch index action : none  

### Version summary
  
- bugfix an minor improvement

### Stack (docker compose)

 - no change
   
## What's Changed
* PHRAS-3859 fix gateway fastcgi https default value in https://github.com/alchemy-fr/Phraseanet/pull/4329
* PHRAS-3860 bin/console user:edit in https://github.com/alchemy-fr/Phraseanet/pull/4328
* PHRAS-3855 Prod - Facettes : color html tags in https://github.com/alchemy-fr/Phraseanet/pull/4330
* PHRAS-3860 Sync phraseanet root account info in https://github.com/alchemy-fr/Phraseanet/pull/4331
* PHRAS-3409: Prod - Edit : A user that have no right is bloqued when trying to edit in https://github.com/alchemy-fr/Phraseanet/pull/4332
* PHRAS-3872 prod- printed pdf - title content encoding in https://github.com/alchemy-fr/Phraseanet/pull/4336
* PHRAS-3873: prod -advance search - field , leave only label and real field name in https://github.com/alchemy-fr/Phraseanet/pull/4335
* PHRAS-3869: secure locale cookie in https://github.com/alchemy-fr/Phraseanet/pull/4333
* PHRAS-3874 Prod - tools - subdefinition tab - use subdefintion label in https://github.com/alchemy-fr/Phraseanet/pull/4337


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.8-rc2...4.1.8-rc3


___
## 4.1.8-rc2

### Update instructions : 

- Migration patch: no patch to play, just run upgrade for bump version 
- Elasticsearch index action : none  

### Version summary :
  
- Docker Nginx vhost,  set security headers 
- and allow secure cookies 

### Stack (docker compose, helm)

It is now possible to use secure cookies with an env variable

 - `COOKIE_SECURE`  true | false , true activates cookie secure when https is setup

see .env

## What's New
* PHRAS-3859 set security headers and allow secure cookies by in https://github.com/alchemy-fr/Phraseanet/pull/4324
* PHRAS-3859 increased security with headers by in https://github.com/alchemy-fr/Phraseanet/pull/4325


**Full Changelog**: https://github.com/alchemy-fr/Phraseanet/compare/4.1.8-rc1...4.1.8-rc2

___
## 4.1.8-rc1

### Update instructions : 

- Migration patch: no patch to play, just run upgrade for bump version 
- Elasticsearch index action : none  

### Version summary :
  
- Auto-translate keywords using thesaurus : this feature is in beta
   this features translating a field content using the thesaurus content 
 

### Stack (docker compose, helm)

It is now possible to define http access restriction based on 3 new environments variables

 - `GATEWAY_ALLOWED_IPS` , limit access to some IP addresses
 - `GATEWAY_ALLOWED_IPS`,  block access to some IP addresses  
 - `GATEWAY_USERS` add an http authentication 

see .env for setting example 

### Release notes - Phraseanet - 4.1.8-rc1


### New Features

```
PHRAS-3805 Auto-translate keywords using thesaurus
```

### Improvements

```
PHRAS-3844 docker - gateway container \(nginx\) -  http access restriction - IP address - user:password 

PHRAS-3845 prod - expose cli - subdef mapping - adding poster 

PHRAS-3846 Admin - database -  add the "field id" in field detail 

PHRAS-3848 prod - order manager - cancel an order
```

___
## 4.1.7

### Update instructions : 

    - If you come from a 4.1.6 version : Nothing special except for the primary datastore backup before performing an update.

    - If you come from an earlier version : you need to manually perform a "drop", "create", "populate" of elasticsearch index.

### Version summary :
  - General improvement for the report and introducing bin/report for report export automation
  - Authentication improvement in supporting multiple IDPs. 
  - Adding log cleaning feature


## Release notes - Phraseanet - 4.1.7
  

### Stack (docker compose, helm)

    we have bumped minimal version for docker and docker compose.
    the dc helper functionality is now compliant with docker compose (see readme).

### New Features & Improvements

```
PHRAS-3297 Send an email to users once a year to get approval for accounts
PHRAS-2872 Phraseanet Authentication uses phrasea auth service as idp
PHRAS-2995 Add phraseanet-service as Oauth service provider for Phraseanet 4.1 
PHRAS-3694 bin/maintenance clean:users, add more parameters
PHRAS-3779 Prod  - expose-cli - IDP integration
PHRAS-3728 Multiple SAML Idp support
PHRAS-3812 Docker-compose RabbitMQ define hostname and database name 
PHRAS-3783 Prod - Order manager - Adding Download Expiration date 
PHRAS-3804 Home - Acceptio Cookies consent provider integration - GDPR
PHRAS-3823 Report - bin/report a command line report generator
PHRAS-3828 bin/report and GUI Export databox content
PHRAS-1718 Bump recaptcha version 
PHRAS-1974 Autodelete inactive users after a given period
PHRAS-3813 bin/maintenance clean databox's logs table
PHRAS-3819 Bin/maintenance clean webhook's log - WebhookEvents 
PHRAS-3152 Bin/maintenance Cleaner for table "LazaretSessions" 
PHRAS-3462 Bin/maintenance  clean:apilog  and clean:WorkerRunningJob - applicationbox
PHRAS-473 Prod - Advanced search - display fields labels and other improvements 
PHRAS-2759 Report - Adding a feature in Report to display all documents sent by email 
PHRAS-3318 Authentication : Saml Authentication in docker and kubernetes context
PHRAS-3596 Prod - Expose client - Filtering Expose publications and other GUI improvements 
PHRAS-3598 Webhook - Emit improvement  - Count and Log errors - stop to notify endpoint in error. 
PHRAS-3683 Docker Compose - dc functionality improvement - support space in env value
PHRAS-3794 Install - elasticsearch configuration - \`populate\_order\`  became \`MODIFICATION\_DATE\` by default 
PHRAS-3798 bin/setup - system:config set - filtering sensitive credentials on stdout
PHRAS-3738 Admin - worker - job tab - Adding filter on databox , date, record_id
PHRAS-3754 Admin - user detail - more tab Record ACL, publications and baskets 
PHRAS-3761 Admin - worker manager - jobs - running process - computation of current duration
PHRAS-3793 Shared baskets - Update record_right when a share expires
PHRAS-3802 Home - forgotten password - change end user message 
PHRAS-3807 Border manager - lazaret - more default file extension lib/conf.d/configuration.yml  
PHRAS-3816 Improvement of db index on WorkerRunningJob table
PHRAS-3821 Docker - Faster start for fpm and worker container
PHRAS-3822 Prod : Improve Image Watermarking
PHRAS-3825 Admin - worker manager - queue - add filter "Hide empty queues"
PHRAS-3826 ci - ci refactoring - migrate to github action
PHRAS-3827 Admin - users list - keep selection and page  when validate or back in users edit
PHRAS-3739 Add JQ (php extension) to the stack
PHRAS-3764 Missing string - Check spelling for the pop up "empty collection"
PHRAS-3778 Docker - logs output optim for fpm, workers, scheduler, gateway 
PHRAS-3830 Prod - advanced search - operator for field type number
PHRAS-3832 Report - download record list - improvement
PHRAS-3833 Report - export databox action  and others fixes
PHRAS-3838 Prod - Expose - v2 - flatten assets break
PHRAS-3765 Oauth2 : allow to pass client custom parameters into session
```

### Bugs


```
PHRAS-3702 Migration patch error 4.1.6-rc3 to 4.1.6-rc4 bin/setup system:upgrade always fail on basket table
PHRAS-2948 Quarantine checker - fix checker deactivation
PHRAS-3273 Prod - mapbox user pref - map\_zoom generates an error when is memorized by mapboxgl and read by mapboxJS
PHRAS-3569 Prod - video tools - sometimes an ERROR occurs about a record file type 
PHRAS-3664 Prod - record moving between collections action : no retry on indexation failure
PHRAS-3757 Phraseanet - Phrasea Uploader - multivalued fields are merge in one value
PHRAS-3758 Prod - Baskets - Unable to start a feedback from the Action menu
PHRAS-3782 Preview "train" keyboard navigation crashes on page-1
PHRAS-3785 Stamp is KO, resulting err500 in download
PHRAS-3791 SAML AUTHENTICATION : Log out generates an 500 error
PHRAS-3795 Prod - fix 404 on GET assets/common/css/fonts/icomoon.woff
PHRAS-3800 Prod - xss injection with filename
PHRAS-3806 ps-auth : Flushing rights when changing group is not working
PHRAS-3808 Prod - video tools - Hiding "video tools" menu item when user doesn't have this right
PHRAS-3811 docker-compose fix typo in writeMetadatas service profiles
PHRAS-3814 Share basket fix migration patch
PHRAS-3815 Prod - share basket - wrong object in sent email 
PHRAS-3818 Prod- Expose cli - several fix 
PHRAS-3824 xss on preview
PHRAS-3829 Prod - basket content - Design is broken for screen "set order"
PHRAS-3831 Admin - submit xml setting return an 500 error
PHRAS-3836 Admin - status bits name - fix character encoding
PHRAS-3837 Docker - fix image build
PHRAS-3820 Migration - fix migration patch 4.0 to 4.1.7
PHRAS-3817 Webhook - created subdef - permalink is empty
PHRAS-3314 Prod - Expose - Publication with huge amount of assets - loading assets is very long - wrong UX
```

___
## 4.1.6

### Update instructions


 - docker docker-compose : add profile "setup" and "redis-session" to your ```COMPOSE_PROFILES```

    - Change in methode for defining the `servername` key in `configuration.yml` 

      -  `PHRASEANET_SERVER_NAME` env is removed and content of it have need to be splited in 2 env `PHRASEANET_SCHEME` `PHRASEANET_HOSTNAME`
      -  The env `PHRASEANET_SCHEME + PHRASEANET_HOSTNAME + PHRASEANET_APP_PORT` define a new env named `PHRASEANET_BASE_URL`
      -  `PHRASEANET_BASE_URL` is used for set `servername` key in `configuration.yml` 

    - "setup" profile launch the setup container for performing an app installation 
       or report ```PHRASEANET_*``` env var values to Phraseanet ```configuration.yml``` file

    - "redis-session" profile launch a  ```redis session``` container for storing the user's php session
       and permit the scaling of Phraseanet container 
      - when you migrate, it can be useful to empty the application cache by ```rm -Rf cache/*```


 - Migration instructions: After a backup of all dabases and file ```config/configuation.yml```
   Run upgrade for bump version ```bin/setup system:upgrade```
   The "shared basket" feature introduces a major change in the database schema.

 - Elasticsearch index action : Requires a drop, create, populate if you come from 4.1.6-rc1 or lower, 
   not required if you update from 4.1.6-rc2.

### Version summary :
 
  This changelog include also 4.1.6-rc3, 4.1.6-rc4 and 4.1.6-rc5

  - Shared Baskets : 
    - the Phraseanet basket can now be shared between several users and the feedback becomes now an option on this shared basket.

      - keys features : 
        - It's possible to define an expiration date for a shared basket.
        - It's possible to set a contributor right for basket's participants.
        - A feedback request can be added to the shared basket.

  - Printed PDF 
    - Completing options in printed PDF that we introduced in 4.1.6-rc2. 
        
        - Font size can be set for record indexation and record's information block.

        - Color for field Label can be defined.

        - Print record's information block under preview is now an option.

  - Refactoring Phraseanet installation and setup process in docker-compose and HELM.

  - It is now possible to not write the databox field on file's metadatas for the record's original document.
  
  - It is now possible to set a subdefinition not built by Phraseanet.
    
    - A file can be added using API on this subdefinition  

  - Deployement.

      - Move user session in new dedicated redis container.
      - Adding an container for "saml-service" 
      - Helm chart improvement : add missing values 
      - Dedicate a container for Phraseanet installation and Setup  

### New Features

```
PHRAS-3380 Shared Basket features
PHRAS-3712 Admin - Sudefinition - building a subdefinition becomes an option
PHRAS-3713 Admin - Writing metadatas into record's original document becomes an option
PHRAS-3564 Phraseanet - subdefinition service - API for building a subdefinition file from a source file (alpha)
PHRAS-3704 worker - Build Phrasea rendition with the subdefinition worker (beta)
```

### Improvements

```
PHRAS-3700 Bump switfmailer version - Microsoft dropped support for TLS 1.0 und 1.1
PHRAS-3697 Printed PDF user choice improvement, font size, color , block information.
PHRAS-3695 Prod - basket and feedback displayed informations improvement
PHRAS-3692 Prod - Default user's setting - in configuration.yml :  add face order display settings
PHRAS-3686 Prod - caption : characters \(#,!\) into a clickable url link can lead to cut the link
PHRAS-3684 Prod - Workzone - basket tab - visually separate basket/stories in 3 blocks. "Shared with me" , " My baskets" , "Stories" 
PHRAS-3678 LightBox - Improvements for Basket Share
PHRAS-3675 Worker -  fix heartbeat sent to RabbitMQ channel by worker
PHRAS-3674 Prod - Record Information - Add Databox name in information
PHRAS-3665 Check - Prod : Validation reminder can be disabled on feedback
PHRAS-3663 Prod - workzone - basket tab - filter refactoring - css issue
PHRAS-3662 Prod - shared basket - fix design  - icon in detailed view and action bar etc
PHRAS-3657 Docker | helm - ready for scale the fpm container - refactoring install and setup and php session store.
PHRAS-3525 Admin - worker service - job tab - add purge on all running job - warn user with js alert
PHRAS-3121 Prod - Tools - Tab subdefinition rebuild -  option for choosing which subdefintion  will be rebuilt \(thumbnail, preview etc ...\)
PHRAS-1545 Prod - order manager  - several fix and improvements back and front
PHRAS-3720 Webhooks - option for SSL validity and webhook "record.subdef.created " add permalink, size and mime in json
PHRAS-3729 Uploader PUll mode now compatible with multi destination
PHRAS-3719 Admin - Worker - Job tab - Adding filter on job kind
PHRAS-3235 Admin - Collection - Emptying a collection is now made by "delete worker" 
```

### Bug fix

```
PHRAS-3717 API - Wrong extension on subdefinition upload/substitute with parameter adapt=0
PHRAS-3711 Admin - Users - Modify, edit multiple users rights
PHRAS-3685 Prod - create story - don't propose to set a name for a story
PHRAS-3679 Prod reload when editing multi-databox records
PHRAS-3672 Prod - Wording issue - share overlay - deleting a list of users
PHRAS-3664 Prod - record moving between collections action : no retry on indexation failure.
PHRAS-3650 Worker - broken Pipe on RabbitMQ  connection due to "consumer\_timeout"
PHRAS-3649 Prod - sharing a basket : loading 1000 users list fails in share
PHRAS-3645 Thesaurus - Candidates are not generated for fields with special character
PHRAS-3639 Prod - Video tools - Subtitle editing - error when try to edit the last item
PHRAS-3612 Prod - thesaurus used for classement - Gui string html missmatch
PHRAS-3591 Admin - Databases - Subdefinition setting - lenght of subdef name is limit to 16 characters but 64 in database column
PHRAS-3698 Docker - Dockerfiles - FPM images - Fix the Imagemagick download path
PHRAS-2646 Error in 4.1 a feedback with null or empty in Name
PHRAS-3666 Prod - Print - PDF - Generated pdf can't be printed even if no password is defined
 ```

___
## 4.1.6-rc2

### Update instructions

 - docker docker-compose : add profile "gateway-classic" to your ```COMPOSE_PROFILES```
 - Migration instructions: just run upgrade for bump version 
 - Elasticsearch index action : Requires a drop, create, populate

### Version summary :
 
  - A new facet named "Thumbnail_orientation" is available in replacement/addition of "_orientation" (based on exif orientation)
    This facet is based on orientation of generated subdef named "thumbnail". 
    see section searchengine setting/ aggregate in Admin to activate it.
    the features require an Elasticsearch index drop, create, populate  
  - Adding a separate docker-compose profile to nginx container for a better stack compositing
  - Admin Gui users, more search options for users, improved user export, and more information in user details.

### New Features

```
PHRAS-3215 Prod - facets -  use image orientation from subdefinition and make a facet of it
```

### Improvements

```
PHRAS-3643 Bin/console records:build-subdef add option --publish to emit build message to Rabbitmq
PHRAS-3653 Worker queue message : publish messages as persistent into rabbitmq queues
PHRAS-3560 Admin - Users list and search improvement and export users as .csv, add "last connection"
PHRAS-3223 Admin - user details - Display AuthFailure and UsrAuthProvider info
```

### Bug fix

```
PHRAS-3651 prod-facets : tech facets "no value" wrongly translated, some always return 0 answers
PHRAS-3655 Integrity constraint violation when deleting a user with an entry inside table ApiOauthCodes
 ```

___
## 4.1.6-rc1

### Update instructions

 - Migration patch: no patch to play, just run upgrade for bump version 
 - Elasticsearch index action : none 

### Version summary :
 
  - Big improvement of generated PDF,
    - Password protection
    - Download link 
  - Prod - Publications editing, user experience improvements

### New Features

```
PHRAS-3642 API - Return databox subdefs on new endpoint /api/v3/databoxes/\{databox\_id\}/subdefs/ and  /api/v3/databoxes/subdefs/
PHRAS-3636 docker - docker-compose - Add container for execute primary datastore \(mysql\) backup
```

### Improvement

```
PHRAS-3633 Prod - Printed PDF  Improvement - add a Title , Password, download link to the PDF
PHRAS-3595 Prod - New publication - features and UX improvement
PHRAS-3631 Prod : Notifications : Add a fonction to mark all notification as read
PHRAS-3229 Thesaurus GUI improvement - import - refresh  candidat terms
```


### Bug fix

```
PHRAS-3637 API - Upload Url | Prod GUI - Let's Encrypt ssl certificate verification fail. use the correct guzzle version
PHRAS-3635 user list : general toggles change selection
PHRAS-3626 Prod - detailed view -  Print, Export windows appear behind the detailed view \(z-index\)
PHRAS-3620 Admin - subviews : a bad path can lead to creating file at the roots of the Phraseanet sources.
PHRAS-3619 After record removal, we have an HTTP status 200 on the /records route of the API on the deleted record
PHRAS-3285 Thesaurus - candidat panel - The Stock is not available
PHRAS-3628 API - create record - 500 error if No file
 ```
___
## 4.1.5 

### Version summary :

- Search Engine 
  - It is possible to search for records where fields are filled with a given value, eg : search record where field is fullfilled ```Title=_set_```
  - It is also possible to search record using documentary field if empty,  eg : search record where "Title" field is empty ```Title=_unset_```  .
  - Display an "Unset" facet  to quick filter results with no value in field.
    This is an option that the user can activate in "Prod", "workzone",  "facets setting", useful to detect and fix an incomplete indexing.

- Record classification by drag and drop on thesaurus terms
  - This now is possible to add terms to record or story by drag and drop them to a thesaurus term.   
 
- Feedback improvement: 
  -  Change the feedback's deadline or reopen it.
  -  Add manually new user during the feedback. 
  -  Send manually a feedback reminder by email to selected users including a new connection link (token).
 
 - Including a CGU files (as pdf) in the downloaded ZIP.
   - the attached PDF include thumbnails and description of downloaded files. 

- Phrasea Expose in Phraseanet Production
    -  Better integration between Prod and Phrasea Expose service.
    - Add mapping for fields and subdefinitions when adding records to a publication.
  
- Databox subdefs - Create watermarked subdefs.

- Generate sub definition for HEIC file.

- Worker Record Actions for replacing legacy task "record mover".     

- Webhook Improvement 
   - It is now possible to subscribe only on some events.
   - More events are emitted on record/story actions.
     - record/story creation / deletion
     - record/story editing 
     - record/story status changed 
     - record/story collection change
     - record/story file substitution
     - Change the webhook json content, including "before" and "after" state for 
         - Collection change 
         - StatusBits change
         - Indexation change 

- docker and docker-compose
  - Add docker-compose ```profiles``` for a better stack compositing  
  - Add container for legacy schedulers 

- API improvement on story and search endpoint
     - Story search mode improvement of ```include```.  

- Implement HTTP proxy support server side for request made by : 
    - Webhook Emit 
    - Geonames request
    - Communication with Phrasea Expose 
    - Communication with Phrasea Uploader
   

### Bug Fix :

```
PHRAS-3566 Prod - upload - It is possible to apply status on upload even if the user does not have "Change status" right
PHRAS-3565 Prod - Editing - fields using Geonames service - the fields are not filled  anymore
PHRAS-3544 Prod - tool - file with is not invalidate when made rotation or recreate subdefinition.
PHRAS-3541 Prod - Image rotation NOK - ETAG is not renew -  File is correctly rotated but not invalidate in browser cache.
PHRAS-3528 Prod - export - web browser loops download zip file 
PHRAS-3509 Prod - tools - document substitution - the generation message for sub-definition is published twice.
PHRAS-3460 Prod - Detailed view - Timeline tab (History) -  events sorting is wrong and some events do not appear
PHRAS-3386 Prod - Baskets zone is blank after re-opening the workzone
PHRAS-3356 Prod - detailed view -  related story - broken when no right to Access report
PHRAS-3348 Prod - Feedback (AKA Validation) : Update validation expiration date do not update the validation token expiration Date
PHRAS-3126 Prod - search bar - background blue coloration is missing when search filter is active.
PHRAS-3032 Prod - Multi Stories editing - Editing need to be applied only on stories (not on included records).
PHRAS-3374 Prod - upload overlay - rendering issue on Upload Overlays loading
PHRAS-3421 Prod - expose - authentication for multi expose with password is NOK
PHRAS-3443 Prod - Maintenance message is not displayed to the end user
PHRAS-3490 Admin - databases - collection setting- A duplication of value occurs when deleting suggested values
PHRAS-2832 Lightbox Error 500 when a basket contains recordid not anymore in the DB
PHRAS-3285 Thesaurus - the Stock is not available on the candidates section of the Thesaurus
PHRAS-3583 Search Engine - Sort records results on customer's Fields date or number return 500 error.
PHRAS-3360 Configuration.yml , Missing "Worker" section introduce in version 4.1.1
PHRAS-2441 Lifetimes for session in configuration.yml not taken into account , make clean between "TTL" and "lifetimes"
```

### New Features :

```
PHRAS-3417 Search on field with no value and generate facets
PHRAS-3381 Prod - Thesaurus as tx - use Thesaurus for classification plan - Drag and Drop record on a terms
PHRAS-3216 Prod - Feedback- Workzone - feedback improvement , renew user , manual
PHRAS-3288 Prod - Workzone - Add more users in existing feedback.
PHRAS-3287 Prod - Workzone - feedback -  send a reminder email with link to feedback, 
PHRAS-3080 When a document is exported , add a PDF File with Databox's CGU
PHRAS-2896 Generate subdef for HEIC file - HEIF (High Efficiency Image Format)
PHRAS-3535 Prod - Feedback (AKA Validation) - Add features , send a new access token to user in message windows, reload basket after expiration date change
PHRAS-3580 Admin - databoxs - databox subdefs - Create watermarked subdefs
```

### Improvements :

```
PHRAS-3584 Story - maintain a link between the story cover and the record used to define it.
PHRAS-3536 Admin - Users list - add "last connection " colon in user list - mapped on colon "Users.last_connection" of application box
PHRAS-3456 Admin - User registration  - Send the email unlock account in first, Before e-mail for  password definition
PHRAS-3366 Admin - base base setting -  Button "Re-index database now" change behavior, send a populate
PHRAS-3524 Prod - windows Notification -  Notification for a "received basket"  require a double click.
PHRAS-3522 Prod - Notification - notifications windows contain uninterpreted HTML (URL)
PHRAS-3516 Prod - Advance search -Sort results by field type string
PHRAS-3256 Email notification - Take the recipient language (locale) in account
PHRAS-3519 Use "move" method after each Copy (upload, worker, API)
PHRAS-3469 optimisation of slow request  “get notifications”  due to "MySQL Baskets select"
PHRAS-3499 Worker -  Stamp process - Stamp on file is made by worker export by email
PHRAS-3447 Worker - add flock (file lock) and Get Mutex in WorkerRunningJob table
PHRAS-3445 Worker - editrecord - explode editing mds to small message for each records - add retry and error queues
PHRAS-3427 Worker - configuration  - rabbitmq support the AMQPS SSL connection.
PHRAS-3454 Worker - write metadata « undefined index count »
PHRAS-3494 Docker - launch a container with worker images in legacy scheduler context "bin/console scheduler: start"
PHRAS-3484 Docker - Check rabbitmq and Mariadb version and fix
PHRAS-3551 Docker-compose - refacto - worker - use profile - launch one worker for each Job
PHRAS-3463 Docker - worker container - add (again) Supervisor into it and launch "Phraseanet worker" with  (env based)
PHRAS-3372 Docker -  entrypoint.sh refacto add env: for Playing upgrade,  for no setup if need
PHRAS-3364 Docker-compose - Add COMPOSE_FILE  in .env - put mailhog in other docker-compose file
PHRAS-3361 Docker-compose - Declaring a network for Phraseanet stack - stop using "default" network
PHRAS-3346 Docker - add Healthcheck for gateway container option
PHRAS-3324 Docker-compose.yml upgrade from 3.4 to 3.9 version and add profiles for stack compositing.
PHRAS-3102 Docker-compose - MariaDb container-  Add env for set slow query - max_connection etc ...
PHRAS-3475 Prod - expose - expose setting , define and store mapping - which subdefinition is uploaded to an publication
PHRAS-3474 Prod - expose - expose setting  , define and store mapping for field send to expose asset description
PHRAS-3507 Prod - Expose - Set null when user select "No parent publication" and other fix
PHRAS-3442 Optimise List_notifications in 4.1
PHRAS-3438 conf/configuration.yml - Set an http and ftp proxy (squid in dev mode) and use serveur Side eg worker ; geocoding request, ftp, uploader etc...
PHRAS-3413 Webhook emit improvement , define an emit Timeout - default 30 sec - this timeout can be override in configuration.yml
PHRAS-3399 Prod - feedback - Right issue and others improvements
PHRAS-3394 Prod - CSS - Rewriting "black-dialog-wrap" classe
PHRAS-3393 API V3 patch use record adapter
PHRAS-3391 Prod - Detailed view - feedback context - add confirmation when user try to delete a Record
PHRAS-3390 Prod - Workzone - basket tab - local menu - "Delete" action, add "Archive" and "Cancel" choice in confirmation windows
PHRAS-3389 Search - thesaurus - Concept Path - Stop to use Thesaurus from other databox.
PHRAS-3388 Prod - Baskets - Validation Basket - Improve validation UX - show feedback result in Detailed view
PHRAS-3378 Prod -Detailed view - Apply number formatting to result count " Result 1 900 / 902 723"
PHRAS-3375 Export by email - add  download-link-validity: 24 , Email - download link TTL
PHRAS-3371 Prod - Detailed View - Check navigation between records  with keyboards.
PHRAS-3353 Prod - Avoid purging the browser's local cache for JS - versioned file for commons.min.js production.mn.js
PHRAS-3352 Prod- Workzone - keep sort (order) and filter define by the user - date or alpha
PHRAS-3350 Password renewal and creation - link send by email - token TTL  - token table of applicationBox
PHRAS-3341 Prod - Detailed view - title bar  - refactoring UX
PHRAS-3237 Worker - Port "record mover" task as Worker And rename It "RecordsActions"
PHRAS-3166 Worker webhook - clean old webhook table (maintains value)
PHRAS-3146 Worker - Consuming Dead Letters - Add TTL to msg in error for auto purge
PHRAS-3457 Notifications cleanup
```



### Others (change on external lib, documentation update )

```
PHRAS-3534 Embed-bundle bump PDFJS version.
PHRAS-3250 Prod - answer grid - GUI freeze  at end of search query execution (after loading data)
PHRAS-3245 Install - scheduler - stop to create (default) tasks - subview and write metadata.
PHRAS-3266 Documentation Phraseanet - How to migrate Phraseanet data under docker
PHRAS-3153 API V3 - Add documentation to swaggehub and serve by it - sync swaggerhub with Phraseanet github repository
PHRAS-3335 Admin - Dashboard - requirement - fix warning
PHRAS-3050 Documentation update for install storage option added in 4.1
PHRAS-2487 Documentation of Add - upload asset, as record in Phraseanet, by URL
PHRAS-3610 Documentation update search option in  Elasticsearch 
PHRAS-3411 Prod - String for Thesaurus as tx windows
```

Note : For technical reasons, no Docker image and packaged version have been generated for the 4.1.4 version. Therefore, the release notes below concern both versions 4.1.4 and 4.1.5.


___
# 4.1.4


### Version summary : see upper 4.1.5
   

___
## 4.1.3

Release notes - Phraseanet - Version 4.1.3

### Release summary

   - API V3 first iteration of new API 
     - Search endpoint with story 
     - Searchraw endpoint, a new faster search method
     - Record CRUD

   - Phraseanet-service Expose is now included in Production  

   - Worker: More processes are now made by worker 
     - Export by ftp 
     - Sending of a feedback reminder

### New Feature

    * [PHRAS-3188] - PS Expose in Prod - Design of Expose front in Phraseanet
    * [PHRAS-3189] - PS Expose in Phraseanet core -  Prod, Admin and worker - MVP
    * [PHRAS-3253] - PS Expose in Phraseanet core - User authentication via Auth service
    * [PHRAS-3315] - PS Expose uploader worker - Use of a new Upload method - PS-276 - Direct upload to Minio or S3
    * [PHRAS-3262] - PS Expose - Prod - Set user/group right on a publication
    * [PHRAS-3124] - PS Expose - Insert record description and geopoint into Expose assets description
    * [PHRAS-3124] - API V3 MVP 
    * [PHRAS-3174] - API V3 new actions on records endpoint (get, post, delete...)
    * [PHRAS-3124] - API V3 - /searchraw endpoint, serve result from Elasticsearch index.
    * [PHRAS-3279] - API V3 /searchraw : Add record permalinks to es
    * [PHRAS-2443] - API V3 - Stories content count and paginate /story


### Improvement
    

    * [PHRAS-3300] - Prod / Worker-delete-queue : Deletion is long when having a huge amount of files into a database. 
    * [PHRAS-3326] - Prod - Workzone - Basket items - Behavior change, default action is "copy" now, not "move" anymore
    * [PHRAS-2003] - Prod - Detailed view - mapbox web gl - Change "star" icon to other method to display asset position.
    * [PHRAS-3214] - Feedback Reminders - Refacto and readiness for worker
    * [PHRAS-3190] - Phraseanet-production-client in Phraseanet github repository AKA all dependencies in one repository
    * [PHRAS-3218] - Prod - editing - Field date format - Reduce input errors on date fields, check "yyyy/mm/dd" and "yyyy/mm/dd hh:mm:ss"
    * [PHRAS-3219] - Thesaurus - alert js - Error generated by string (in translation file) with carriage return
    * [PHRAS-3220] - Docker - Phraseanet entrypoint - chown optimisation
    * [PHRAS-3231] - Docker - Multi value for PHRASEANET_TRUSTED_PROXIES  
    * [PHRAS-3321] - Docker - container worker : Manage ImageMagick policies (/etc/Imagemagick/policy.xml)
    * [PHRAS-3230] - Docker - Create env variable for trusted-proxies in docker-compose.yml    
    * [PHRAS-3129] - Docker - Worker -  If rabbitMQ is not up, worker needs to exit with 1 
    * [PHRAS-3336] - Docker - Docker-compose - improvement  - Set Mailhog, Set application-name, cache clearing, chmod on configuration.yml 
    * [PHRAS-3236] - Worker - Port Ftp send task as Worker 
    * [PHRAS-3239] - Worker - Queue: how to purge a queue in admin worker queue tab
    * [PHRAS-3240] - Worker - Send feedback reminder with a worker 
    * [PHRAS-3282] - Worker - Refacto some code on queue (queue naming, retry delay) 
    * [PHRAS-3325] - Docker - Worker - If  DB is not up, worker need to exit with code 1
    * [PHRAS-3330] - Docker - Worker - Change launch method for "bin/console worker:execute" (Phase 1)
    * [PHRAS-3251] - Permalink generation - build permalink when  generate subdef and  Make a new cli cmd for build missing permalink
    * [PHRAS-3261] - Prod - MapboxGL MapboxJS improvement - Add search zone on map and add position as we have in mapboxJS.
    * [PHRAS-3265] - Port to 4.1 - Take into account max_result_window when creating elastisearch index
    * [PHRAS-3270] - Prod - Editing - MapboxGL - editing assets position form several record improvement
    * [PHRAS-3274] - Prod - Editing - Request is too long when editing a large amount of records  
    * [PHRAS-3276] - Prod - Detailed view - Timeline Tab - Feedback send action appears as Push send 
    * [PHRAS-3277] - Change validation-reminder-days: 2 for a percent of time before expiration default value is 20 %
    * [PHRAS-3301] - Documentation - API V1, search with truncation - truncation=1/0
    * [PHRAS-3306] - prod - Expose - Several fixes 
    * [PHRAS-3309] - Prod - Baskets - Feedback Basket - Warn user when trying to delete item in a "feedback"
    * [PHRAS-3323] - Prod - Workzone - Basket menu - Remove "export" item 
    * [PHRAS-3338] - Prod - Detailed view - title bar - Add icon for basket or feedback, change place of record count (after the basket title) 
    * [PHRAS-3210] - Stop execute query on Tokens during user connection (send feedback reminder) 
    * [PHRAS-3221] - Prod - Admin about url to store.alchemy.fr switch scheme from https to http
    * [PHRAS-3228] - Uploader - Pull mode by Phraseanet - Report refactoring Oauth made in April 2020
    * [PHRAS-3311] - Admin - Worker manager - Tab Job - Hide payload column  

### Bug fix 

    * [PHRAS-2060] - Prod - Editing - Impossible to define Geoloc of an asset, if it does not contain geoloc when archived
    * [PHRAS-2752] - Prod - Geolocation - Editing - When selecting one asset, geolocation tab shows locations of all selected pictures
    * [PHRAS-3211] - Prod - Editing- Date field - The editor's date picker is always displayed on the French language
    * [PHRAS-3212] - Upload JS Error message during upload: "img.toDataURL is not a function" 
    * [PHRAS-3227] - Unable to load a thesaurus file, due to localization of thesaurus module
    * [PHRAS-3244] - Worker - admin - populate - Populate again a database after manual interruption is not possible 
    * [PHRAS-3255] - Prod - editing - Set assets position with mapboxWebGL is NOK
    * [PHRAS-3257] - Prod - Detailed view - Unproper content display when clicking on "also in basket/feedback"
    * [PHRAS-3258] - Prod - Query - Editing and Detailed view  MapboxJS doesn't load map named  Streets and Outdoor
    * [PHRAS-3267] - API V3 - Bad "total" story children count AND 500:"permalink already exists"
    * [PHRAS-3268] - Prod - Detailed View - Basket context - Deleting a record from a basket is NOK 
    * [PHRAS-3281] - Prod - Editing - The preview tab is not working
    * [PHRAS-3284] - Plugins : "ClassNotFoundException" on bin/console after plugin install
    * [PHRAS-3310] - admin - worker manager - Tab "Job" - 500 Error when table "WorkerRunningJob" contains a huge number of lines 
    * [PHRAS-3331] - Prod - Story - Ordering elements of a story is not working on a Docker environment
    * [PHRAS-3322] - Prod - Detailed view -  Basket context - Removing record from (current) Basket is NOK


### Task

    * [PHRAS-3278] - Release 4.1.3 and Migration patch for 4.1.3
    * [PHRAS-2873] - Phraseanet repositories reorganization
    * [PHRAS-3295] - Change method for Playing test (old fashion) on CircleCI with php7

___
## 4.1.2

Release notes - Phraseanet - Version 4.1.2

### Release summary
  
  - Gui for subtitling video and 
  - Integration of auto subtitling and translation service for subtitling by Gingalab
  

### New Feature
    * [PHRAS-3116] - Prod - video-tools - GUI to generate and edit subtitles for videos
    * [PHRAS-2504] - Integration of auto subtitling and translation service for subtitling by Gingalab.


### Improvement
    * [PHRAS-2541] - Dev-Design-Prod/Publish window
    * [PHRAS-2542] - Refacto design "move" record from collection overlay.
    * [PHRAS-2615] - API and configuration.yml Change syntax and behavior of api_token_header
    * [PHRAS-2843] - Allow any parameter settings during installation
    * [PHRAS-3117] - Prod: move video tools from action bar to local thumbnail edit menu 
    * [PHRAS-3122] - Cancel editing dialog : not very clear...
    * [PHRAS-3128] - Worker check queue monitor for display in admin worker-manager section 
    * [PHRAS-3135] - Docker - container Fpm entrypoint - SMTP test if env is null or not defined 
    * [PHRAS-3158] - Docker-compose: Use new install option for download, lazaret, etc..
    * [PHRAS-3139] - Change on databases models for subview sizes and geolocalisation fields configuration
    * [PHRAS-3143] - Clarifai - the substitution file is submitted when record is created 
    * [PHRAS-3145] - Plugin Clarifai stop submit at each build of subdef 
    * [PHRAS-3147] - Thesaurus GUI - launch a populate directly from GUI 
    * [PHRAS-3148] - Thesaurus GUI - redirect all popup in modal on main windows 
    * [PHRAS-3151] - Fix Mapbox deprecation Mapbox Studio Classic
    * [PHRAS-3156] - Prod - request map - memorize zoom level between 2 search sessions 
    * [PHRAS-3157] - Prod - Video Tools - Thumbnail tab - some fix, add spinner during image capture, color of selection etc ...
    * [PHRAS-3167] - Docker -  parameters  for php and nginx for timeout and upload size max_execution_time, max_input_time etc ...
    * [PHRAS-3169] - Prod - video tools - Clip numbers taken into account in vtt when they exist.  
    * [PHRAS-3175] - Prod and Lightbox - export by email - email as widget 
    * [PHRAS-3177] - Prod - video tools - auto subtitling - add info about running autosubtitling request
    * [PHRAS-3178] - Docker Trusted_Proxy from env and set in entrypoint of fpm container 
    * [PHRAS-3184] - API api_token_header refacto change behavior, name and place in configuration.yml  
    * [PHRAS-3192] - Docker Install Inkscape to allow svg subview generation with imagick
    * [PHRAS-3196] - Phraseanet worker uploader - report change made in Phraseanet-service uploader
    * [PHRAS-3202] - Admin - worker manager - job tab -  mark a job ligne "interrupted"
    * [PHRAS-3203] - Admin - worker manager - job tab -  Display job payload as Json
    * [PHRAS-3170] - Use WorkerRunningJob table for populate etc .. and Test faster events, faster queuing

### Bugfix
    * [PHRAS-3110] - Docker-compose - sometimes the file in cache/ repo returns permission denial for user app
    * [PHRAS-3125] - Prod - basket list - basket detail design is Nok 
    * [PHRAS-3159] - Lazaret (quarantine) storage file path is not taken in account during installation
    * [PHRAS-3162] - Indexing - generates un error when last character of extracted text from PDF is an UTF8 character
    * [PHRAS-3163] - Prod - Publication - Create publication - error in console when create 
    * [PHRAS-3164] - Lightbox - download action is NOK
    * [PHRAS-3193] - SVG file is broken by meta data writing job
    * [PHRAS-3138] - Lightbox - Lightbox detail - caption is not present and design improvement 
    * [PHRAS-3137] - Help menu link to doc 4.1
    * [PHRAS-3173] - Docker - PDF extraction is NOK on Docker 
    * [PHRAS-3204] - Worker - Add reconnect to db when populate ended
    * [PHRAS-3181] - Worker video build subdefinition  ends with error and tmp file is not copied to destination

___
## 4.1.1

###  Change summary

- Phraseanet now using Docker. Retrieve all official images on DockerHub 
- Worker manager, a new way for all operations on assets. In the near future, this will replace the current task manager.
- Geolocation based on Mapbox (requires an account on Mapbox https://www.mapbox.com).
- Video chaptering and subtitling support.
- GUI redesign for Push, Feedback, List manager, Lightbox on mobile.


 this version is finale version of 4.1.0 published in preview at start of year, a lot of improvement, bugfixes on several elements see summary here 

### New Feature summary
 
    * [PHRAS-2023] - Refacto Lightbox mobile in 4.1
    * [PHRAS-2219] - Refacto design Push screen
    * [PHRAS-2220] - Refacto design Feedback screen
    * [PHRAS-2221] - Refacto design List manager general screen
    * [PHRAS-2222] - Refacto design ListManager Advance Mode screen
    * [PHRAS-2223] - Refacto dev list manager Advance Mode screen
    * [PHRAS-2541] - Dev-Design-Prod/Publish Screen
    * [PHRAS-2548] - Phraseanet Docker and Docker Compose
    * [PHRAS-1226] - Geolocalisation In Phraseanet
    * [PHRAS-1626] - bin/console databox:mount mount an existing databox
    * [PHRAS-1628] - bin/console collection:publish
    * [PHRAS-1630] - bin/console database:unmout 
    * [PHRAS-1631] - bin/console collection:unpublish
    * [PHRAS-1648] - bin/console user:password
    * [PHRAS-1659] - bin/console user:create
    * [PHRAS-1771] - bin/console collection:unpublish
    * [PHRAS-1773] - bin/console collection:publish
    * [PHRAS-2518] - Phraseanet worker Read/Write metadata
    * [PHRAS-2520] - Phraseanet worker send webhook
    * [PHRAS-2738] - Phraseanet worker populate database
    * [PHRAS-2435] - Phraseanet Worker Build subdefinition
    * [PHRAS-2436] - Phraseanet Worker build zip export and send mail
    * [PHRAS-2636] - Phraseanet Worker fetch assets from external uploader (pull mode)
    * [PHRAS-2904] - Fullfill field define in geoloc - position field with information return by Geonames
    * [PHRAS-161]  - PROD Add a maps for geolocalisation of media in detailed view
    * [PHRAS-1935] - View prod/ Video chapter editor
    * [PHRAS-2997] - Matomo analytic service in Phraseanet
    * [PHRAS-1890] - Add GS1 databases model to Phraseanet


### Improvement and fix summary

    * [PHRAS-1561] - Prod | Print - Use the label of field when print, use the GUI user language
    * [PHRAS-2067] - Prod : Introduce thumbnail & preview generic images for Fonts records
    * [PHRAS-2473] - Populate Optimisation, sometime populate databox (database) is very long
    * [PHRAS-2524] - Put worker log in ELK 
    * [PHRAS-2739] - incorporate Phraseanet-plugin-SubdefWebhook into Phraseanet
    * [PHRAS-2157] - Prod / Share : Iframe sizes are set to 0 for audio documents
    * [PHRAS-2538] - Some MP4 file is not correctly detected by Phraseanet.
    * [PHRAS-2825] - Prod : Add a reset button to initialize searches filters
    * [PHRAS-1872] - prod/export by email / subject are NOK
    * [PHRAS-2342] - Report : collections not selected
    * [PHRAS-2343] - report : all fields of all databases
    * [PHRAS-2350] - Report : url is too long
    * [PHRAS-2476] - Bad header in generated video preview file  
    * [PHRAS-2196] - API - Stories records pagination on search answer and Stories fetch info 
    * [PHRAS-2880] - extend admin GUI  for define facets ordering. 
    * [PHRAS-2967] - Lightbox - dev of send email report - warn windows
    * [PHRAS-1752] - update facebook sdk dependency
    * [PHRAS-2678] - add `webhook monitor`
    * [PHRAS-2915] - Lightbox (desktop version) Change sort order for basket and Feedback in landing page ( most recent in first)
    * [PHRAS-2082] - Bump design of windows create user , create template user, create new subdef
    * [PHRAS-2676] - Weaked download behaviour for large amount of data
    * [PHRAS-2671] - Change behavior of preview display in audio file case
    * [PHRAS-2879] - Define facets order in GUI and query result

___
## 4.0.12 

Release notes - Phraseanet - Version 4.0.12

### Improvement
    * [PHRAS-2955] - Cache doctrine entity metadata for performance
    * [PHRAS-2964] - Application-box - set host colon of table sbas set to char 255
    * [PHRAS-3012] - [PHRAS-2977] - Docker compose optimisation, refacto volumes, build image  
        optimisation, add Phraseanet plugin in build image, bump ffmpeg version in worker, 
       fix error un redis configuration.
       more option for define volumes during installation process. 
    * [PHRAS-3027] - Backport To 4.0 - Populate  - Slow query - due to  LIMIT in sql query.
    * [PHRAS-3027] - Translation improvement in EN and DE.

### Bugfix
    * [PHRAS-2979] - The content of a story is not displayed even for users with appropriate on the collection

___
## 4.1.0 

Pre release of 4.1 

___
## 4.0.11

Release notes - Phraseanet - Version 4.0.11

### New Feature and Improvement
    * [PHRAS-2878] - Print feedback report in PDF
    * [PHRAS-2757] - Exclude some collections from quarantine checkers sha256, UUID, filename (AKA exclude Trash from quarantine)
    * [PHRAS-2766] - Add status change capabilities to quarantine lazaret in substitute and add action
    * [PHRAS-2674] - Prod grey skin Improvement
    * [PHRAS-2775] - Prod - plugin - Publish item in diapo local menu - plugin skeleton improvement.
    * [PHRAS-925]  - Search Engine improvement for word with dot and hyphen characters
    * [PHRAS-2496] - Pre-build vagrant image for Phraseanet and implement it in Phraseanet vagrant  file.
    * [PHRAS-2637] - Sub definition Task init : select all databases when databases property is not set
    * [PHRAS-2670] - Fix notifications slow sql and basket select 
    * [PHRAS-2672] - Bump videojs version to 7.5
    * [PHRAS-2691] - Prod - delete from trash , send deletion by bulk of 3 records
    * [PHRAS-2700] - Prod - number of results  - Formating the results number
    * [PHRAS-2742] - Enhance plugin-skeleton in 4.0
    * [PHRAS-2750] - PHPExiftool to handle DJI XMP Tags, Bump exiftool version and switch to original exiftool/exiftool  github repository
    * [PHRAS-835] -  ES - date format timestamp unix,  store and search datetime
    * [PHRAS-2791] - Embed-bundle - Videojs player serve poster-image property with sub definition permalink
    * [PHRAS-2842] - Databases Models - now default audio encodeur is mp3lame
    * [PHRAS-2857] - Exclude some collections from quarantine checkers sha256, UUID, filename (AKA exclude Trash)   
    * [PHRAS-2899] - Quarantine: allow to substitute without selecting target record, (when match only one record).
    * [PHRAS-2765] - Translation in Plugin menu locale is now available
    * [PHRAS-2929] - bump sinonjs dependency to  1.7.1
    * [PHRAS-2728] - Landing page take browser language in account
    * [PHRAS-2693] - Collection Sort Sorter is now presented by column
    * [PHRAS-2817] - Deploy and Dev with docker is OK


### Bugfix
    * [PHRAS-1069] - Dates seems not extracted from iptc
    * [PHRAS-1428] - Phraseanet Binaries in configuration  not used in some alchemy-fr libraries (AKA text extraction of pdf is NOK)
    * [PHRAS-2567] - Registration Form - Term of use link is broken
    * [PHRAS-2644] - Searching for stories after applying a document filtering choice gives no results
    * [PHRAS-2652] - Fields "Phraseanet::no-source" are pushed to exiftool
    * [PHRAS-2682] - Prod - facets display is NOK when switch from basket or thesaurus Tab.
    * [PHRAS-2695] - Prod - Grey and White Skins - Browse Baskets: Unable to read the titles
    * [PHRAS-2702] - Lightbox - scroller thumbnail Nok
    * [PHRAS-2714] - Adding record from the API leaves a copy of the file into the system temporary directory
    * [PHRAS-2715] - Embed bundle, border issue on firefox.
    * [PHRAS-2716] - Records SetStatus HTTP API malfunction
    * [PHRAS-2723] - None information (name, last name etc...) is keep from the Push or a FeedBack user creation form
    * [PHRAS-2748] - Some characters into cterms (candidats) leeds to 500 error 
    * [PHRAS-2754] - Permalink is not (re) activated when record is move from _TRASH_ collection
    * [PHRAS-2860] - Generated Subdefs for video Portait are not correctly Oriented 
    * [PHRAS-2877] - User manipulator does not allow to set a null email
    * [PHRAS-2912] - When updating a user informations the wrong field are populated (job and activity inverted)
    * [PHRAS-2811] - Cleanning of bad chars in candidats terms

___
## 4.0.10
  
  Not publish
  
___
## 4.0.9

### Adds

  - PHRAS-2535 - Back / Front - Unsubscription: It's now possible to request a validation by email to delete a Phraseanet user account.
  - PHRAS-2480 - Back / Front - It's now possible to add a user model as order manager on a collection:All users with this model applied can manage orders on this collection. This features fixes an issue when users is provided by SAML and the orders manager is lost when user logs in. 
  - PHRAS-2474 - Back / front. - Searched terms are now found even if the searched terms are split in Business Field and regular Field.
  - PHRAS-2462 - Front - Share media on LinkedIn as you can do on Facebook, Twitter.
  - PHRAS-2417 - Front - Skin: grey and white, graphic enhancements.
  - PHRAS-2067 - Front - Introducing thumbnail & preview generic images for Fonts

### Fixes

  - PHRAS-2491 - Front - Click on facets title (expand/collapse) launched a bad query, due to jquery error.
  - PHRAS-2510 - Front - Facets values appear Truncated after 15th character.
  - PHRAS-2153 - Front - No user search possible with the field "Company" and field "Country".
  - PHRAS-2154 - Front - Bug on Chrome only - selected 1 document instead of all for the feedback.
  - PHRAS-2538 - Back - Some MP4 files were not correctly detected by Phraseanet.

___
## 4.0.8

### Adds:

  - Upload: Distant files can be added via their URL in GUI and by API. Phraseanet downloads the file before archiving it.
  - Search optimisation when searching in full text, there was a problem when the query mixed different types of fields.
  - Search optimisation, it’s now possible to search a partial date in full text.
  - Populate optimisation, now populating time: 3 times faster.
  - It is now possible to migrate from 3.1 3.0 version to 4.X, without an intermediate step in 3.8.Fix:

### Fixes
 
  - Search filter were not taken into account due to a bug in JS.
  - Overlay title: In this field, text was repeated twice if : one or several words were highlighted in the field, and if the title contained more than 102 characters.
  - List Manager: it was impossible to add users in the list manager after page 3.
  - List of fields was not refreshed in the exported fields section.
  - Push and Feedback fix error when adding a user when Geonames was not set (null value in Geonames).

___
## 4.0.7

### Adds:

  - Advanced search refacto
  - Thesaurus search is now in strict mode
  - Refactoring of report module
  - Refactoring query storage and changing strategy for field search restriction
  - It is now possible to search for terms in thesaurus and candidates in all languages, not only on the login language
  - Enhancements on archive task
  - Graphic enhancements for menu and icons
  - Video file enhancement, support of MXF container
  - Extraction of a video soundtrack (MP3, MP4, WAVE, etc.)
  - For Office Documents, all generated subviews will be PDF assets by default. The flexpaper preview still exists but will be optional.
  - In Prod Gui, there will be 5 facets but the possibility to view more.

### Fixes:

  - Quarantine: Fix for the “Substitute” action: alert when selection is empty
  - Quarantine: File name with a special character can’t be added
  - Fix for the Adobe CC default token
  - XSS vulnerabilities in Prod, Admin & Lightbox. Many thanks to Kris (@HV_hat_)
  - PDF containing (XMP-xmp:PageImage) fails generating subview
  - MIME types are trucated
  -Vagrant dev environment fix
  - Feedback: Sort assets “Order by best choice” has no effect

___
## 4.0.3

### Adds:

  - Prod: For a record, show the current day in the statistics section of the detailed view.
  - Prod: Store state (open or closed) of facet answer. eg: Database or collection, store in session.
  - Admin: Access to scheduler and task local menu when parameter is set to false in .yml configuration.
  - Prod: Database, collection and document type facets are fixed on top
  - Prod: Better rendering for values of exposure, shutter speed and flash status in facets. eg for shutter speed: 1/30 instead of 0,0333333.
  - Versions 4 are now compliant with the Phraseanet plugins for Adobe CC Suite.
  - White list mode: extending autoregistration and adding wildcard access condition by mail domain. Automatically grant access to a user according to the email entered in the request.
  - Find your documents from the colors in the facets (AI plugin)
  - Generate a PDF from a Word document or a picture, it’s now possible to define a pdf subview type
  - Specify a temporary work repository for building video subdefs, to accelerate video generation.

### Fixes:

  - Prod: In Upload, correct status are not loaded
  - Prod:Arrow keys navigation adds last selected facet as filter
  - Admin:Subdef presets, sizes and bitrates (bits/s) not OK
  - Admin: App error on loading in French due to a simple quote
  - Prod: Deletion message is not fully readable when deleting a story
  - Fixing highlight with Elasticsearch for full text only, not for the thesaurus
  - 500 error at the first authentication for a user with the SAML Phraseanet pluginDev
  - Dev: Fix API version returned in answer
  - Dev: Fix vagrant provisioning for Windows

___
## 4.0.2

### Adds:

  - Prod: Message Improv, when selected records are in Trash and another one.
  - Prod: alt-click on active facets (filter) to invert it.
  - Prod: do not erase facets in filter when returning 0 answers.
  - Core: Add preference to authorize user connection without an email
  - Core: Add preference to set default validity period of download link

### Fixes:

  - Thesaurus: 0 character terms are blocked
  - Admin: fix action create and drop index from elasticsearch
  - Prod: Fix advanced sarch: no filters possible on fields using IE
  - Prod: 500 error in publication reader when record is missing (deleted from db)Unit test: fix error in Json serialization for custom link
  - Prod: fix field list in advanced search with Edge browser
  - Upload: fix 500 error when missing collection
  - Install wizard: fix error in graphical installer

___
## 4.0.0

### Adds:

#### Phraseanet gets a new search engine: Elasticsearch
  - Faceted navigation enables to create a “mapping” of the response. Browse in a very intuitive way by creating several associations of filters. Facets can be used on the databases, collections, documentary fields and technical data.
  - Speed of processing search and results display has been improved
  - Possibility to use Kibana (open source visualization plugin for Elasticsearch)

#### API enhancement
  - New API routes are available (orders, facets, quarantine)
  - Enhancement of new, faster routes

 #### Redesign of the Prod interface
  - Enhanced, redesigned ergonomics:  the detailed view windows; redesign of the workzone (baskets and stories, facets, webgalleries)  
  - New white and grey skins are now available
  - New order manager

 #### Other
  - Permalinks sharing: activate/deactivate sharing links for the document and sub resolutions
  - New: the applicative trash: you can now define a collection named _TRASH_. Then, all deleted records from collections (except from Trash) go to the Trash collection. Permalinks on subdefs are deactivated. When you delete a record from the Trash collection, it is permanently deleted. When you move a record from the Trash collection to another, the permalinks are reactivated.
  - Rewriting of the task scheduler based on the web sockets
  - Quarantine enhancement
  - Drag and drop upload
    
___
## 3.8.8 (2015-12-02)

  - BugFix: Wrong BaseController used when no plugin installed.
  - BugFix: Mismatch in CORS configuration
  - BugFix: all subdefs are shown when permalink is available in prod imagetools
  - BugFix: Empty labels are considered as valid
  - BugFix: Error 500 on prod imagetools when insufficient rights
  - 
___
## 3.8.7 (2015-11-09)

  - NewFeature: Adding public, temporary links (link generation based on JSON Web Token)
  - NewFeature: Modification of a video snapshot (extract picture from a video)
  - NewFeature: Adding alternative route for the subdefinitions via the API
  - NewFeature: Adding a rebuild command for the subdefinitions with a filter by database, type of document (name of subdefs)
  - NewFeature: Adding verification of INNODB storage engine when creating a Phraseanet database
  - NewFeature: The user can set the mime type of a record in the HMI
  - NewFeature: Adding a route for the creation of a story in the API (management of the video screenshot, management of the description)
  - NewFeature: Adding a route for an additional document to a story
  - NewFeature: Adding the possibility to upload a document without creating its subdefinitions
  - Enhancement: Deactivation of a permalink for a subdef
  - Enhancement: Improvement of performance when deleting items in the quarantine
  - Enhancement: Change of the basic documentary structures
  - Enhancement: Display of the collection in which the media file can be found, in the detailed view
  - Enhancement: Deleting the desired type of documents searched (stories mode)
  - Enhancement: The API returns json by default if the "accept" attribute is not specified
  - BugFix: The search route via the API ne longer returns a 404 error if a collection is not known
  - BugFix: The upload module doesn't work on IE 10 & IE 11
  - BugFix: Adding wma files doesn't work
  - BugFix: Third party applications of a user is deleted when it is itself deleted
  - BugFix: The test button for the FTP export does not work
  - BugFix: Apply a template to a template does not work
  - BugFix: The names of the stories in which media can be found are truncated
  - BugFix: The interface of the suggested values in the Admin does not work
  - BugFix: The report tab:activity does not work on Chrome
  - BugFix: The time of validity is not displayed for the password renewal email
  - BugFix: The focus on the documentary fields labels systematically shows french label
  - BugFix: The "delay" parameter to make gifs is not taken into account
  - BugFix: When adding a term in the thesurus, previous value entered appears at the opening of the modal
  - BugFix: Error when generating SWF subdefinitions
  - BugFix: The "flatten" parameter when generating PDF thumbnails is not taken into account
  - Deprecation: Classic application is now obsolete

___
## 3.8.6 (2015-01-20)

  - BugFix : Fixes the stories editing. When opening an editing form, the style applied to the notice doesn't match its selection
  - BugFix : Fixes the sending of a return receipt (attributed in the headers of the email) at the export
  - BugFix : Fixes the SMTP field in the Administration panel which is pre filled with a wrong information
  - BugFix : Fixes a bad mapping of the registration fields on the homepage and the displayed fields in the registration requests in the Administration
  - BugFix : In the detailed view, fixes the list of the stories titles which is truncated.
  - BugFix : Fixes Oauth 2.0, the authorization of the client applications is not systematically requested when logging in.
  - BugFix : When uploading documents, the first status is not taken into account
  - BugFix : Fixes the cache invalidation of the status bits icons when changed in Admin section
  - BugFix : Fixes the reordering of the media in a basket
  - BugFix : Fixes the control of field "name" when creating a push or a feedback
  - BugFix : Fixes Oauth 2.0 message when the connection fails
  - BugFix : Fixes the suppression of diffusion lists on IE9
  - BugFix : Fixes the anonymous download when a user is logged off
  - BugFix : Fixes the setup of the default display mode of the collections (stamp/watermark) on a non authenticated mode
  - BugFix : Fixes the printing of the thumbnails of documents for the videos or PDFs
  - BugFix : Fixes the reordering of the basket when the documents come from n different collections
  - BugFix : Fixes the application of the "status bits" when the status bit is defined by the task "RecordMover"
  - BugFix : Fixes the detection of duplicates for PDF files
  - BugFix : Fixes the rewriting of metadata of a document, when the name space is empty
  - BugFix : Fixes the injection of the rights of a user for a connection via Oauth2
  - BugFix : Fixes the invalidation of the cache when disassembling a databox
  - BugFix : Fixes the sorting criteria by date and by field, according to users rights
  - BugFix : Fixes the right to download for the guest access
  - BugFix : Fixes the report generation for the number of downloads and connections
  - BugFix : Fixes the memory use of the task for the the sub-definitions creation
  - BugFix : Fixes the generation of sub-definitions when editing the sub-definitions task
  - BugFix : Fixes the display of multivalued fields in the editing window
  - BugFix : Fixes the adding of a term in the candidates which was is not detected as present in the candidates
  - BugFix : Fixes the users' rights when using the API
  - BugFix : When being redirected, fixes the add of parameters after login.
  - BugFix : Fixes the thumbnails' size of EPS files.
  - BugFix : The "Delete" action of a task ("Record Mover" type) is now taken into consideration.
  - BugFix : The edition dates of a record sent back by the API are now fixed
  - BuxFix : Writing of IPTC fields is fixed, when setting up a stamp on a media (image type). 
  - Enhancement : Possibility to adapt a task "creation of subdefinition", by database and type of document 
  - Enhancement : Reporting modifications of Flickr & Dailymotion APIs (Bridge feature).
  - Enhancement : Adding the possibility to overload the name space reserved for the cache
  - Enhancement : Adding the possibility to deactivate the use of the TaskManager by instance
  - Enhancement : Adding an extended format for the API replies. Get more information about Phraseanet records in one API request.
  - Enhancement : Adding a block for the help text of Production when no result is displayed to authorize the modification of this text via a plugin
  - Enhancement : Adding the possibility to deactivate the notifications to the users for a new publication
  - Enhancement : Adding the possibility to modify the rotation of pictures representing the videos and PDF files
  - Enhancement : Adding the possibility to serve the thumbnails of the application in a static way for improved performances
  - Enhancement : Adding the possibility to deactivate the lazy load for the thumbnails
  - Enhancement : The tasks can now reconnect automatically to MySQL
  - Enhancement : The sorting on the fields "Number" is now possible
  - Enhancement : The sub-definition creation task now displays the remaining number of sub-definitions to create
  - Enhancement : Adding the date of edition of the media
  - Enhancement : Use of http cache for the display of documents
  - Enhancement : Adding the possibility to deactivate the CSRF for the authentication form
  - NewFeature : Adding a Vagrant VM (for developers and testers). The setup is quicker: development environments made easy.
  - NewFeature : Adding a command for the file generation crossdomain.xml depending on the configuration.

___
## 3.8.5 (2014-07-08)

  - BugFix : Fix Flickr connexion throught Bridge Application
  - BugFix : Fix broken Report Application
  - BugFix : Fix "force authentication" option for push validation
  - BugFix : Fix display of "edit" button for a validation accordint to user rights
  - BugFix : Fix highlight of record title in detailed view
  - BugFix : Fix thumbnail generation for PDF with transparency
  - BugFix : Fix reorder of stories & basket when record titles are too long
  - BugFix : Fix display of separators for multivalued fields in caption
  - Enhancement : Add the possibility to choose a document or a video as a representative image of a story
  - Enhancement : Titles are truncated but still visible by hovering them

___
## 3.8.4 (2014-06-25)

  - BC Break : Drop sphinx search engine highlight support
  - BC Break : Notify user checkbox is now setted to false when publishing a new publication
  - BugFix : Fix database mapping in report
  - BugFix : Fix homepage feed url
  - BugFix : Fix CSV user import
  - BugFix : Fix status icon filename
  - BugFix : Fix highlight in caption display
  - BugFix : Fix bound in caption display
  - BugFix : Fix thumbnail display in feed view
  - BugFix : Fix thesaurus terms order
  - BugFix : Fix metadata filename attibute
  - BugFix : Fix https calls to googlechart API
  - BugFix : Fix API feed pagination
  - BugFix : Fix thumbnail etags generation
  - BugFix : Fix therausus search in workzone
  - BugFix : Fix context menu in main bar in account view
  - BugFix : Fix CSV download for filename with accent
  - BugFix : Fix CSV generation from report
  - BugFix : Fix old password migration
  - BugFix : Fix migration from 3.1 version
  - BugFix : Fix status calculation from XML indexation card for stories
  - BugFix : Fix homepage issue when a feed is deleted
  - BugFix : Fix phraseanet bridge connexion to dailymotion
  - BugFix : Fix unoconv and GPAC detection on debian system
  - BugFix : Fix oauth developer application form submission
  - BugFix : Fix anamorphosis problems for some videos
  - Enhancement : Set password fields as password input
  - Enhancement : Add extra information in user list popup in Push view
  - Enhancement : Force the use of latest IE engine
  - Enhancement : Add feed restriction when requesting aggregated feed in API
  - Enhancement : Add feed title property in feed entry JSON schema
  - Enhancement : Dashboard report is now lazy loaded
  - Enhancement : Update flowplayer version
  - Enhancement : Improve XsendFile command line tools
  - Enhancement : Remove disk IO on media_subdef::get_size function
  - Enhancement : User city is now setted through geonames server
  - Enhancement : Enhancement of Oauth2 integration
  - NewFeature : Add option to restrict Push visualization to Phraseanet users only
  - NewFeature : Add API webhook
  - NewFeature : Add CORS support for API
  - NewFeature : Add /me route in API
  - NewFeature : Add h264 pseudo stream configuration
  - NewFeature : Add session idle & life time in configuration
  - NewFeature : Add possibility to search “unknown” type document through API

___
## 3.8.3 (2014-02-24)

  - BugFix : Fix record type editing.
  - BugFix : Fix scheduler timeout.
  - BugFix : Fix thesaurus tab javascript errors.
  - BugFix : Fix IE slow script error messages.
  - BugFix : Fix basket records sorting.
  - BugFix : Fix admin field editing on a field delete.
  - BugFix : Fix HTTP 400 on email test.
  - BugFix : Fix records export names.
  - BugFix : Fix collection rights injection on create.
  - BugFix : Fix disconnection of removed users.
  - BugFix : Fix language selection on mobile devices.
  - BugFix : Fix collection and databox popups in admin views.
  - BugFix : Fix suggested values editing on Firefox.
  - BugFix : Fix lightbox that could not be load in case some validation have been removed.
  - BugFix : Fix user settings precedence.
  - BugFix : Fix user search by last applied template.
  - BugFix : Fix thesaurus highlight.
  - BugFix : Fix collection sorting.
  - BugFix : Fix FTP test messages.
  - BugFix : Fix video width and height extraction.
  - BugFix : Fix caption sanitization.
  - BugFix : Fix report locales.
  - BugFix : Fix FTP receiver email reception.
  - BugFix : Fix user registration management display.
  - BugFix : Fix report icons.
  - BugFix : Fix report pagination.
  - BugFix : Fix Phrasea SearchEngine cache duration.
  - BugFix : Fix basket caption display.
  - BugFix : Fix collection mount.
  - BugFix : Fix password grant authorization in API.
  - BugFix : Fix video display on mobile devices.
  - BugFix : Fix record mover task.
  - BugFix : Fix bug on edit presets load.
  - BugFix : Fix detailed view access by guests users.
  - Enhancement : Add datepicker input placeholder.
  - Enhancement : Add support for portrait videos.
  - Enhancement : Display terms of use in a new window.
  - Enhancement : Increase tasks memory limit.
  - Enhancement : Add an option to reset advanced search on production reload.
  - Enhancement : Update task manager log messages.
  - Enhancement : Update to Symfony 2.3.9.
  - Enhancement : Add plugins:list command.
  - Enhancement : Images and Videos are not interpolated anymore.
  - Enhancement : Add option to disable filesystem logs.
  - Enhancement : Add compatibility with PHP 5.6.

___
## 3.8.2 (2013-11-15)

  - BugFix : Locale translation may block administration module load.

___
## 3.8.1 (2013-11-15)

  - BugFix : IE 6 homepage error message is broken.
  - BugFix : Databox fields administration is broken on firefox.
  - BugFix : Report CSS is broken.
  - BugFix : Databox fields administration has some behavior bugs.
  - BugFix : Install data-path is not saved.
  - BugFix : Third-party applications are displayed disabled when enabled and vice-versa.
  - BugFix : Increase tasks default memory limit.
  - BugFix : Oauth2 password grant_type authentication is broken.
  - BugFix : CSS issues on mobile devices.
  - BugFix : Editing records from multiple databoxes triggers a fatal error.
  - BugFix : API search query is discarded with GET method.
  - BugFix : Wrong offset for Classic query result.
  - BugFix : API does not return SearchEngine suggestions correctly.
  - BugFix : SearchEngine collection filter does not work in Classic.
  - BugFix : Unable to start scheduler on Windows platform.
  - BugFix : Resizing images is broken on mobile devices in landscape mode.
  - BugFix : Text input color is not correctly rendered on old IEs.
  - BugFix : IE11 is not recognize as HTML5 compatible.
  - BugFix : Disallow push when records can not be pushed.
  - BugFix : Upgrade data command fails.
  - BugFix : Export by mail fails.
  - BugFix : ACL cache issue.
  - BugFix : Registration collection auto-selection is broken.
  - BugFix : Allow thesaurus browsing to non-thesaurus-admins.
  - BugFix : Datepickers displays incorrectly on firefox.
  - BugFix : Bridge playlists loading fails.
  - BugFix : Editing modal box is broken on IE7.
  - BugFix : A user can remove himself from the admin panel.
  - BugFix : Basket export fails.
  - BugFix : Allow stemmed search only if stemming is enabled.
  - BugFix : Reset date sort to the correct value on advanced-search reset.
  - BugFix : Disable SQL logging when in non-dev environment.
  - BugFix : Task-Manager scheduler randomly stops.
  - BugFix : Increase usr_login size, display error if login is longer than possible.
  - Enhancement : Allow default user settings customisation.
  - Enhancement : Propose rights reset prior apply template.
  - Enhancement : Enhance CSS selector for IE performance.
  - Enhancement : Sanitize caption XML values.
  - Enhancement : Add checkbox on feed creation to disable email notifications.
  - Enhancement : Add Bootstrap Carousel & Galleria to homepage presentation mode.
  - Enhancement : Push or feedback names are now mandatory.
  - Enhancement : Add Phraseanet twig namespace.
  - Enhancement : Allow video bitrate up to 12M.

___
## 3.8.0 (2013-09-26)

  - BC Break : Removed `bin/console check:system` command, replaced by `bin/setup check:system`.
  - BC Break : Removed `bin/console system:upgrade` command, replaced by `bin/setup system:upgrade`.
  - BC Break : Removed `bin/console check:ensure-production-settings` and `bin/console check:ensure-dev-settings`
    commands, replaced by `bin/console check:config`.
  - BC break : Configuration simplification, optimized for performances.
  - BC Break : Time limits are now applied on templates application.

  - SwiftMailer integration (replaces PHPMailer).
      - Emails now include an HTML view.
      - Emails can now have a customized subject prefix.
      - Emails can be sent to SMTP server using TLS encryption (only SSL was supported).
  - Sphinx-Search is now stable (require Sphinx-Search 2.0.6).
  - Add support for stemmatisation in Phrasea-Engine.
  - Add bin/setup command utility, it is now recommanded to use `bin/setup system:install`
    command to install Phraseanet.
  - Lots of cleanup and code refactorisation.
  - Add bin/console mail:test command to check email configuration.
  - Admin databox structure fields editing redesigned.
  - Refactor of the configuration tester.
  - Refactor authentication, add support for external authentication providers
      - Support for Facebook, Twitter, Viadeo, Github, Linkedin, Google-Plus.
  - Add `Link` header in permalink resources HTTP responses.
  - Global speed improvement on report.
  - Upload now monitors number of files transmitted.
  - Add bin/developer console for developement purpose.
  - Add possibility to delete a basket from the workzone basket browser.
  - Add localized labels for databox documentary fields.
  - Add localized labels for databox collections.
  - Add localized labels for databox status-bits.
  - Add localized labels for databox names.
  - Add plugin architecture for third party modules and customization.
  - Add records sent-by-mail report.
  - User time limit restrictions can now be set per databox.
  - Add gzip/bzip2 options for DBs backup commandline tool.
  - Add convenient XSendFile configuration tools in bin/console :
      - bin/console xsendfile:configuration-generator that generates your
        xsendfile mapping depending on databoxes configuration.
      - bin/console xsendfile:configuration-dumper that dumps your virtual
        host configuration depending on Phraseanet configuration
  - Phraseanet enabled languages is now configurable.

___
## 3.7.15 (2013-09-14)

  - Add Office Plugin client id and secret.

___
## 3.7.14 (2013-07-23)

  - BugFix : Multi layered images are not rendered properly.
  - BugFix : Status editing can be accessed on some records by users that are not granted.
  - BugFix : Records index is not updated after databox structure field rename.
  - Enhancement : Add support for grayscale colorspaces.

___
## 3.7.13 (2013-07-04)

  - Some users were able to access story creation form whereas they were not allowed to.
  - Disable detailed view keyboard shortcuts when export modal is open.
  - Update to PHP-FFMpeg 0.2.4, better support for video resizing.
  - BugFix : Unablt to reject a thesaurus term from thesaurus module.

___
## 3.7.12 (2013-05-13)

  - BugFix : : Removed "required" attribute on non-required fields in order form.
  - BugFix : : Fix advanced search dialog CSS.
  - BugFix : : Grouped status bits are not displayed in advanced search dialog.
  - Enhancement : Locales update.

___
## 3.7.11 (2013-04-23)

  - Enhancement : Animated Gifs (video support) does not requir Gmagick anymore to work properly.
  - BugFix : : When importing users from CSV file, some properties were missing.
  - BugFix : : In Report, CSV export is limited to 30 lines.

___
## 3.7.10 (2013-04-03)

  - BugFix : : Permalinks pages may be broken.
  - BugFix : : Permalinks always expose the file extension of the original document.
  - BugFix : : Thesaurus multi-bases queries may return incorrect proposals.
  - BugFix : : Phraseanet installation fails.
  - BugFix : : Consecutive calls to image tools may fail.

___
## 3.7.9 (2013-03-27)

  - BugFix : : Detailed view does not display the right search result.
  - BugFix : : Twitter and Facebook share are available even if it's disabled in system settings.
  - Add timers in API.
  - Permalinks now expose a filename.
  - Permalinks returned by the API now embed a download URL.
  - Bump to API version 1.3.1 (see https://docs.phraseanet.com/3.7/en/Devel/API/Changelog.html).

___
## 3.7.8 (2013-03-22)

  - BugFix : : Phraseanet API does not return results at correct offset.
  - BugFix : : Manual thumbnail extraction for videos returns images with anamorphosis.
  - BugFix : : Rollover images have light anamorphosis.
  - BugFix : : Document and sub-definitions substitution may not work properly.
  - Add preview and caption to order manager.
  - Add support for CMYK images.
  - Preserve ICC profiles data in sub-definitions.

___
## 3.7.7 (2013-03-08)

  - BugFix : : Archive task fails with stories.
  - Update of dutch locales.
  - BugFix : : Fix feeds entry notification display.
  - BugFix : : Read receipts are not associated to email for push and validation.

___
## 3.7.6 (2013-02-01)

  - BugFix : : Load of a publication entry with a publisher that refers to a deleted users fails.
  - BugFix : : Wrong ACL check for displaying feeds in Lightbox (thumbnails are displayed instead of preview).
  - Releasing a validation feedback now requires at least one agreement.
  - BugFix : : Lightbox zoom fails when image is larger than container.
  - BugFix : : Landscape format images are displayed with a wrong ratio in quarantine.
  - General enhancement of Lightbox display on IE 7/8/9.

___
## 3.7.5 (2013-01-09)

  - Support of Dailymotion latest API.
  - BugFix : : Bridge application creation is not possible after having upload a file.
  - Upload speed is now in octet (previously in bytes).
  - Upload is de-activated when no data box is mounted.
  - BugFix : : Lightbox display is broken on IE 7/8.
  - BugFix : : Collection setup via console throws an exception.
  - BugFix : : Metadata extraction via Dublin Core mapping returns broken data.
  - BugFix : : Minilogos with a size less than 24px are resized.
  - BugFix : : Watermark custom files are not handled correctly.
  - BugFix : : XML import to metadata fields that do not have proper source do not work correctly.
  - BugFix : : Databox unmount can provide 500's to users that have attached stories to their work zone.

___
## 3.7.4 (2012-12-20)

  - BugFix : : Upgrade from 3.5 may lose metadatas.
  - BugFix : : Selection of a metadata source do not behave correctly.
  - BugFix : : Remember collections selection on production reload.
  - BugFix : : Manually renew a developer token fails.
  - BugFix : : Terms Of Use template displays HTML entitites.
  - Replace javascript alert by Phraseanet dialog box in export dialog box.
  - Video subdef GOP option has now 300 as max value with steps of 10.
  - BugFix : : Some subdef options are not saved correctly (audio samplerate, GOP).
  - Support for multi-layered tiff.
  - BugFix : : Long collection names are not displayed correctly.
  - BugFix : : Document permalinks were not correctly supported.
  - BugFix : : Export name containing non ASCII are now escaped.
  - Default structure now have a the thumbtitle attribute correctly set up.
  - Chrome mobile User Agent is now supported.
  - BugFix : : Remove minilogos do not work.
  - BugFix : : Send orders do not triggers notifications.
  - BugFix : : Story thumbnails are not displayed correctly.
  - BugFix : : Add dutch (nl_NL) support.

___
## 3.7.3 (2012-11-09)

  - BugFix : : Security flaw (thanks TEHTRI-Security http://www.tehtri-security.com/).
  - BugFix : : Thesaurus issue when a term contains HTML entity.
  - BugFix : : Video width and height are now multiple of 16.
  - BugFix : : Download over HTTPS on IE 6 fails.
  - BugFix : : Permalinks that embeds PDF are broken.
  - BugFix : : Lightbox shows record preview at load even if the user does not have the right to access it.
  - BugFix : : Reminders that have been sent to validation participants are not saved.
  - BugFix : : IE 6 is now correctly handled in Classic module.
  - BugFix : : Download of a basket with a title containing a slash ('/') fails.
  - BugFix : : Add check on posix extension alongside pcntl extension.
  - BugFix : : Some process may fail with pcntl extension.
  - File-info mime-type guesser is deprecated in favor of binary mime-type guesser.
  - Add an option to force Terms of Use re-validation for each export.
  - Move binary configuration to config file (config/binaries.yml).
  - Lazy load thumbnails in result view.
  - When duplicating rights (at collection creation), quotas, masks and time-restrictions are now copied.
  - Add Wincache support.
  - Add Dutch localization.
  - Add Expiration cache strategy for thumbnail-class sub definitions.
  - Display job and company in Push / Validation user search results.
  - Add a captcha field for registration.
  - Bridge accounts are now deletable.
  - Mails links are now clickable in Thunderbird and Outlook.
  - Emails list in mail export now supports comma and space separators.

___
## 3.7.2 (2012-10-04)

  - Significant speed enhancement on thumbnail display.
  - Add a purge option to quarantine.
  - BugFix : ascending date sort in search results.
  - Multiple thesaurus fixes on IE.
  - BugFix : description field source selection.
  - Add option to rotate multiple image.
  - `Remember-me` was applied even if the box was not checked.

___
## 3.7.1 (2012-09-18)

  - Multiple fixes in archive task.
  - Add options -f and -y to upgrade command.
  - Add a Flash fallback for browser that does not support HTML5 file API.
  - BugFix : upgrade from version 3.1 and 3.5.
  - BugFix : : Print tool is not working on IE version 8 and less over HTTPS.

___
## 3.7.0 (2012-07-24)

  - Lots of graphics enhancements.
  - Windows Server 2008 support.
  - Add business fields.
  - Add new video formats (HTML5 compatibility).
  - Add target devices for subviews.
  - Thumbnail extraction tool for videos.
  - Upgrade of the Phraseanet API to version 1.2 (see https://docs.phraseanet.com/3.7/en/Devel/API/Changelog.html#id1).
  - Phraseanet PHP SDK http://phraseanet-php-sdk.readthedocs.org/.

___
## 3.6.5 (2012-05-11)

  - BugFix : : Bridge buttons are not visible on some browsers.
  - Youtube and Dailymotion APIs updates.
  - Stories can now be deleted from the work zone.
  - Push and validation logs were missing.
    
___
## 3.6.4 (2012-04-30)

  - BugFix : DatePicker menus do not format date correctly.
  - BugFix : Dead records can remain in orders and may broke order window.

___
## 3.6.3 (2012-04-26)

  - BugFix : selection in webkit based browers.

___
## 3.6.2 (2012-04-19)

  - BugFix : : Users can be created by some pushers.
  - BugFix : : Collection owner can not disable watermark.
  - BugFix : : Basket element reorder issues.
  - BugFix : : Multiple order managers can not be added.
  - BugFix : : Basket editing can fail.
  - Remove original file extension for downloaded files.
  - Template is not applied when importing users from a file.
  - Document + XML hot folder import produces corrupted files.
  - Enhanced Push list view on small device.

___
## 3.6.1 (2012-03-27)

  - BugFix : upgrade from 3.5 versions with large datasets.

___
## 3.6.0 (2012-03-20)

  - Add a Vocabulary mapping to multivalued fields.
  - Redesign of Push and Feedback.
  - Add shareable users list for use with Push and Feedback.
  - WorkZone sidebar redesign.
  - Add an `archive` flag to baskets.
  - Add a basket browser to browse archived baskets.
  - New API 1.1, not compliant with 1.0, see release note v3.6 https://docs.phraseanet.com/3.6/en/Admin/Upgrade/3.6.html.
