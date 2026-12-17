<?php

namespace App\System;

use GuzzleHttp\Exception\GuzzleException;

/**
 * Command
 * This class' purpose is running commands on remote server in a secure wrapper
 */
class Command
{
    /**
     * Run command as sudo
     *
     * @param $command
     * @param $attributes
     * @param $log
     * @throws GuzzleException
     * @return string
     */
    public static function runSudo($command, $attributes = [], $log = true)
    {
        $command = trim((string) self::format($command, $attributes));

        return self::run(sudo() . $command, $log);
    }

    /**
     * Format's string and cleans it to run securely on remote server
     *
     * @param $command
     * @param $attributes
     * @return array|mixed|string|string[]
     */
    private static function format($command, $attributes = [])
    {
        if (! is_array($attributes)) {
            return $command;
        }

        // One pass over the template: a substituted value is never scanned
        // again, so a value containing another placeholder (e.g. ":name:",
        // which is inserted unescaped) cannot be expanded and break quoting.
        return preg_replace_callback(
            '/@\{:([A-Za-z0-9_]+)\}|\{:([A-Za-z0-9_]+)\}|:([A-Za-z0-9_]+):/',
            function (array $match) use ($attributes) {
                if (($match[1] ?? '') !== '' && array_key_exists($match[1], $attributes)) {
                    return self::clean($attributes[$match[1]]);
                }
                if (($match[2] ?? '') !== '' && array_key_exists($match[2], $attributes)) {
                    return self::cleanWithoutQuotes($attributes[$match[2]]);
                }
                if (($match[3] ?? '') !== '' && array_key_exists($match[3], $attributes)) {
                    return (string) $attributes[$match[3]];
                }

                return $match[0];
            },
            (string) $command
        );
    }

    /**
     * Clean command
     *
     * @param $value
     * @return string
     */
    private static function clean($value): string
    {
        return escapeshellcmd(escapeshellarg((string) $value));
    }

    /**
     * Clean command without adding quotes
     *
     * @param $value
     * @return array|string|string[]|null
     */
    private static function cleanWithoutQuotes($value)
    {
        return preg_replace(
            '/^(\'(.*)\'|"(.*)")$/',
            '$2$3',
            self::clean($value)
        );
    }

    /**
     * Run command
     *
     * @param $command
     * @param $attributes
     * @param $log
     * @return string
     * @throws GuzzleException
     * @throws GuzzleException
     */
    public static function run($command, $attributes = [], $log = true): string
    {
        return trim((string) server()->run(self::format($command, $attributes), $log));
    }

    /**
     * Run command on Liman server
     *
     * @param $command
     * @param $attributes
     * @return string
     */
    public static function runLiman($command, $attributes = []): string
    {
        return trim((string) shell_exec(self::format($command, $attributes)));
    }

    /**
     * Run command on System
     *
     * @param $command
     * @param $attributes
     * @return string
     * @throws GuzzleException
     * @throws GuzzleException
     */
    public static function runSystem($command, $attributes = []): string
    {
        return trim((string) rootSystem()->runCommand(self::format($command, $attributes)));
    }
}
