<?php

namespace Workbench\BaseTest;

use Carbon\Carbon;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use sbamtr\LaravelQueryEnrich\QE;
use Workbench\App\Models\Author;

use function sbamtr\LaravelQueryEnrich\c;

abstract class BaseBasicFunctionsTest extends BaseTest
{
    public function testEscapeCondition()
    {
        Author::insert([
            'first_name' => $this->faker->firstName,
            'last_name'  => $this->faker->lastName,
            'email'      => $this->faker->email,
        ]);

        $queryResult = Author::whereRaw(
            QE::condition(c('first_name'), 'like', '%%')
        )->count();

        self::assertEquals(0, $queryResult);
    }

    public function testEscapeDatetime()
    {
        $datetime = Carbon::parse($this->faker->dateTime)->toDateTimeString();

        $queryResult = DB::selectOne('SELECT '.QE::raw('?', [$datetime])->as('result'));

        self::assertEquals($datetime, $queryResult->result);
    }

    public function testEscapeNull()
    {
        $queryResult = DB::selectOne('SELECT '.QE::raw('?', [null])->as('result'));

        self::assertNull($queryResult->result);
    }

    public function testUnixConvertsDatesToEpochSeconds(): void
    {
        match ($this->getDatabaseEngine()) {
            'mysql', 'mariadb' => DB::statement("set time_zone = '+00:00'"),
            'pgsql' => DB::statement("set time zone 'UTC'"),
            default => null,
        };

        DB::table('authors')->insert([
            'first_name' => 'Test',
            'last_name'  => 'Author',
            'email'      => 'unix@example.com',
            'created_at' => '2000-01-01 00:01:03',
        ]);

        $result = DB::table('authors')->select([
            QE::multiply(QE::floor(QE::divide(QE::unix(c('created_at')), 60)), 60)->as('timeframe'),
            QE::unix(c('created_at'))->as('column_epoch'),
            QE::unix('2000-01-01 00:01:03.750')->as('literal_epoch'),
            QE::unix(new DateTimeImmutable('2000-01-01T01:01:03+01:00'))->as('object_epoch'),
            QE::unix(c('updated_at'))->as('null_epoch'),
        ])->first();

        self::assertEquals(946684860, $result->timeframe);
        self::assertEquals(946684863, $result->column_epoch);
        self::assertEquals(946684863, $result->literal_epoch);
        self::assertEquals(946684863, $result->object_epoch);
        self::assertNull($result->null_epoch);
    }

    public function testUnixDistinguishesCurrentTimeFromNull(): void
    {
        $before = time();
        $result = DB::query()->select([
            QE::unix()->as('current_epoch'),
            QE::unix(null)->as('null_epoch'),
        ])->first();

        self::assertGreaterThanOrEqual($before, $result->current_epoch);
        self::assertLessThanOrEqual(time() + 1, $result->current_epoch);
        self::assertNull($result->null_epoch);
    }
}
