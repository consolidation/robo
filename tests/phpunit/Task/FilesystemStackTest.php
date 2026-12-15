<?php

namespace phpunit\Task;

use PHPUnit\Framework\TestCase;
use Robo\Task\Filesystem\FilesystemStack;
use Symfony\Component\Filesystem\Filesystem;

class FilesystemStackTest extends TestCase
{
    public function testChgrpAndChownDefaultToNonRecursive(): void
    {
        $filesystem = new class () extends Filesystem {
            /** @var list<array{string, mixed, mixed, bool}> */
            public array $calls = [];

            public function chgrp($files, $group, bool $recursive = false): void
            {
                $this->calls[] = ['chgrp', $files, $group, $recursive];
            }

            public function chown($files, $user, bool $recursive = false): void
            {
                $this->calls[] = ['chown', $files, $user, $recursive];
            }
        };

        $stack = new FilesystemStack();
        $fsProperty = new \ReflectionProperty(FilesystemStack::class, 'fs');
        if (\PHP_VERSION_ID < 80100) {
            $fsProperty->setAccessible(true);
        }
        $fsProperty->setValue($stack, $filesystem);

        $chgrp = new \ReflectionMethod(FilesystemStack::class, '_chgrp');
        $chown = new \ReflectionMethod(FilesystemStack::class, '_chown');
        if (\PHP_VERSION_ID < 80100) {
            $chgrp->setAccessible(true);
            $chown->setAccessible(true);
        }

        $chgrp->invoke($stack, 'a.txt', 'www-data');
        $chown->invoke($stack, 'a.txt', 'www');

        $this->assertSame([
            ['chgrp', 'a.txt', 'www-data', false],
            ['chown', 'a.txt', 'www', false],
        ], $filesystem->calls);
    }
}
