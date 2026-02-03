<?php

namespace CommonBackendUtils\php;

class PhpTooling
{
    public static function benchmark(callable $callback, int $iterations = 1): float
    {
        $start = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            $callback();
        }
        return microtime(true) - $start;
    }

    public static function dump(mixed $var): string
    {
        ob_start();
        var_dump($var);
        return ob_get_clean();
    }
    
    public static function getCaller(): string
    {
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2);
        return $trace[1]['file'] . ':' . $trace[1]['line'];
    }
}
