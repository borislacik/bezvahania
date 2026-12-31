<?php

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

beforeEach(function () {
    $this->repository = sys_get_temp_dir().'/docs-check-'.bin2hex(random_bytes(6));
    File::ensureDirectoryExists($this->repository.'/scripts');
    File::copy(base_path('scripts/docs-check.php'), $this->repository.'/scripts/docs-check.php');

    Process::path($this->repository)->run(
        'git init -q -b main && git add -A && git -c user.name=Test -c user.email=test@example.com commit -q -m init'
        .' && git update-ref refs/remotes/origin/main HEAD'
    )->throw();
});

afterEach(fn () => File::deleteDirectory($this->repository));

function runDocsCheck(): ProcessResult
{
    return Process::path(test()->repository)->env(['DOCS_CHECK_BASE' => 'origin/main'])->run([PHP_BINARY, 'scripts/docs-check.php']);
}

it('asks for no change record after a merge to main', function () {
    expect(runDocsCheck()->successful())->toBeTrue();
});

it('still requires a change record on a pull request branch', function () {
    Process::path($this->repository)->run('git switch -q -c ci-pull-request')->throw();

    $result = runDocsCheck();

    expect($result->failed())->toBeTrue()
        ->and($result->errorOutput())->toContain('docs/changes/');
});
