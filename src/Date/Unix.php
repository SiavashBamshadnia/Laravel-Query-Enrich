<?php

namespace sbamtr\LaravelQueryEnrich\Date;

use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use sbamtr\LaravelQueryEnrich\DBFunction;
use sbamtr\LaravelQueryEnrich\EDatabaseEngine;

/**
 * Returns whole seconds since the Unix epoch for a date or datetime.
 */
class Unix extends DBFunction
{
    private bool $useCurrentTime;

    public function __construct(private mixed $parameter = null)
    {
        $this->useCurrentTime = func_num_args() === 0;
    }

    protected function getQuery(): string
    {
        if ($this->parameter instanceof DateTimeInterface) {
            return (string) $this->parameter->getTimestamp();
        }

        $engine = $this->getDatabaseEngine();
        $parameter = null;

        if (!$this->useCurrentTime) {
            $parameter = is_string($this->parameter) ? DB::escape($this->parameter) : $this->escape($this->parameter);

            if ($engine === EDatabaseEngine::PostgreSQL && (is_string($this->parameter) || $this->parameter === null)) {
                $parameter = "cast({$parameter} as timestamp with time zone)";
            }
        }

        return match ($engine) {
            EDatabaseEngine::MySQL      => "floor(unix_timestamp({$parameter}))",
            EDatabaseEngine::SQLite     => "cast(strftime('%s', ".($parameter ?? "'now'").') as integer)',
            EDatabaseEngine::PostgreSQL => 'floor(extract(epoch from '.($parameter ?? 'statement_timestamp()').'))',
            EDatabaseEngine::SQLServer  => "datediff_big(second, cast('1970-01-01T00:00:00+00:00' as datetimeoffset), "
                .'cast('.($parameter ?? 'sysdatetimeoffset()').' as datetimeoffset))',
        };
    }
}
