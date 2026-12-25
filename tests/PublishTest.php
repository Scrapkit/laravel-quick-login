<?php

use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->component = resource_path('js/components/quick-login.tsx');
    $this->hook = resource_path('js/hooks/use-quick-login.ts');

    File::delete([$this->component, $this->hook]);
});

afterEach(fn () => File::delete([$this->component, $this->hook]));

it('publishes the component together with the hook it uses', function () {
    $this->artisan('vendor:publish', ['--tag' => 'quick-login-components'])->assertSuccessful();

    expect($this->component)->toBeFile()
        ->and($this->hook)->toBeFile();
});

it('publishes the hook again without touching the edited component', function () {
    $this->artisan('vendor:publish', ['--tag' => 'quick-login-components'])->assertSuccessful();

    $hook = File::get($this->hook);
    File::put($this->component, 'edited markup');
    File::put($this->hook, 'outdated behaviour');

    $this->artisan('vendor:publish', ['--tag' => 'quick-login-hook', '--force' => true])->assertSuccessful();

    expect(File::get($this->component))->toBe('edited markup')
        ->and(File::get($this->hook))->toBe($hook);
});
