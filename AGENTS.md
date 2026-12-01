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

## Manifest

Full agent doc index: [docs/agent/README.md](docs/agent/README.md)

Human deploy runbook: [DEPLOY.md](DEPLOY.md) (standalone also has `CUTOVER.md` on GitHub).
