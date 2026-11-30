# Agent skills

Curated subset of community skills for architecture and DDD. They are
instructions for coding agents, not executable code.

## Sources

| Skill | Source | Pinned commit | License |
|---|---|---|---|
| `ports-and-adapters` | [dev-toolings/superpowers-symfony](https://github.com/dev-toolings/superpowers-symfony) | `83522d88f20313c1db6f042a5a49c0e9e0b258b1` | MIT |
| `value-objects-and-dtos` | same | same | MIT |
| `controller-cleanup` | same | same | MIT |
| `interfaces-and-autowiring` | same | same | MIT |
| `quality-checks` | same | same | MIT |
| `ddd-playbook` | [salimramirez/agent-skills](https://github.com/salimramirez/agent-skills) | `7c23b8a84b394edcc027e84b884703d912606085` | MIT |

License texts are in `LICENSE-superpowers-symfony` and `LICENSE-ddd-playbook`.

## Why this subset

- `ports-and-adapters` — hexagonal architecture for Symfony: domain,
  application, infrastructure, ports and adapters.
- `value-objects-and-dtos` — tactical DDD without over-engineering.
- `controller-cleanup` — thin controllers, logic in services/handlers.
- `interfaces-and-autowiring` — Symfony DI, `#[Target]`, decoration.
- `quality-checks` — matches our PHPStan, php-cs-fixer and test workflow.
- `ddd-playbook` — strategic DDD: bounded contexts, ubiquitous language,
  aggregates, domain events.

We intentionally do not vendor the full 44-skill Superpowers Symfony set:
Doctrine, API Platform, Messenger and security skills are not relevant yet and
would add noise.

## Updating

Copy files from the pinned commits above, review the diff, and update the
pinned commit in this table. Keep the upstream `SKILL.md` and `reference.md`
structure.
