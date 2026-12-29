<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['facebook_url', 'instagram_url', 'youtube_url', 'whatsapp_url'])]
class SocialLink extends Model {}
