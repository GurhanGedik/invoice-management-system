<?php
/**
 * Basit Dependency Injection Container
 */

class Container
{
    private static array $bindings = [];
    private static array $instances = [];

    public static function bind(string $abstract, callable $concrete): void
    {
        self::$bindings[$abstract] = $concrete;
    }

    public static function singleton(string $abstract, callable $concrete): void
    {
        self::$bindings[$abstract] = function () use ($concrete) {
            if (!isset(self::$instances[$abstract])) {
                self::$instances[$abstract] = $concrete();
            }
            return self::$instances[$abstract];
        };
    }

    public static function make(string $abstract)
    {
        if (isset(self::$instances[$abstract])) {
            return self::$instances[$abstract];
        }

        if (isset(self::$bindings[$abstract])) {
            return self::$bindings[$abstract]();
        }

        throw new Exception("Binding not found for: $abstract");
    }
}