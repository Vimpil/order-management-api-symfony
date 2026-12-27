# Scope of the MIT license

This project was written for a technical assignment. The [MIT license](LICENSE) applies to the code and text written for this repository, with the exceptions below.

**Not covered.** The MIT license grants no rights to the database schema that came with the assignment, or to material that reproduces it:

- `docker/mysql/dump.sql` and `docker/mysql/improved_schema.sql`
- `migrations/`
- `src/Entity/`
- the table and column names, column comments and assignment requirements wherever else they are quoted, including the README

The company that set the assignment, and the outside service that the price lookup reads (`PRICE_BASE_URL` in `.env`), keep whatever rights they have in this material. No permission to reuse it is given here. This is why `composer.json` still says `proprietary` for the package as a whole.

Third-party packages in `vendor/` keep their own licenses.
