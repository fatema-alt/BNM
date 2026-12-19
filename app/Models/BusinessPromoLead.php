<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessPromoLead extends Model
{
    public const STATUSES = [
        'new' => 'New Lead',
        'contacted' => 'Contacted',
        'scheduled' => 'Shoot Scheduled',
        'filmed' => 'Filmed / Editing',
        'published' => 'Published',
        'declined' => 'Not Eligible / Declined',
    ];

    protected $fillable = [
        'owner_name',
        'business_name',
        'phone',
        'whatsapp_number',
        'email',
        'business_category',
        'district_city',
        'monthly_revenue_range',
        'facebook_page_url',
        'website_url',
        'promotion_goal',
        'business_story',
        'consent_marketing',
        'booked_date',
        'booked_time',
        'locale',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_content',
        'utm_term',
        'fbclid',
        'gclid',
        'referrer_url',
        'landing_url',
        'ip_address',
        'user_agent',
        'status',
        'admin_notes',
        'contacted_at',
    ];

    protected function casts(): array
    {
        return [
            'consent_marketing' => 'boolean',
            'booked_date' => 'date',
            'contacted_at' => 'datetime',
        ];
    }
}
