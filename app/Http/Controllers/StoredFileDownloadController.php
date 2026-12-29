<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Modules\Core\Models\StoredFile;
use App\Modules\Core\Policies\StoredFilePolicy;
use App\Modules\Core\Services\FileStorageService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class StoredFileDownloadController extends Controller
{
    public function __construct(
        private readonly StoredFilePolicy $policy,
        private readonly FileStorageService $storage,
    ) {}

    public function download(Request $request, StoredFile $storedFile): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->policy->canDownload($user, $storedFile), 403, 'You are not authorized to download this file.');

        return $this->storage->stream($storedFile, inline: $request->boolean('inline'));
    }
}
