##@ Benchmark

.PHONY: bench

bench: ## bench
	$(DOCKER_COMPOSE) run --rm -u $(USER) -w / cli \
		./vendor/bin/phpbench run ./benchmark --report=aggregate --config=/benchmark/phpbench.json
