# Contributing

Issues and pull requests are welcome in this repository. The `blockberg-*` repositories are read-only copies.

- **A security problem** is not an issue: see [SECURITY.md](SECURITY.md)
- **A larger change**: open an issue first, so nobody works for nothing
- **Set up**: everything runs in Docker, see `make help`. `make test` and `make npm test` run the tests
- **Style**: `make cs-fix` for PHP, `make npm run lint` for JavaScript. New files start with the same header as the others
- **Tests** come with every change; CI has to be green
- **Commits**: `[Area] Feature | What Changed`, as in the history
- **Code of others**: nothing is copied from WordPress or Gutenberg; their npm packages are used as they are

Your contribution is published under the licence of this repository, MIT.
