<?php

declare(strict_types=1);

use App\Auth\DemoIdentityRepository;
use Yiisoft\Aliases\Aliases;
use Yiisoft\Auth\IdentityRepositoryInterface;
use Yiisoft\Db\Cache\SchemaCache;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Db\Sqlite\Connection;
use Yiisoft\Db\Sqlite\Driver;
use Yiisoft\Definitions\DynamicReference;
use Yiisoft\Definitions\Reference;
use Yiisoft\Session\SessionInterface;
use Yiisoft\User\CurrentUser;

// The example's services: SQLite in runtime/ and the demo user.

return [
    ConnectionInterface::class => [
        'class' => Connection::class,
        '__construct()' => [
            'driver' => DynamicReference::to(
                static fn (Aliases $aliases): Driver => new Driver('sqlite:' . $aliases->get('@runtime/data.db')),
            ),
            'schemaCache' => new SchemaCache(),
        ],
    ],

    IdentityRepositoryInterface::class => DemoIdentityRepository::class,

    // yiisoft/user keeps the login in memory unless it is given the session.
    CurrentUser::class => [
        'withSession()' => [Reference::to(SessionInterface::class)],
        'reset' => function () {
            $this->clear();
        },
    ],
];
