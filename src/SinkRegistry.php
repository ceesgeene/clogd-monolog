<?php

declare(strict_types=1);

namespace Clogd\Monolog;

use Clogd\SinkOption;
use Monolog\Handler\HandlerInterface;

/**
 * Sink names mapped to lazy factories and the options each one declares.
 * Only declared options are read (LOG_<SINK>_<OPTION>); the factory gets them with lowercase
 * names and may return null when the sink is unavailable, such as a missing DSN. Declare an
 * option with SinkOption::secret() when its value must never show in dumps or redacted exports.
 */
final class SinkRegistry
{
    /** @var array<string, \Closure(array<string, string>): ?HandlerInterface> */
    private array $factories = [];

    /** @var array<string, list<string|SinkOption>> */
    private array $options = [];

    /**
     * @param callable(array<string, string>): ?HandlerInterface $factory
     * @param list<string|SinkOption> $options the options the sink reads, e.g. ['format', SinkOption::secret('dsn')]
     */
    public function add(string $name, callable $factory, array $options = []): self
    {
        $key = self::key($name);
        $this->factories[$key] = $factory(...);
        $this->options[$key] = $options;
        return $this;
    }

    public function has(string $name): bool
    {
        return isset($this->factories[self::key($name)]);
    }

    /** @return array<string, list<string|SinkOption>> sink => declared options, for ConfigBuilder::available() */
    public function available(): array
    {
        return $this->options;
    }

    /** @param array<string, string> $options */
    public function create(string $name, #[\SensitiveParameter] array $options): ?HandlerInterface
    {
        $factory = $this->factories[self::key($name)] ?? null;
        return $factory === null ? null : $factory($options);
    }

    /** The core's rule for sink names: "My-Sink" and "my_sink" are one sink. */
    private static function key(string $name): string
    {
        return strtolower(str_replace('-', '_', trim($name)));
    }
}
