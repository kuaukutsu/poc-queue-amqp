##@ Benchmark

.PHONY: bench

bench: ## bench
	$(DOCKER_COMPOSE) run --rm -u $(USER) -w /app cli \
		./vendor/bin/phpbench run ./benchmark --report=aggregate --config=/app/benchmark/phpbench.json
