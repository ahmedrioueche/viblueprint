<?php

declare(strict_types=1);

namespace App\Domain\Project\Enums;

enum DatabaseStack: string
{
    case Postgresql = 'postgresql';
    case Mysql = 'mysql';
    case Mariadb = 'mariadb';
    case Sqlite = 'sqlite';
    case Mongodb = 'mongodb';
    case Redis = 'redis';
    case Supabase = 'supabase';
    case Firebase = 'firebase';
    case DynamoDB = 'dynamodb';
    case CockroachDB = 'cockroachdb';
    case PlanetScale = 'planetscale';
}
