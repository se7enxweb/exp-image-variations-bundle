# Contributing

- Open an issue first for larger changes, so the approach can be agreed.
- Keep the code compatible with PHP 7.4 to 8.6 (no constructor promotion, union types, match, enums, readonly,
  nullsafe operator or named arguments) and lint with every PHP version you can.
- Run the tests: `php tests/run.php path/to/project/vendor/autoload.php` (without an autoloader only the pure tests run).
- Commit messages start with `Added:`, `Updated:`, `Removed:` or `Renamed:` and say what changed and why.
- Use American English spelling; write "Exponential" for the product.
- Contributions are accepted under the GNU GPL v2 or any later version.
