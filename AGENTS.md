# Agents — DJ's Tackle

Independent PHP storefront for **DJ's Tackle LLC** (Sterling Heights, MI). Production GitHub: https://github.com/imcdon/djstackle · live: https://djstackle.com

This folder may sit under the Webstar monorepo as a **dev mirror**. Treat the product as **standalone**: live deploy and production commits target `imcdon/djstackle`, not `imcdon/webstar`. Development best practices, security checklist, and shared-shop **upstream** docs live in the local Webstar repo — see [docs/agent/WEBSTAR-POLICY.md](docs/agent/WEBSTAR-POLICY.md).

## Startup protocol (before your first edit)

Read these files in order (parallel reads are fine):

1. [docs/agent/CORE.md](docs/agent/CORE.md) — NAP, URLs, stack, never-commit
2. [docs/agent/ARCHITECTURE.md](docs/agent/ARCHITECTURE.md) — layout, Square wiring, monorepo vs standalone paths
3. [docs/agent/PLAYBOOK.md](docs/agent/PLAYBOOK.md) — task router

Then open playbook-listed deep docs and target code only. Do not bulk-read `shared/shop/vendor/` (standalone) or `clients/shared/shop/vendor/` (monorepo).

Also read [docs/agent/WEBSTAR-POLICY.md](docs/agent/WEBSTAR-POLICY.md) before any commit/push or when touching Square credentials, SMTP, or staging auth.

## Commit and push (owner default)

When Ian says **commit and push** (or similar), treat that as **production**:

- Remote **`https://github.com/imcdon/djstackle`** only — not `imcdon/webstar`.
- Do **not** push site/product changes to the Webstar monorepo unless he explicitly asks to refresh the dev mirror.

If the Cursor workspace root is the monorepo, `git rev-parse --show-toplevel` may point at `webstar-business-solutions/` — that is the wrong repo for this instruction. Run git from a **standalone** clone of `imcdon/djstackle`, or add/push a `djstackle` remote and map `clients/djstackle/` paths to the standalone tree before committing. Full steps: [docs/agent/WEBSTAR-POLICY.md — Commit and push](docs/agent/WEBSTAR-POLICY.md#when-the-user-says-commit-and-push).

## Manifest

Full agent doc index: [docs/agent/README.md](docs/agent/README.md)

Human deploy runbook: [DEPLOY.md](DEPLOY.md) (standalone also has `CUTOVER.md` on GitHub).
