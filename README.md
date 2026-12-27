[![License](https://img.shields.io/github/license/ImpressCMS/impresscms-module-library_ipf.svg?maxAge=2592000)](License.txt) 
	[![GitHub release](https://img.shields.io/github/release/ImpressCMS/impresscms-module-library_ipf.svg?maxAge=2592000)](https://github.com/ImpressCMS/impresscms-module-library_ipf/releases) 
		[![This is ImpressCMS module](https://img.shields.io/badge/ImpressCMS-module-F3AC03.svg?maxAge=2592000)](http://impresscms.org)
# Library
ImpressCMS Simple Library

## Releasing
1. Set `version` (and `status_version`) in `src/icms_version.php`. Merge to the default branch.
2. On GitHub, create a new release with a new tag and publish it.
3. The `Build release zip` workflow (`.github/workflows/release-build.yml`) runs `php bin/build-release.php --exclude=rector.php` and attaches `library-<version>.zip` to the release.

The zip name comes from `src/icms_version.php`, not from the tag, so update the version before you publish the release. The zip contains `modules/library/` with the contents of `src/` (without `rector.php`) and `docs/`.

To build the zip locally, run `php bin/build-release.php --exclude=rector.php` (needs the PHP zip extension). The result is written to `dist/`.
