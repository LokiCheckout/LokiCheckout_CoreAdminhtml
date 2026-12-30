<?php declare(strict_types=1);

namespace LokiCheckout\CoreAdminhtml\Test\Eris;

use Eris\Generator;
use Eris\Generators;
use Eris\TestTrait;
use FilesystemIterator;
use LokiCheckout\CoreAdminhtml\ValueObject\GitInfo;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class GitInfoTest extends TestCase
{
    use TestTrait;

    private string $root = '';

    protected function tearDown(): void
    {
        $this->removeRoot();
    }

    public function testBranchAndCommitDoNotDependOnTheRepositoryLayout(): void
    {
        $this->forAll(
            $this->branchName(),
            $this->commitHash(),
            Generators::elements(['loose', 'packed']),
            Generators::elements(['directory', 'worktree']),
            Generators::bool()
        )->then(function (string $branch, string $commit, string $storage, string $layout, bool $nested): void {
            $path = $this->createModulePath();
            $repository = $nested ? dirname($path) : $path;
            $gitDir = $repository . '/.git';
            $commonDir = $gitDir;

            if ($layout === 'worktree') {
                $commonDir = $this->root . '/main';
                $gitDir = $commonDir . '/worktrees/feature';
                $this->write($repository . '/.git', 'gitdir: ' . $gitDir . "\n");
                $this->write($gitDir . '/commondir', "../..\n");
            }

            $this->write($gitDir . '/HEAD', 'ref: refs/heads/' . $branch . "\n");
            if ($storage === 'loose') {
                $this->write($commonDir . '/refs/heads/' . $branch, $commit . "\n");
            } else {
                $this->write($commonDir . '/packed-refs', "# pack-refs with: peeled\n" . $commit . ' refs/heads/' . $branch . "\n");
            }

            $gitInfo = new GitInfo($path);
            $this->assertTrue($gitInfo->hasInfo());
            $this->assertSame($branch, $gitInfo->getBranch());
            $this->assertSame($commit, $gitInfo->getCommit());
        });
    }

    public function testDetachedHeadHasACommitButNoBranch(): void
    {
        $this->forAll($this->commitHash())->then(function (string $commit): void {
            $path = $this->createModulePath();
            $this->write($path . '/.git/HEAD', $commit . "\n");

            $gitInfo = new GitInfo($path);
            $this->assertSame('', $gitInfo->getBranch());
            $this->assertSame($commit, $gitInfo->getCommit());
        });
    }

    public function testArbitraryHeadContentsNeverYieldACommitOrBranch(): void
    {
        $this->forAll(Generators::string())->then(function (string $contents): void {
            $path = $this->createModulePath();
            $this->write($path . '/.git/HEAD', $contents);

            $gitInfo = new GitInfo($path);
            $this->assertSame('', $gitInfo->getBranch());
            $this->assertSame('', $gitInfo->getCommit());
        });
    }

    private function branchName(): Generator
    {
        $segment = Generators::map(
            static fn (array $characters): string => 'b' . implode('', $characters),
            Generators::seq(Generators::elements(['a', 'z', 'A', '0', '9', '-', '_']))
        );

        return Generators::map(
            static fn (array $parts): string => $parts[0] === 'plain' ? $parts[2] : $parts[1] . '/' . $parts[2],
            Generators::tuple(Generators::elements(['plain', 'prefixed']), $segment, $segment)
        );
    }

    private function commitHash(): Generator
    {
        return Generators::map(
            static fn (array $parts): string => substr(hash('sha256', (string)$parts[0]), 0, $parts[1]),
            Generators::tuple(Generators::choose(0, 1000000), Generators::elements([40, 64]))
        );
    }

    private function createModulePath(): string
    {
        $this->removeRoot();
        $this->root = sys_get_temp_dir() . '/loki-eris-git-' . bin2hex(random_bytes(8));
        $path = $this->root . '/repository/module';
        mkdir($path, 0777, true);

        return $path;
    }

    private function write(string $file, string $contents): void
    {
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0777, true);
        }

        file_put_contents($file, $contents);
    }

    private function removeRoot(): void
    {
        if ($this->root === '' || !is_dir($this->root)) {
            return;
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }

        rmdir($this->root);
    }
}
