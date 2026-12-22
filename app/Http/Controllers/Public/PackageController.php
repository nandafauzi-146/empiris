<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\AdminContent;
use App\Support\DestinationPackageCatalog;
use Illuminate\Contracts\View\View;

class PackageController extends Controller
{
    public function show(string $slug): View
    {
        $package = DestinationPackageCatalog::findBySlug($slug);

        if ($package === null) {
            $managedCities = AdminContent::query()
                ->where('jenis', 'destinasi')
                ->where('aktif', true)
                ->where('status', 'tampil')
                ->get();

            foreach ($managedCities as $content) {
                $citySlug = $content->slug ?: str($content->judul)->slug()->toString();
                if (! str_starts_with($slug, $citySlug.'-')) {
                    continue;
                }

                $metadata = $content->metadata ?? [];
                $cityPackages = DestinationPackageCatalog::forCity([
                    'name' => $content->judul,
                    'slug' => $citySlug,
                    'image' => is_string($metadata['image'] ?? null) ? $metadata['image'] : 'images/figma/solo.png',
                ]);

                foreach ($cityPackages as $candidate) {
                    if ($candidate['slug'] === $slug) {
                        $package = $candidate;
                        break 2;
                    }
                }
            }
        }

        abort_if($package === null, 404);

        return view('pages.packages.show', [
            'package' => $package,
        ]);
    }
}
