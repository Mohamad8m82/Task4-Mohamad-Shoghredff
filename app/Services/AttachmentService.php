<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;

class AttachmentService
{
    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function storeUploadedFiles(Model $attachable, array $files): void
    {
        foreach ($files as $file) {
            $path = $file->store($this->directoryFor($attachable), 'public');

            $attachable->attachments()->create([
                'disk' => 'public',
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType() ?? 'application/octet-stream',
                'size' => $file->getSize(),
            ]);
        }
    }

    private function directoryFor(Model $attachable): string
    {
        return match (class_basename($attachable)) {
            'Project' => 'projects/attachments',
            'Bid' => 'bids/attachments',
            default => 'attachments',
        };
    }
}
