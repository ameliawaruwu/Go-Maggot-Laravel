<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CdnAsset extends Model
{
    protected $table = 'cdn_assets';

    protected $fillable = ['local_path', 'cdn_id', 'mime_type', 'size', 'is_private'];

    protected $casts = ['is_private' => 'boolean'];
}
