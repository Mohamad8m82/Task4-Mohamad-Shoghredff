<?php

namespace App\Support;

final class MarketplaceCacheKeys
{
    public static function openProjectsVersion(): string
    {
        return 'marketplace:projects:index:version';
    }

    public static function freelancersVersion(): string
    {
        return 'marketplace:freelancers:index:version';
    }

    public static function openProjectsIndex(string $hash, int $version): string
    {
        return "marketplace:projects:index:v{$version}:{$hash}";
    }

    public static function freelancersIndex(string $hash, int $version): string
    {
        return "marketplace:freelancers:index:v{$version}:{$hash}";
    }

    public static function freelancerRating(int $freelancerId): string
    {
        return "marketplace:freelancers:rating:{$freelancerId}";
    }
}
