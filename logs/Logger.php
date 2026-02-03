<?php

namespace CommonBackendUtils\logs;

class Logger
{
    private string $logFile;
    private int $logLevel;

    public const DEBUG = 100;
    public const INFO = 200;
    public const NOTICE = 250;
    public const WARNING = 300;
    public const ERROR = 400;
    public const CRITICAL = 500;
    public const ALERT = 550;
    public const EMERGENCY = 600;

    private const LEVELS = [
        self::DEBUG => 'DEBUG',
        self::INFO => 'INFO',
        self::NOTICE => 'NOTICE',
        self::WARNING => 'WARNING',
        self::ERROR => 'ERROR',
        self::CRITICAL => 'CRITICAL',
        self::ALERT => 'ALERT',
        self::EMERGENCY => 'EMERGENCY',
    ];

    public function __construct(string $path = null, int $minLevel = self::DEBUG)
    {
        $this->logFile = $path ?? sys_get_temp_dir() . '/app.log';
        $this->logLevel = $minLevel;
        
        $dir = dirname($this->logFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    public function log(int $level, string $message, array $context = []): void
    {
        if ($level < $this->logLevel) {
            return;
        }

        $levelName = self::LEVELS[$level] ?? 'UNKNOWN';
        $timestamp = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? json_encode($context) : '';
        
        // Handle exception objects in context specifically for better logging
        if (isset($context['exception']) && $context['exception'] instanceof \Throwable) {
            $e = $context['exception'];
            $contextStr .= " | Exception: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine();
            $contextStr .= "\nStack Trace: " . $e->getTraceAsString();
            unset($context['exception']);
        }

        $entry = sprintf("[%s] %s.%s: %s %s%s", $timestamp, 'APP', $levelName, $message, $contextStr, PHP_EOL);

        file_put_contents($this->logFile, $entry, FILE_APPEND | LOCK_EX);
    }

    public function debug(string $message, array $context = []): void
    {
        $this->log(self::DEBUG, $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->log(self::INFO, $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->log(self::WARNING, $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->log(self::ERROR, $message, $context);
    }

    public function critical(string $message, array $context = []): void
    {
        $this->log(self::CRITICAL, $message, $context);
    }
}
