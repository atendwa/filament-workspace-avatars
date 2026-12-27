<?php

declare(strict_types=1);

arch('no debug leftovers')->expect(['dd', 'dump', 'ray', 'var_dump'])->not->toBeUsed();

arch('failures are thrown on the failing condition')
    ->expect(['throw_unless', 'abort_unless'])
    ->not->toBeUsed();

arch('env() is only read in config files')->expect('env')->not->toBeUsedIn('Atendwa\FilamentWorkspaceAvatars');

arch('strict types everywhere')->expect('Atendwa\FilamentWorkspaceAvatars')->toUseStrictTypes();

arch('the package depends on nothing from an application')
    ->expect('Atendwa\FilamentWorkspaceAvatars')
    ->not->toUse(['Atendwa\Support', 'Atendwa\Filakit', 'App']);
