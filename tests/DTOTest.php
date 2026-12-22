<?php

/*
 * Fresns (https://fresns.org)
 * Copyright (C) 2021-Present Jevan Tang
 * Released under the Apache-2.0 License.
 */

namespace Tests;

use Fresns\DTO\DTO;
use Fresns\DTO\Exceptions\ResponseException;
use Fresns\DTO\ServiceProvider;
use Illuminate\Filesystem\Filesystem;

class DTOTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->register(ServiceProvider::class);
    }

    public function testCreateNewDTOFile()
    {
        $this->artisan('make:dto', [
            'name' => 'TestDTO',
        ]);

        $this->assertFileExists($filepath = app_path('DTO/TestDTO.php'));

        $this->app->make(Filesystem::class)->deleteDirectory(app_path('DTO'), true);

        $this->assertFileDoesNotExist($filepath);
    }

    public function testCreateNewDTOFileWithPath()
    {
        $this->artisan('make:dto', [
            'name' => 'TestDTO',
            '--path' => 'Domain/DTO',
        ]);

        $this->assertFileExists($filepath = base_path('Domain/DTO/TestDTO.php'));
        $this->assertStringContainsString('namespace Domain\DTO;', file_get_contents($filepath));

        $this->app->make(Filesystem::class)->deleteDirectory(base_path('Domain'), true);

        $this->assertFileDoesNotExist($filepath);
    }

    public function testCreateNewDTOFileWithPathInAppDirectory()
    {
        $this->artisan('make:dto', [
            'name' => 'TestDTO',
            '--path' => '/app/Fresns/Panel',
        ]);

        $this->assertFileExists($filepath = app_path('Fresns/Panel/TestDTO.php'));
        $this->assertStringContainsString('namespace App\Fresns\Panel;', file_get_contents($filepath));

        $this->app->make(Filesystem::class)->deleteDirectory(app_path('Fresns'));
    }

    public function testBaseDTO()
    {
        $test = 'hello dto';

        $baseDTO = new BaseDTO([
            'test' => $test,
            'user' => ['name' => 'test'],
        ]);

        $this->assertInstanceOf(DTO::class, $baseDTO);

        $this->assertInstanceOf(UserDTO::class, $baseDTO->user);

        $this->assertSame($baseDTO->test, $test);

        $this->assertFalse(empty($baseDTO->test));
    }

    public function testBaseDTOException()
    {
        $this->expectException(ResponseException::class);

        $dto = new BaseDTO();
    }

    public function testValidationFailureAlwaysInterrupts()
    {
        foreach (['text/html', 'application/json'] as $accept) {
            request()->headers->set('Accept', $accept);

            try {
                new BaseDTO(['test' => 'hello']);
                $this->fail("Invalid data was accepted, Accept: {$accept}");
            } catch (ResponseException $e) {
                $this->assertSame(10000, $e->getCode());
                $this->assertSame(10000, $e->render()->getData(true)['code']);
            }
        }
    }

    public function testRequestInputIsOnlyUsedWithoutData()
    {
        request()->merge(['name' => 'from request']);

        $this->assertSame('from request', (new UserDTO())->name);
        $this->assertSame('from request', UserDTO::make()->name);

        $this->expectException(ResponseException::class);

        new UserDTO([]);
    }

    public function testGetNull()
    {
        $baseDTO = new BaseDTO([
            'test' => 'hellp',
            'user' => ['name' => 'test'],
        ]);

        $this->assertNull($baseDTO->url);

        $this->assertIsString($baseDTO->test);
    }

    public function testGetAll()
    {
        $baseDTO = new BaseDTO([
            'test' => 'hellp',
            'user' => ['name' => 'test'],
        ]);

        $this->assertSame([
            'test' => 'hellp',
            'user' => ['name' => 'test'],
        ], $baseDTO->toArray());
    }
}

/**
 * Class BaseDTO.
 *
 * @property string $test
 * @property UserDTO $user
 * @property string $url
 */
class BaseDTO extends DTO
{
    public function rules(): array
    {
        return [
            'test' => ['required'],
            'user' => ['required', 'array'],
            'url' => ['nullable', 'string'],
        ];
    }

    public function setUserAttribute($user)
    {
        return new UserDTO($user);
    }
}

/**
 * Class UserDTO.
 *
 * @property string $name
 */
class UserDTO extends DTO
{
    public function rules(): array
    {
        return [
            'name' => ['required'],
        ];
    }
}
