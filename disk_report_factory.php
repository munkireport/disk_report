<?php
/** @var \Illuminate\Database\Eloquent\Factory $factory */
$factory->define(Disk_report_model::class, function (Faker\Generator $faker) {

    // Round retail SSD sizes (bytes), not copied from any fleet host.
    $totalSize = $faker->randomElement([
        256 * 1000 ** 3,  // 256 GB
        512 * 1000 ** 3,  // 512 GB
        1000 * 1000 ** 3, // 1 TB
        2000 * 1000 ** 3, // 2 TB
    ]);
    $usedPct = $faker->numberBetween(15, 85);
    $freeSpace = (int) round($totalSize * (100 - $usedPct) / 100);
    $purgeable = (int) round($freeSpace * $faker->randomFloat(2, 0.2, 0.5));
    $freeImportant = $freeSpace + $purgeable;

    return [
        'totalsize' => $totalSize,
        'freespace' => $freeSpace,
        'freespace_important' => $freeImportant,
        'purgeable' => $purgeable,
        'percentage' => $usedPct,
        'smartstatus' => 'Verified',
        'volumetype' => 'APFS',
        'media_type' => 'ssd',
        'busprotocol' => 'Apple Fabric',
        'internal' => 1,
        'mountpoint' => '/',
        'volumename' => 'Macintosh HD',
        'encrypted' => 1,
    ];
});
