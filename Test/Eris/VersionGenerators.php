<?php declare(strict_types=1);

namespace LokiCheckout\CoreAdminhtml\Test\Eris;

use Eris\Generator;
use Eris\Generators;

trait VersionGenerators
{
    private function releaseVersion(): Generator
    {
        return Generators::map(
            static fn (array $parts): string => $parts[0] . '.' . $parts[1] . '.' . $parts[2] . $parts[3],
            Generators::tuple(
                Generators::choose(0, 12),
                Generators::choose(0, 12),
                Generators::choose(0, 30),
                Generators::elements(['', '', '-p1', '-patch2', 'p3'])
            )
        );
    }

    private function unstableVersion(): Generator
    {
        return Generators::map(
            static fn (array $parts): string => sprintf($parts[1], $parts[0]),
            Generators::tuple(
                Generators::choose(13, 99),
                Generators::elements(['%d.0.0-beta1', '%d.0.0-rc.1', '%d.0.0-alpha', 'dev-main#%d', '%d.x-dev'])
            )
        );
    }
}
