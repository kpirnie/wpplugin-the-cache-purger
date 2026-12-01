# Contributing to The Cache Purger

Thanks for taking the time to contribute. This guide covers how to report problems, set up a development environment, and submit changes.

## Reporting bugs

Open an [issue](https://github.com/kpirnie/wpplugin-the-cache-purger/issues) and include:

- What you expected to happen and what actually happened
- Steps to reproduce
- Your The Cache Purger version or commit, and how you run it (WordPress and PHP versions, and which cache integrations are enabled)
- Relevant log output

Remove passwords, tokens, keys, and private hostnames from anything you post.

**Security problems must not be reported in public issues.** Follow [SECURITY.md](SECURITY.md) instead.

## Suggesting features

Open an issue describing the problem you want solved before writing code. For larger changes this avoids work on something that doesn't fit the project.

## Development setup

Requirements:

- WordPress 6.2 or newer and PHP 8.2 or newer
- Composer, WP-CLI with the i18n command, Bash, and rsync

```bash
git clone https://github.com/kpirnie/wpplugin-the-cache-purger.git
cd wpplugin-the-cache-purger
git checkout develop
./build.sh
```

Install the generated plugin from `distribute/` on a local WordPress site.

## Project layout


| Path | Purpose |
| ---- | ------- |
| `source/` | Plugin source, WordPress.org readme, and settings documentation |
| `distribute/` | Generated, installable plugin with bundled dependencies |

## Making changes

1. Fork the repository and create a branch from `develop`: `git checkout -b feature/short-description`
2. Keep the change focused. Don't mix unrelated fixes, refactors, or reformatting into the same pull request.
3. Match the surrounding code: naming, comment style, and error handling.
4. Comment new code properly, following the project's documentation style.
5. Run the checks below.

```bash
find source -name '*.php' -exec php -l {} \;
./build.sh
```

Keep credentials and `.env` files out of commits. Update the tracked `distribute/` directory only when requested for a release.

## Pull requests

- Target the `develop` branch.
- Describe what changed and why, and link any related issue.
- Note how you tested the change.
- Keep the first line of each commit message short and in the imperative mood, for example `Fix crash when the config file is missing`.

Pull requests are reviewed as time allows. You may be asked for changes before a merge.

## License

By contributing, you agree that your contributions are licensed under the [MIT License](LICENSE).
