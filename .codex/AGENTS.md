# Repository Guidelines

## Project Overview

`kuaukutsu/poc-queue-amqp` is a PHP 8.3+ library for publishing and consuming task queues in RabbitMQ over AMQP 0-9-1. It implements the `kuaukutsu/queue-core` contracts using the asynchronous `thesis/amqp` client.

- `src/Builder.php` builds the publisher and consumer and configures task handlers, interceptors, and error handling.
- `src/Publisher.php` publishes individual tasks and batches with optional publisher confirms. `src/Consumer.php` declares and consumes queues, dispatches tasks, and acknowledges deliveries.
- `tests/simulation/` contains programs that exercise a running RabbitMQ broker. `benchmark/` contains the PHPBench publisher benchmarks. Use the Compose environment for broker-backed checks.

## Development Environment

- Run Composer and the checks in the [workflow guide](../.agents/hooks/guide.md) from the repository root. Testo is the configured test runner. The repository does not track `composer.lock`, so resolve local dependencies for the PHP version you intend to check.
- The agent image uses the VPN container's network namespace. Run the Compose stack on the Docker host. Its `rabbitmq:5672` address is intended for services on the Compose network. Use a reachable endpoint when diagnosing RabbitMQ from the agent.
- Keep point-in-time tool inventories and development environment findings in local notes under `.codex/review/`.

## Documentation

- Keep feature specs and implementation plans local under `.codex/`. Use `.codex/superpowers/specs/` and `.codex/superpowers/plans/` for Superpowers documents. These are working documents for implementation. After release, the code is the source of truth for feature behavior.
- Record lasting decisions and principles in ADRs, PDRs, or DDRs. Add these records to version control under `docs/` when needed.

## Security & Configuration

Do not commit secrets or populated local environment files. Use placeholders when documenting shared environments. The example RabbitMQ credentials in the repository are for the local Compose fixture. Keep the agent VPN checks enabled and keep credentials out of image build output.

## GitHub CLI

- Use `gh` for GitHub and pull request operations. The container entrypoint loads `/run/secrets/agent.env` when available and calls `gh auth setup-git` when `GH_TOKEN` is set.
- In `.codex/herdr.mk`, the Herdr remote-machine bridge invokes the entrypoint via `docker exec`. The direct `hc_codex` target starts Codex without the entrypoint. Use an inherited `GH_TOKEN` when available. Otherwise read only that entry from `/run/secrets/agent.env` if available and pass it to the command environment. Verify access with `gh repo view` before starting an interactive login.
- Keep the token in the command environment and out of logs, command arguments, and repository files. Use the same environment with `gh auth git-credential` for HTTPS Git authentication. If `origin` uses SSH, set an HTTPS push URL for the Git invocation with `git -c remote.origin.pushurl=https://github.com/OWNER/REPO.git push -u origin HEAD`.

## Communication Guidelines

- write all code and code comments in English
- communicate with the user in Russian

## PHP Subagents

- Delegate PHP implementation to `php_engineer`.
- Delegate PHP code review to `php_reviewer`.
- Before delegating PHP test writing, check the suite configuration and development dependencies. Use the configured runner even if other test frameworks are installed as dependencies. If the runner is ambiguous, ask the user which framework to use. Use `test_phpunit_writer` for PHPUnit and the appropriate Testo template for Testo.
- When using Testo, prefer TDD for new features. Start with `test_testo_writer_tdd` to write and verify a failing test for the agreed behavior. Delegate implementation to `php_engineer` and rerun the same test afterward. Use `test_testo_writer` when adding tests to existing behavior outside TDD.

## Fleet Orchestrator Delivery

- The orchestrator completes fleet work that changes the repository by opening the pull requests and reporting their links and verification status.
- Use one pull request for changes that need to be reviewed and merged together. Open separate pull requests for subtasks that can be reviewed and merged independently.

## Fleet Orchestrator Pause

- Pause the fleet when the orchestrator or any worker receives a usage notice showing 15% or less remaining in the current five-hour limit. Stop dispatching assignments and starting new checks.
- Ask active workers to save their current changes and report what is complete, verified, or pending before ending their turns. Once they have finished, clean up their Herdr terminals. Preserve their worktrees, branches, local commits, and any uncommitted changes for resumption.
- Save a checkpoint under `.codex/status/` with the worktree paths, relevant commit IDs, verification results, open blockers, and the next steps. Report the checkpoint path and outstanding work to the user and the parent terminal, if named.

