<?php

use Illuminate\Support\Facades\DB;
use sbamtr\LaravelQueryEnrich\QE;
use Workbench\BaseTest\BaseBasicFunctionsTest;

class SQLServerBasicFunctionsTest extends BaseBasicFunctionsTest
{
    protected function getDatabaseEngine(): string
    {
        return 'sqlsrv';
    }

    public function testUnixHandlesDatesOutsideThe32BitEpochRange(): void
    {
        $result = DB::query()->select([
            QE::unix('2040-01-01T01:00:00+01:00')->as('future_epoch'),
            QE::unix('1969-12-31T23:59:59.750+00:00')->as('negative_epoch'),
        ])->first();

        self::assertEquals(2208988800, $result->future_epoch);
        self::assertEquals(-1, $result->negative_epoch);
    }
}
