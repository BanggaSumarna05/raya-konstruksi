<?php
/**
 * Audit foto proyek untuk deploy.
 *
 * Memeriksa semua path gambar (image + gallery) yang direferensikan tabel
 * projects, memastikan file-nya ada, dan menandai file yang belum dilacak git
 * (karena .gitignore mengecualikan png/jpg/jpeg mentah di
 * public/assets/img/projects). File yang direferensikan tapi belum dilacak
 * harus di-`git add -f` agar ikut deploy cPanel.
 *
 * Jalankan: php scripts/audit-project-images.php
 * Output list: storage/app/backups/referenced-images.txt
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Project;
use App\Models\Blog;

$missing = [];
$refs = [];

foreach (Project::get() as $p) {
    foreach (array_merge([$p->image], $p->gallery ?? []) as $path) {
        if (!$path || str_starts_with($path, 'http')) continue;
        if (str_starts_with($path, '/assets')) {
            $refs[ltrim($path, '/')] = $p->slug;
            if (!is_file(public_path(ltrim($path, '/')))) $missing[] = "public::{$path} <= {$p->slug}";
        } else {
            if (!is_file(storage_path('app/public/' . $path))) $missing[] = "storage::{$path} <= {$p->slug}";
        }
    }
}
foreach (Blog::get() as $b) {
    if ($b->image && !str_starts_with($b->image, 'http')
        && !is_file(storage_path('app/public/' . ltrim($b->image, '/')))) {
        $missing[] = "storage::{$b->image} <= {$b->slug}";
    }
}

$untracked = [];
$repoPaths = [];
foreach (array_keys($refs) as $rel) {
    $repoPaths[] = 'public/' . $rel;
    $win = str_replace('/', DIRECTORY_SEPARATOR, 'public/' . $rel);
    $tracked = shell_exec('git ls-files --error-unmatch ' . escapeshellarg($win) . ' 2>NUL');
    if (!trim((string)$tracked)) $untracked[] = $rel;
}

echo "referenced-but-missing-file:\n" . ($missing ? implode("\n", $missing) . "\n" : "  (none)\n");
echo "untracked-referenced (needs git add -f): " . count($untracked) . "\n";
foreach ($untracked as $u) echo "  $u\n";

$list = 'storage/app/backups/referenced-images.txt';
@mkdir(dirname(base_path($list)), 0777, true);
file_put_contents(base_path($list), implode("\n", array_unique($repoPaths)) . "\n");
echo "wrote list of all referenced images: $list\n";
