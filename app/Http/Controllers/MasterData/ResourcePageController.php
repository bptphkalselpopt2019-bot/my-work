<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Support\MasterData\MasterResource;
use Inertia\Inertia;
use Inertia\Response;

class ResourcePageController extends Controller
{
    /** Halaman Master Data yang memakai JSON API 9.8B yang sudah ada. */
    public function index(string $resource): Response
    {
        abort_unless(MasterResource::isKnown($resource), 404);

        return Inertia::render('master-data/resources/index', [
            'resource' => $resource,
            'resourceLabel' => MasterResource::label($resource),
            'auditHref' => route('audit.index', [
                'search' => 'master_data.',
                'model_type' => MasterResource::modelClass($resource),
            ]),
        ]);
    }
}