## Branch and Worktree Cleanup

- After a pull request is merged, verify that its changes are in the target branch. Remove the worktrees and local and remote branches you created for that work. Preserve any unmerged changes and workspaces used for other tasks.
- After verifying that all of the task's changes are merged into the intended target branch, remove temporary task artifacts such as working specs, checkpoints, logs, and patches. Preserve requested deliverables, including local notes or reports, and artifacts used by other tasks.
- During task cleanup, use `hc ls --all` and the recorded terminal IDs to identify terminals opened for implementation, testing, and review. Stop live task terminals with `hc kill <id>` and remove any finished task terminals that remain with `hc rm <id>`. Run `hc ls --all` again to verify the task terminals are gone. Preserve terminals used for other work.

## Working with Herdr (`hc`)

You run inside a Linux Docker container. The `hc` CLI in this container talks to a herdr-core that also runs here. The host's Herdr App shows this core as a remote machine, so every terminal you create is visible to the user there.

- Use `hc` to create and manage terminals. Consult `hc --skill` and `hc <command> --help` for the installed CLI.
- Start worker terminals on the same Herdr machine. They share the agent container's network and filesystem. Use `hc` for launches and the GitHub CLI guidance above for credential handling.
- Record the terminal ID returned by `hc run`. Check `first_message.sent` and inspect `hc get <id>` and `hc read <id>` if delivery failed. Check progress with `hc ls` and `hc wait <id>`.
- Give each sub-agent a narrow, self-contained task and its own working area. Do not let two sub-agents edit the same files at once.
- Stop terminals you no longer need.

### PHP templates

Check `hc templates` before delegation. Each local `~/.config/herdr-core/templates/<role>.md` uses YAML frontmatter with `name`, `description`, and `command`. Start the command with `codex --no-daemon -c check_for_update_on_startup=false`. Append `--model <model> -c model_reasoning_effort=<effort>` where the table specifies both values. The startup check setting prevents the container's Codex from attempting a global npm update during startup.

When creating or refreshing a template, copy the name, description, and body (`developer_instructions`) from the installed PHP plugin's `codex/agents/<role>.toml`. Use the `test_testo_writer` role as the basis for `test_testo_writer_tdd` and preserve the TDD template's distinct name, description, and test-first workflow. The body supplies the role instructions in the first message. Assign work directly to the worker and prohibit recursive delegation.

| Template | Model | Reasoning effort | Scope |
|---|---|---|---|
| `php_engineer` | `gpt-6.2-sol` | `high` | Implement production PHP within the assigned files and contracts. |
| `test_testo_writer` | `gpt-6.2-sol` | `high` | Write and run focused Testo tests for existing behavior. |
| `test_testo_writer_tdd` | `gpt-6.2-sol` | `high` | Write and run failing Testo tests for the agreed behavior before implementation. |
| `test_phpunit_writer` | Template default | Template default | Write and run focused PHPUnit tests when PHPUnit is the configured runner. |
| `php_reviewer` | `gpt-6.3-astra` | `medium` | Review the specified diff read-only and report findings with file and line references. |

Pass the task on launch. Expand the parent's terminal ID in the launching shell so the worker knows where to report completion or blockers. Replace the example scope with the actual assignment.

```sh
hc run --bg --rm --cwd /app --name implementation php_engineer "Implement <scope>. Report via hc send $HC_TERMINAL_ID '<result>'."
hc run --bg --rm --cwd /app --name tests test_testo_writer "Test <scope>. Report via hc send $HC_TERMINAL_ID '<result>'."
hc run --bg --rm --cwd /app --name tdd-tests test_testo_writer_tdd "Write failing Testo tests for <agreed behavior>. Report via hc send $HC_TERMINAL_ID '<result>'."
hc run --bg --rm --cwd /app --name review php_reviewer "Review <diff> read-only. Report via hc send $HC_TERMINAL_ID '<result>'."
```
